<?php

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

class StockLedgerService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function receive(array $input, ?int $userId, string $userName): void
    {
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $positionId  = (int) ($input['position_id'] ?? 0);
        $productId   = (int) ($input['product_id'] ?? 0);
        $qty         = (float) ($input['qty'] ?? 0);
        $batchNo     = trim((string) ($input['batch_no'] ?? '')) ?: 'DEFAULT';
        $expiryDate  = !empty($input['expiry_date']) ? $input['expiry_date'] : null;
        $clientName  = trim((string) ($input['client_name'] ?? '')) ?: null;
        $refNo       = trim((string) ($input['reference_no'] ?? '')) ?: ('RCV-' . date('YmdHis'));
        $remarks     = trim((string) ($input['remarks'] ?? ''));

        if ($warehouseId <= 0 || $positionId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('Warehouse, destination position, product, and positive quantity are required.');
        }

        $this->db->transStart();

        $pos = $this->db->table('wims_positions')->where('id', $positionId)->where('warehouse_id', $warehouseId)->get()->getRowArray();
        if (!$pos) {
            throw new DomainException('Destination storage position not found in selected warehouse.');
        }
        if (in_array($pos['position_status'], ['Blocked', 'Quarantine'], true)) {
            throw new DomainException('Cannot receive stock into a ' . $pos['position_status'] . ' position (' . $pos['location_code'] . ').');
        }

        $this->adjustBalance($warehouseId, $positionId, $productId, $batchNo, $expiryDate, $qty, $clientName);
        $this->refreshPositionStatus($positionId);

        $this->db->table('wims_stock_transactions')->insert([
            'warehouse_id'      => $warehouseId,
            'txn_type'          => 'RECEIVE',
            'reference_no'      => $refNo,
            'product_id'        => $productId,
            'from_position_id'  => null,
            'to_position_id'    => $positionId,
            'batch_no'          => $batchNo,
            'expiry_date'       => $expiryDate,
            'qty'               => $qty,
            'client_name'       => $clientName,
            'remarks'           => $remarks,
            'performed_by'      => $userId,
            'performed_by_name' => $userName,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new DomainException('Database transaction failed while receiving stock.');
        }
    }

    public function transfer(array $input, ?int $userId, string $userName): void
    {
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $fromPosId   = (int) ($input['from_position_id'] ?? 0);
        $toPosId     = (int) ($input['to_position_id'] ?? 0);
        $productId   = (int) ($input['product_id'] ?? 0);
        $qty         = (float) ($input['qty'] ?? 0);
        $batchNo     = trim((string) ($input['batch_no'] ?? '')) ?: 'DEFAULT';
        $refNo       = trim((string) ($input['reference_no'] ?? '')) ?: ('TRF-' . date('YmdHis'));
        $remarks     = trim((string) ($input['remarks'] ?? ''));

        if ($warehouseId <= 0 || $fromPosId <= 0 || $toPosId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('Warehouse, source position, destination position, product, and positive quantity are required.');
        }
        if ($fromPosId === $toPosId) {
            throw new DomainException('Source and destination positions must be different.');
        }

        $this->db->transStart();

        $toPos = $this->db->table('wims_positions')->where('id', $toPosId)->where('warehouse_id', $warehouseId)->get()->getRowArray();
        if (!$toPos) {
            throw new DomainException('Destination position not found.');
        }
        if ($toPos['position_status'] === 'Blocked') {
            throw new DomainException('Cannot transfer stock into a Blocked position (' . $toPos['location_code'] . ').');
        }

        $src = $this->findSourceBalance($warehouseId, $fromPosId, $productId, $batchNo);
        $available = (float) $src['qty_on_hand'] - (float) $src['qty_reserved'];
        if ($available < $qty) {
            throw new DomainException("Insufficient available stock at source position (available: {$available}).");
        }

        $this->adjustBalance($warehouseId, $fromPosId, $productId, $src['batch_no'], $src['expiry_date'], -$qty, $src['client_name']);
        $this->adjustBalance($warehouseId, $toPosId, $productId, $src['batch_no'], $src['expiry_date'], $qty, $src['client_name']);
        $this->refreshPositionStatus($fromPosId);
        $this->refreshPositionStatus($toPosId);

        $this->db->table('wims_stock_transactions')->insert([
            'warehouse_id'      => $warehouseId,
            'txn_type'          => 'TRANSFER',
            'reference_no'      => $refNo,
            'product_id'        => $productId,
            'from_position_id'  => $fromPosId,
            'to_position_id'    => $toPosId,
            'batch_no'          => $src['batch_no'],
            'expiry_date'       => $src['expiry_date'],
            'qty'               => $qty,
            'client_name'       => $src['client_name'],
            'remarks'           => $remarks,
            'performed_by'      => $userId,
            'performed_by_name' => $userName,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new DomainException('Database transaction failed while transferring stock.');
        }
    }

    public function dispatch(array $input, ?int $userId, string $userName): void
    {
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $fromPosId   = (int) ($input['from_position_id'] ?? 0);
        $productId   = (int) ($input['product_id'] ?? 0);
        $qty         = (float) ($input['qty'] ?? 0);
        $batchNo     = trim((string) ($input['batch_no'] ?? '')) ?: 'DEFAULT';
        $refNo       = trim((string) ($input['reference_no'] ?? '')) ?: ('DSP-' . date('YmdHis'));
        $remarks     = trim((string) ($input['remarks'] ?? ''));

        if ($warehouseId <= 0 || $fromPosId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('Warehouse, source position, product, and positive quantity are required.');
        }

        $this->db->transStart();

        $src = $this->findSourceBalance($warehouseId, $fromPosId, $productId, $batchNo);
        if (!empty($src['expiry_date']) && $src['expiry_date'] < date('Y-m-d')) {
            throw new DomainException('Dispatch blocked: batch ' . $src['batch_no'] . ' expired on ' . $src['expiry_date'] . '.');
        }

        $available = (float) $src['qty_on_hand'] - (float) $src['qty_reserved'];
        if ($available < $qty) {
            throw new DomainException("Insufficient available stock for dispatch (available: {$available}).");
        }

        $this->adjustBalance($warehouseId, $fromPosId, $productId, $src['batch_no'], $src['expiry_date'], -$qty, $src['client_name']);
        $this->refreshPositionStatus($fromPosId);

        $this->db->table('wims_stock_transactions')->insert([
            'warehouse_id'      => $warehouseId,
            'txn_type'          => 'DISPATCH',
            'reference_no'      => $refNo,
            'product_id'        => $productId,
            'from_position_id'  => $fromPosId,
            'to_position_id'    => null,
            'batch_no'          => $src['batch_no'],
            'expiry_date'       => $src['expiry_date'],
            'qty'               => $qty,
            'client_name'       => $src['client_name'],
            'remarks'           => $remarks,
            'performed_by'      => $userId,
            'performed_by_name' => $userName,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new DomainException('Database transaction failed while dispatching stock.');
        }
    }

    private function findSourceBalance(int $warehouseId, int $positionId, int $productId, string $batchNo): array
    {
        $builder = $this->db->table('wims_inventory_balances')
            ->where('warehouse_id', $warehouseId)
            ->where('position_id', $positionId)
            ->where('product_id', $productId)
            ->where('qty_on_hand >', 0);

        if ($batchNo !== 'DEFAULT') {
            $builder->where('batch_no', $batchNo);
        }

        $row = $builder->orderBy('expiry_date', 'ASC')->get()->getRowArray();
        if (!$row) {
            throw new DomainException('No matching stock balance found at the selected source position.');
        }

        return $row;
    }

    private function adjustBalance(int $warehouseId, int $positionId, int $productId, string $batchNo, ?string $expiryDate, float $deltaQty, ?string $clientName): void
    {
        $existing = $this->db->table('wims_inventory_balances')
            ->where('warehouse_id', $warehouseId)
            ->where('position_id', $positionId)
            ->where('product_id', $productId)
            ->where('batch_no', $batchNo)
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $newQty = max(0, (float) $existing['qty_on_hand'] + $deltaQty);
            $this->db->table('wims_inventory_balances')
                ->where('id', $existing['id'])
                ->update([
                    'qty_on_hand' => $newQty,
                    'expiry_date' => $expiryDate ?? $existing['expiry_date'],
                    'client_name' => $clientName ?? $existing['client_name'],
                    'updated_at'  => $now,
                ]);
        } else {
            if ($deltaQty < 0) {
                throw new DomainException('Cannot deduct stock from a non-existent balance.');
            }
            $this->db->table('wims_inventory_balances')->insert([
                'warehouse_id' => $warehouseId,
                'position_id'  => $positionId,
                'product_id'   => $productId,
                'batch_no'     => $batchNo,
                'expiry_date'  => $expiryDate,
                'qty_on_hand'  => $deltaQty,
                'qty_reserved' => 0,
                'client_name'  => $clientName,
                'updated_at'   => $now,
            ]);
        }
    }

    private function refreshPositionStatus(int $positionId): void
    {
        $pos = $this->db->table('wims_positions')->where('id', $positionId)->get()->getRowArray();
        if (!$pos || in_array($pos['position_status'], ['Blocked', 'Quarantine'], true)) {
            return;
        }

        $sum = $this->db->table('wims_inventory_balances')
            ->selectSum('qty_on_hand')
            ->where('position_id', $positionId)
            ->get()
            ->getRowArray();

        $totalQty = (float) ($sum['qty_on_hand'] ?? 0);
        $newStatus = $totalQty > 0 ? 'Occupied' : 'Empty';

        $this->db->table('wims_positions')
            ->where('id', $positionId)
            ->update(['position_status' => $newStatus]);
    }
}

