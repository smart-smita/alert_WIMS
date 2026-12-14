<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use Throwable;

final class StockService
{
    private BaseConnection $db;
    private AuditService $audit;
    private LocationHierarchyService $locationSvc;
    private CompatibilityService $compatSvc;
    private AllocationService $allocSvc;
    private ProductExpiryService $expirySvc;

    public function __construct(BaseConnection $db)
    {
        $this->db          = $db;
        $this->audit       = new AuditService($db);
        $this->locationSvc = new LocationHierarchyService($db);
        $this->compatSvc   = new CompatibilityService($db);
        $this->allocSvc    = new AllocationService($db);
        $this->expirySvc   = new ProductExpiryService($db);
    }

    public function openingStock(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        return $this->inbound('opening', $companyId, $userId, $idempotencyKey, $in, $ctx);
    }

    public function receive(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        return $this->inbound('receive', $companyId, $userId, $idempotencyKey, $in, $ctx);
    }

    public function issue(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $posId     = (int) ($in['position_id'] ?? $in['from_position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $qty       = (float) ($in['qty'] ?? 0);
        $status    = (string) ($in['status'] ?? WimsStatus::INV_AVAILABLE);

        if ($posId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        if ($batchId > 0) {
            $this->expirySvc->assertBatchReservable($companyId, $batchId);
        }

        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, [$posId]);
            $pos       = $positions[$posId];
            $bal       = $this->lockBalanceRow($companyId, $posId, $clientId, $productId, $batchId, $huId, $status);

            if (!$bal) {
                throw new DomainException('INSUFFICIENT_STOCK');
            }
            $available = (float) $bal['qty_on_hand'] - (float) $bal['qty_reserved'];
            if ($available < $qty) {
                throw new DomainException('INSUFFICIENT_STOCK');
            }

            $newOnHand = round((float) $bal['qty_on_hand'] - $qty, 4);
            $this->db->table('wims_inventory_balances')->where('id', (int) $bal['id'])->update([
                'qty_on_hand' => $newOnHand,
                'updated_at'  => gmdate('Y-m-d H:i:s'),
            ]);

            $this->refreshPositionRollup($companyId, (int) $pos['warehouse_id'], $posId);
            $txnId = $this->writeTxn($companyId, (int) $pos['warehouse_id'], $idempotencyKey, 'issue', null, $clientId, $productId, $batchId, $huId, $posId, null, $qty, $status, $status, $in['reference_no'] ?? null, $in['reason'] ?? 'Outbound issue', $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function transfer(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $fromId    = (int) ($in['from_position_id'] ?? 0);
        $toId      = (int) ($in['to_position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $qty       = (float) ($in['qty'] ?? 0);
        $status    = (string) ($in['status'] ?? WimsStatus::INV_AVAILABLE);

        if ($fromId <= 0 || $toId <= 0 || $fromId === $toId || $productId <= 0 || $qty <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $this->db->transBegin();
        try {
            // Lock both positions in primary-key order to avoid deadlocks
            $positions = $this->lockPositionsInOrder($companyId, [$fromId, $toId]);
            $fromPos   = $positions[$fromId];
            $toPos     = $positions[$toId];

            $this->locationSvc->assertPutawayAllowed($companyId, $toId);
            if ($clientId > 0) {
                $this->allocSvc->assertCanUseSpace($companyId, $clientId, (int) $toPos['warehouse_id'], $toId);
            }
            $this->compatSvc->assertPutawayCompatible($companyId, $productId, $toId);
            $this->assertCapacity($companyId, $toPos, $productId, $qty);

            $src = $this->lockBalanceRow($companyId, $fromId, $clientId, $productId, $batchId, $huId, $status);
            if (!$src || ((float) $src['qty_on_hand'] - (float) $src['qty_reserved']) < $qty) {
                throw new DomainException('INSUFFICIENT_STOCK');
            }

            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('wims_inventory_balances')->where('id', (int) $src['id'])->update([
                'qty_on_hand' => round((float) $src['qty_on_hand'] - $qty, 4),
                'updated_at'  => $now,
            ]);

            $this->upsertBalanceAdd($companyId, (int) $toPos['warehouse_id'], $clientId, $toId, $productId, $batchId, $huId, $status, $qty);

            $this->refreshPositionRollup($companyId, (int) $fromPos['warehouse_id'], $fromId);
            $this->refreshPositionRollup($companyId, (int) $toPos['warehouse_id'], $toId);

            $txnId = $this->writeTxn($companyId, (int) $fromPos['warehouse_id'], $idempotencyKey, 'transfer', null, $clientId, $productId, $batchId, $huId, $fromId, $toId, $qty, $status, $status, $in['reference_no'] ?? null, $in['reason'] ?? 'Internal transfer', $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function reserve(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $posId     = (int) ($in['position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $qty       = (float) ($in['qty'] ?? 0);

        if ($posId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }
        if ($batchId > 0) {
            $this->expirySvc->assertBatchReservable($companyId, $batchId);
        }

        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, [$posId]);
            $pos       = $positions[$posId];
            $bal       = $this->lockBalanceRow($companyId, $posId, $clientId, $productId, $batchId, $huId, WimsStatus::INV_AVAILABLE);

            if (!$bal || ((float) $bal['qty_on_hand'] - (float) $bal['qty_reserved']) < $qty) {
                throw new DomainException('INSUFFICIENT_STOCK');
            }

            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('wims_inventory_balances')->where('id', (int) $bal['id'])->update([
                'qty_reserved' => round((float) $bal['qty_reserved'] + $qty, 4),
                'updated_at'   => $now,
            ]);

            $this->db->table('wims_stock_reservations')->insert([
                'company_id'     => $companyId,
                'warehouse_id'   => (int) $pos['warehouse_id'],
                'client_id'      => $clientId,
                'position_id'    => $posId,
                'product_id'     => $productId,
                'batch_id'       => $batchId,
                'qty'            => $qty,
                'reference_type' => (string) ($in['reference_type'] ?? 'order'),
                'reference_id'   => $in['reference_id'] ?? null,
                'status'         => 'active',
                'created_by'     => $userId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            $txnId = $this->writeTxn($companyId, (int) $pos['warehouse_id'], $idempotencyKey, 'reserve', null, $clientId, $productId, $batchId, $huId, $posId, null, $qty, WimsStatus::INV_AVAILABLE, WimsStatus::INV_AVAILABLE, $in['reference_id'] ?? null, $in['reason'] ?? 'Stock reservation', $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function release(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $posId     = (int) ($in['position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $qty       = (float) ($in['qty'] ?? 0);

        if ($posId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, [$posId]);
            $pos       = $positions[$posId];
            $bal       = $this->lockBalanceRow($companyId, $posId, $clientId, $productId, $batchId, $huId, WimsStatus::INV_AVAILABLE);

            if (!$bal || (float) $bal['qty_reserved'] < $qty) {
                throw new DomainException('INSUFFICIENT_RESERVED_STOCK');
            }

            $this->db->table('wims_inventory_balances')->where('id', (int) $bal['id'])->update([
                'qty_reserved' => round((float) $bal['qty_reserved'] - $qty, 4),
                'updated_at'   => gmdate('Y-m-d H:i:s'),
            ]);

            $txnId = $this->writeTxn($companyId, (int) $pos['warehouse_id'], $idempotencyKey, 'release', null, $clientId, $productId, $batchId, $huId, $posId, null, $qty, WimsStatus::INV_AVAILABLE, WimsStatus::INV_AVAILABLE, $in['reference_no'] ?? null, $in['reason'] ?? 'Release reservation', $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function adjust(int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $posId     = (int) ($in['position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $delta     = (float) ($in['qty_delta'] ?? 0);
        $status    = (string) ($in['status'] ?? WimsStatus::INV_AVAILABLE);

        if ($posId <= 0 || $productId <= 0 || abs($delta) < 0.0001) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, [$posId]);
            $pos       = $positions[$posId];
            $bal       = $this->lockBalanceRow($companyId, $posId, $clientId, $productId, $batchId, $huId, $status);

            if ($delta > 0) {
                $this->assertCapacity($companyId, $pos, $productId, $delta);
                $this->upsertBalanceAdd($companyId, (int) $pos['warehouse_id'], $clientId, $posId, $productId, $batchId, $huId, $status, $delta);
            } else {
                $need = abs($delta);
                if (!$bal || ((float) $bal['qty_on_hand'] - (float) $bal['qty_reserved']) < $need) {
                    throw new DomainException('INSUFFICIENT_STOCK');
                }
                $this->db->table('wims_inventory_balances')->where('id', (int) $bal['id'])->update([
                    'qty_on_hand' => round((float) $bal['qty_on_hand'] - $need, 4),
                    'updated_at'  => gmdate('Y-m-d H:i:s'),
                ]);
            }

            $this->refreshPositionRollup($companyId, (int) $pos['warehouse_id'], $posId);
            $txnId = $this->writeTxn($companyId, (int) $pos['warehouse_id'], $idempotencyKey, 'adjust', null, $clientId, $productId, $batchId, $huId, $delta < 0 ? $posId : null, $delta > 0 ? $posId : null, abs($delta), $status, $status, $in['reference_no'] ?? null, $in['reason'] ?? 'Approved adjustment', $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function reverse(int $companyId, int $userId, string $idempotencyKey, int $txnId, string $reason, ?TenantContext $ctx = null): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $orig = $this->db->table('wims_stock_transactions')
            ->where('company_id', $companyId)
            ->where('id', $txnId)
            ->get()->getRowArray();

        if (!$orig) {
            throw new DomainException('NOT_FOUND');
        }
        if ($orig['txn_type'] === 'reverse') {
            throw new DomainException('CANNOT_REVERSE_REVERSAL');
        }

        $qty       = (float) $orig['qty'];
        $clientId  = (int) $orig['client_id'];
        $productId = (int) $orig['product_id'];
        $batchId   = (int) $orig['batch_id'];
        $huId      = (int) $orig['hu_id'];
        $status    = (string) ($orig['status_after'] ?: WimsStatus::INV_AVAILABLE);
        $fromId    = $orig['from_position_id'] ? (int) $orig['from_position_id'] : null;
        $toId      = $orig['to_position_id'] ? (int) $orig['to_position_id'] : null;

        $posIds = array_values(array_filter([$fromId, $toId]));
        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, $posIds);

            if ($orig['txn_type'] === 'receive' || $orig['txn_type'] === 'opening') {
                $bal = $this->lockBalanceRow($companyId, $toId, $clientId, $productId, $batchId, $huId, $status);
                if (!$bal || ((float) $bal['qty_on_hand'] - (float) $bal['qty_reserved']) < $qty) {
                    throw new DomainException('INSUFFICIENT_STOCK');
                }
                $this->db->table('wims_inventory_balances')->where('id', (int) $bal['id'])->update([
                    'qty_on_hand' => round((float) $bal['qty_on_hand'] - $qty, 4),
                    'updated_at'  => gmdate('Y-m-d H:i:s'),
                ]);
                $this->refreshPositionRollup($companyId, (int) $positions[$toId]['warehouse_id'], $toId);
            } elseif ($orig['txn_type'] === 'issue') {
                $this->upsertBalanceAdd($companyId, (int) $positions[$fromId]['warehouse_id'], $clientId, $fromId, $productId, $batchId, $huId, $status, $qty);
                $this->refreshPositionRollup($companyId, (int) $positions[$fromId]['warehouse_id'], $fromId);
            } elseif ($orig['txn_type'] === 'transfer') {
                $destBal = $this->lockBalanceRow($companyId, $toId, $clientId, $productId, $batchId, $huId, $status);
                if (!$destBal || ((float) $destBal['qty_on_hand'] - (float) $destBal['qty_reserved']) < $qty) {
                    throw new DomainException('INSUFFICIENT_STOCK');
                }
                $this->db->table('wims_inventory_balances')->where('id', (int) $destBal['id'])->update([
                    'qty_on_hand' => round((float) $destBal['qty_on_hand'] - $qty, 4),
                    'updated_at'  => gmdate('Y-m-d H:i:s'),
                ]);
                $this->upsertBalanceAdd($companyId, (int) $positions[$fromId]['warehouse_id'], $clientId, $fromId, $productId, $batchId, $huId, $status, $qty);
                $this->refreshPositionRollup($companyId, (int) $positions[$fromId]['warehouse_id'], $fromId);
                $this->refreshPositionRollup($companyId, (int) $positions[$toId]['warehouse_id'], $toId);
            }

            $revId = $this->writeTxn($companyId, (int) $orig['warehouse_id'], $idempotencyKey, 'reverse', $txnId, $clientId, $productId, $batchId, $huId, $toId, $fromId, $qty, $status, $status, $orig['reference_no'], $reason ?: 'Reversal of #' . $txnId, $userId, $ctx);
            $this->db->transCommit();
            return $revId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function inbound(string $txnType, int $companyId, int $userId, string $idempotencyKey, array $in, ?TenantContext $ctx): int
    {
        if ($existingId = $this->findIdempotentTxnId($companyId, $idempotencyKey)) {
            return $existingId;
        }

        $posId     = (int) ($in['position_id'] ?? $in['to_position_id'] ?? 0);
        $productId = (int) ($in['product_id'] ?? 0);
        $clientId  = (int) ($in['client_id'] ?? 0);
        $batchId   = (int) ($in['batch_id'] ?? 0);
        $huId      = (int) ($in['hu_id'] ?? 0);
        $qty       = (float) ($in['qty'] ?? 0);
        $status    = (string) ($in['status'] ?? WimsStatus::INV_AVAILABLE);

        if ($posId <= 0 || $productId <= 0 || $qty <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $this->db->transBegin();
        try {
            $positions = $this->lockPositionsInOrder($companyId, [$posId]);
            $pos       = $positions[$posId];

            $this->locationSvc->assertPutawayAllowed($companyId, $posId);
            if ($clientId > 0) {
                $this->allocSvc->assertCanUseSpace($companyId, $clientId, (int) $pos['warehouse_id'], $posId);
            }
            $this->compatSvc->assertPutawayCompatible($companyId, $productId, $posId);
            $this->assertCapacity($companyId, $pos, $productId, $qty);

            $this->upsertBalanceAdd($companyId, (int) $pos['warehouse_id'], $clientId, $posId, $productId, $batchId, $huId, $status, $qty);
            $this->refreshPositionRollup($companyId, (int) $pos['warehouse_id'], $posId);

            $txnId = $this->writeTxn($companyId, (int) $pos['warehouse_id'], $idempotencyKey, $txnType, null, $clientId, $productId, $batchId, $huId, null, $posId, $qty, null, $status, $in['reference_no'] ?? null, $in['reason'] ?? ucfirst($txnType), $userId, $ctx);
            $this->db->transCommit();
            return $txnId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function findIdempotentTxnId(int $companyId, string $idempotencyKey): ?int
    {
        if (trim($idempotencyKey) === '') {
            throw new DomainException('IDEMPOTENCY_KEY_REQUIRED');
        }
        $row = $this->db->table('wims_stock_transactions')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('idempotency_key', $idempotencyKey)
            ->get()->getRowArray();

        return $row ? (int) $row['id'] : null;
    }

    private function lockPositionsInOrder(int $companyId, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $forUpdate    = stripos($this->db->DBDriver, 'MySQL') !== false ? ' FOR UPDATE' : '';

        $sql  = "SELECT * FROM wims_positions WHERE company_id = ? AND id IN ({$placeholders}) ORDER BY id ASC{$forUpdate}";
        $rows = $this->db->query($sql, array_merge([$companyId], $ids))->getResultArray();
        $map  = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = $r;
        }
        if (count($map) !== count($ids)) {
            throw new DomainException('POSITION_NOT_FOUND');
        }
        return $map;
    }

    private function lockBalanceRow(int $companyId, int $posId, int $clientId, int $productId, int $batchId, int $huId, string $status): ?array
    {
        $forUpdate = stripos($this->db->DBDriver, 'MySQL') !== false ? ' FOR UPDATE' : '';
        $sql       = "SELECT * FROM wims_inventory_balances WHERE company_id = ? AND position_id = ? AND client_id = ? AND product_id = ? AND batch_id = ? AND hu_id = ? AND status = ?{$forUpdate}";
        $row       = $this->db->query($sql, [$companyId, $posId, $clientId, $productId, $batchId, $huId, $status])->getRowArray();
        return $row ?: null;
    }

    private function upsertBalanceAdd(int $companyId, int $warehouseId, int $clientId, int $posId, int $productId, int $batchId, int $huId, string $status, float $qty): void
    {
        $existing = $this->lockBalanceRow($companyId, $posId, $clientId, $productId, $batchId, $huId, $status);
        $now      = gmdate('Y-m-d H:i:s');
        if ($existing) {
            $this->db->table('wims_inventory_balances')->where('id', (int) $existing['id'])->update([
                'qty_on_hand' => round((float) $existing['qty_on_hand'] + $qty, 4),
                'updated_at'  => $now,
            ]);
        } else {
            $this->db->table('wims_inventory_balances')->insert([
                'company_id'   => $companyId,
                'warehouse_id' => $warehouseId,
                'client_id'    => $clientId,
                'position_id'  => $posId,
                'product_id'   => $productId,
                'batch_id'     => $batchId,
                'hu_id'        => $huId,
                'status'       => $status,
                'qty_on_hand'  => round($qty, 4),
                'qty_reserved' => 0,
                'updated_at'   => $now,
            ]);
        }
    }

    private function assertCapacity(int $companyId, array $pos, int $productId, float $addQty): void
    {
        $prod = $this->db->table('wims_products')->where('id', $productId)->get()->getRowArray();
        if (!$prod) {
            throw new DomainException('PRODUCT_NOT_FOUND');
        }

        $unitWt  = (float) ($prod['weight_kg'] ?? 0);
        $unitVol = ((float) ($prod['length_cm'] ?? 0) * (float) ($prod['width_cm'] ?? 0) * (float) ($prod['height_cm'] ?? 0)) / 1000000.0;

        $balRows = $this->db->table('wims_inventory_balances b')
            ->select('b.qty_on_hand, p.weight_kg, p.length_cm, p.width_cm, p.height_cm')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->where('b.position_id', (int) $pos['id'])
            ->where('b.qty_on_hand >', 0)
            ->get()->getResultArray();

        $usedWt  = 0.0;
        $usedVol = 0.0;
        $usedQty = 0.0;
        foreach ($balRows as $r) {
            $q        = (float) $r['qty_on_hand'];
            $usedQty += $q;
            $usedWt  += $q * (float) ($r['weight_kg'] ?? 0);
            $usedVol += $q * (((float) ($r['length_cm'] ?? 0) * (float) ($r['width_cm'] ?? 0) * (float) ($r['height_cm'] ?? 0)) / 1000000.0);
        }

        if ((float) ($pos['max_weight_kg'] ?? 0) > 0 && ($usedWt + $addQty * $unitWt) > (float) $pos['max_weight_kg']) {
            throw new DomainException('CAPACITY_EXCEEDED_WEIGHT');
        }
        if ((float) ($pos['max_volume_cbm'] ?? 0) > 0 && ($usedVol + $addQty * $unitVol) > (float) $pos['max_volume_cbm']) {
            throw new DomainException('CAPACITY_EXCEEDED_VOLUME');
        }
        if ((float) ($pos['max_qty'] ?? 0) > 0 && ($usedQty + $addQty) > (float) $pos['max_qty']) {
            throw new DomainException('CAPACITY_EXCEEDED_PALLETS');
        }
    }

    private function refreshPositionRollup(int $companyId, int $warehouseId, int $posId): void
    {
        $rows = $this->db->table('wims_inventory_balances b')
            ->select('b.qty_on_hand, p.weight_kg, p.length_cm, p.width_cm, p.height_cm')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->where('b.position_id', $posId)
            ->where('b.qty_on_hand >', 0)
            ->get()->getResultArray();

        $wt  = 0.0;
        $vol = 0.0;
        $qty = 0.0;
        foreach ($rows as $r) {
            $q    = (float) $r['qty_on_hand'];
            $qty += $q;
            $wt  += $q * (float) ($r['weight_kg'] ?? 0);
            $vol += $q * (((float) ($r['length_cm'] ?? 0) * (float) ($r['width_cm'] ?? 0) * (float) ($r['height_cm'] ?? 0)) / 1000000.0);
        }

        $now    = gmdate('Y-m-d H:i:s');
        $exists = $this->db->table('wims_capacity_rollups')->where('company_id', $companyId)->where('position_id', $posId)->get()->getRowArray();
        $data   = [
            'company_id'      => $companyId,
            'warehouse_id'    => $warehouseId,
            'position_id'     => $posId,
            'used_weight_kg'  => round($wt, 4),
            'used_volume_cbm' => round($vol, 4),
            'used_pallets'    => round($qty, 4),
            'updated_at'      => $now,
        ];
        if ($exists) {
            $this->db->table('wims_capacity_rollups')->where('id', (int) $exists['id'])->update($data);
        } else {
            $this->db->table('wims_capacity_rollups')->insert($data);
        }

        $this->db->table('wims_positions')->where('id', $posId)->update([
            'occupancy_status' => $qty > 0 ? 'occupied' : 'empty',
            'position_status'  => $qty > 0 ? 'Occupied' : 'Empty',
        ]);
    }

    private function writeTxn(
        int $companyId,
        int $warehouseId,
        string $idempotencyKey,
        string $txnType,
        ?int $reversesTxnId,
        int $clientId,
        int $productId,
        int $batchId,
        int $huId,
        ?int $fromPosId,
        ?int $toPosId,
        float $qty,
        ?string $statusBefore,
        ?string $statusAfter,
        ?string $referenceNo,
        ?string $reason,
        int $userId,
        ?TenantContext $ctx
    ): int {
        $row = [
            'company_id'       => $companyId,
            'warehouse_id'     => $warehouseId,
            'idempotency_key'  => $idempotencyKey,
            'txn_type'         => $txnType,
            'reverses_txn_id'  => $reversesTxnId,
            'client_id'        => $clientId,
            'product_id'       => $productId,
            'batch_id'         => $batchId,
            'hu_id'            => $huId,
            'from_position_id' => $fromPosId,
            'to_position_id'   => $toPosId,
            'qty'              => round($qty, 4),
            'status_before'    => $statusBefore,
            'status_after'     => $statusAfter,
            'reference_no'     => $referenceNo,
            'reason'           => $reason,
            'user_id'          => $userId,
            'created_at'       => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->table('wims_stock_transactions')->insert($row);
        $txnId = (int) $this->db->insertID();

        $this->audit->record(
            $companyId,
            $userId ?: null,
            'stock_' . $txnType,
            'stock_transaction',
            (string) $txnId,
            null,
            $row,
            $ctx->ipAddress ?? '0.0.0.0',
            $ctx->requestId ?? $idempotencyKey
        );

        return $txnId;
    }
}

