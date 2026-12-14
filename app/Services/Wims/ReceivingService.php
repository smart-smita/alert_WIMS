<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class ReceivingService
{
    private BaseConnection $db;
    private AuditService $audit;
    private PutawayRuleEngine $rules;
    private StockService $stock;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
        $this->rules = new PutawayRuleEngine($db);
        $this->stock = new StockService($db);
    }

    public function createExpectedReceipt(array $input, TenantContext $ctx): int
    {
        $whId      = (int) ($input['warehouse_id'] ?? 0);
        $receiptNo = strtoupper(trim((string) ($input['receipt_no'] ?? ('EXP-' . gmdate('YmdHis')))));
        if ($whId <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'    => $ctx->companyId,
            'warehouse_id'  => $whId,
            'client_id'     => (int) ($input['client_id'] ?? 0),
            'receipt_no'    => $receiptNo,
            'supplier_name' => trim((string) ($input['supplier_name'] ?? '')),
            'expected_date' => $input['expected_date'] ?? gmdate('Y-m-d'),
            'status'        => 'pending',
            'created_by'    => $ctx->userId ?: null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->table('wims_expected_receipts')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'expected_receipt', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        return $id;
    }

    public function logGateEntry(array $input, TenantContext $ctx): int
    {
        $whId    = (int) ($input['warehouse_id'] ?? 0);
        $vehicle = strtoupper(trim((string) ($input['vehicle_no'] ?? '')));
        if ($whId <= 0 || $vehicle === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $whId,
            'expected_receipt_id' => !empty($input['expected_receipt_id']) ? (int) $input['expected_receipt_id'] : null,
            'asn_id'              => !empty($input['asn_id']) ? (int) $input['asn_id'] : null,
            'direction'           => 'in',
            'vehicle_no'          => $vehicle,
            'driver_name'         => trim((string) ($input['driver_name'] ?? '')),
            'driver_phone'        => trim((string) ($input['driver_phone'] ?? '')),
            'dock_door'           => trim((string) ($input['dock_door'] ?? 'DOCK-1')),
            'gate_in_at'          => $now,
            'logged_by'           => $ctx->userId ?: null,
            'created_at'          => $now,
        ];

        $this->db->table('wims_gate_logs')->insert($row);
        $id = (int) $this->db->insertID();

        if (!empty($row['expected_receipt_id'])) {
            $this->db->table('wims_expected_receipts')->where('id', (int) $row['expected_receipt_id'])->update(['status' => 'arrived', 'updated_at' => $now]);
        }
        return $id;
    }

    public function startGoodsReceipt(array $input, TenantContext $ctx): int
    {
        $whId  = (int) ($input['warehouse_id'] ?? 0);
        $grnNo = strtoupper(trim((string) ($input['grn_no'] ?? ('GRN-' . gmdate('YmdHis')))));
        if ($whId <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_goods_receipts')->insert([
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $whId,
            'client_id'           => (int) ($input['client_id'] ?? 0),
            'expected_receipt_id' => !empty($input['expected_receipt_id']) ? (int) $input['expected_receipt_id'] : null,
            'gate_log_id'         => !empty($input['gate_log_id']) ? (int) $input['gate_log_id'] : null,
            'grn_no'              => $grnNo,
            'status'              => 'unloading',
            'received_by'         => $ctx->userId ?: null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        return (int) $this->db->insertID();
    }

    /**
     * Captures received quantity, batch/expiry, quality inspection, and creates putaway task.
     */
    public function inspectAndCreatePutaway(int $grnId, array $input, TenantContext $ctx): int
    {
        $grn = $this->db->table('wims_goods_receipts')->where('company_id', $ctx->companyId)->where('id', $grnId)->get()->getRowArray();
        if (!$grn) {
            throw new DomainException('NOT_FOUND');
        }

        $productId  = (int) ($input['product_id'] ?? 0);
        $received   = (float) ($input['received_qty'] ?? 0);
        $inspStatus = (string) ($input['inspection_status'] ?? 'passed');
        $batchNo    = strtoupper(trim((string) ($input['batch_no'] ?? '')));
        $expiryDate = !empty($input['expiry_date']) ? (string) $input['expiry_date'] : null;

        if ($productId <= 0 || $received <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $batchId = 0;
        if ($batchNo !== '') {
            $existingBatch = $this->db->table('wims_product_batches')
                ->where('company_id', $ctx->companyId)
                ->where('product_id', $productId)
                ->where('batch_no', $batchNo)
                ->get()->getRowArray();
            if ($existingBatch) {
                $batchId = (int) $existingBatch['id'];
            } else {
                $batchId = (new ProductExpiryService($this->db))->createBatch([
                    'product_id'  => $productId,
                    'batch_no'    => $batchNo,
                    'mfg_date'    => $input['mfg_date'] ?? null,
                    'expiry_date' => $expiryDate,
                ], $ctx);
            }
        }

        $stockStatus = WimsStatus::INV_AVAILABLE;
        $prefZone    = null;
        if ($inspStatus === 'failed_quarantine') {
            $stockStatus = WimsStatus::INV_QUARANTINED;
            $prefZone    = 'Quarantine';
        } elseif ($inspStatus === 'failed_damaged') {
            $stockStatus = WimsStatus::INV_DAMAGED;
            $prefZone    = 'Quarantine';
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_goods_receipt_items')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => (int) $grn['warehouse_id'],
            'goods_receipt_id'  => $grnId,
            'product_id'        => $productId,
            'expected_qty'      => (float) ($input['expected_qty'] ?? $received),
            'received_qty'      => $received,
            'accepted_qty'      => $inspStatus === 'passed' ? $received : 0,
            'rejected_qty'      => $inspStatus === 'passed' ? 0 : $received,
            'batch_no'          => $batchNo ?: null,
            'mfg_date'          => $input['mfg_date'] ?? null,
            'expiry_date'       => $expiryDate,
            'batch_id'          => $batchId,
            'inspection_status' => $inspStatus,
            'inspection_notes'  => trim((string) ($input['inspection_notes'] ?? '')),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $itemId = (int) $this->db->insertID();

        $recs  = $this->rules->recommendPositions($ctx->companyId, (int) $grn['warehouse_id'], (int) $grn['client_id'], $productId, $batchId, $received, $prefZone);
        $recId = !empty($recs[0]['id']) ? (int) $recs[0]['id'] : null;

        $this->db->table('wims_putaway_tasks')->insert([
            'company_id'              => $ctx->companyId,
            'warehouse_id'            => (int) $grn['warehouse_id'],
            'goods_receipt_item_id'   => $itemId,
            'client_id'               => (int) $grn['client_id'],
            'product_id'              => $productId,
            'batch_id'                => $batchId,
            'qty'                     => $received,
            'stock_status'            => $stockStatus,
            'recommended_position_id' => $recId,
            'status'                  => 'pending',
            'created_at'              => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function confirmPutaway(int $taskId, string $scannedLocationCode, string $idempotencyKey, TenantContext $ctx, ?string $overrideReason = null): int
    {
        $task = $this->db->table('wims_putaway_tasks')
            ->where('company_id', $ctx->companyId)
            ->where('id', $taskId)
            ->get()->getRowArray();

        if (!$task) {
            throw new DomainException('NOT_FOUND');
        }
        if ($task['status'] === 'confirmed') {
            return (int) $task['txn_id'];
        }

        $pos = $this->db->table('wims_positions')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', (int) $task['warehouse_id'])
            ->groupStart()
            ->where('location_code', strtoupper(trim($scannedLocationCode)))
            ->orWhere('id', ctype_digit($scannedLocationCode) ? (int) $scannedLocationCode : 0)
            ->groupEnd()
            ->get()->getRowArray();

        if (!$pos) {
            throw new DomainException('POSITION_NOT_FOUND');
        }
        $actualPosId = (int) $pos['id'];

        $this->rules->validatePosition(
            $ctx->companyId,
            (int) $task['warehouse_id'],
            (int) $task['client_id'],
            (int) $task['product_id'],
            (int) $task['batch_id'],
            (float) $task['qty'],
            $actualPosId
        );

        $recId = $task['recommended_position_id'] ? (int) $task['recommended_position_id'] : null;
        if ($recId !== null && $actualPosId !== $recId && trim((string) $overrideReason) === '') {
            throw new DomainException('OVERRIDE_REASON_REQUIRED');
        }

        $txnId = $this->stock->receive($ctx->companyId, $ctx->userId, $idempotencyKey, [
            'position_id'  => $actualPosId,
            'product_id'   => (int) $task['product_id'],
            'client_id'    => (int) $task['client_id'],
            'batch_id'     => (int) $task['batch_id'],
            'qty'          => (float) $task['qty'],
            'status'       => $task['stock_status'],
            'reference_no' => 'PUT-' . $taskId,
            'reason'       => $overrideReason ? 'Putaway override: ' . $overrideReason : 'Putaway confirmed',
        ], $ctx);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_putaway_tasks')->where('id', $taskId)->update([
            'actual_position_id' => $actualPosId,
            'override_reason'    => $overrideReason,
            'status'             => 'confirmed',
            'confirmed_by'       => $ctx->userId ?: null,
            'confirmed_at'       => $now,
            'txn_id'             => $txnId,
        ]);

        if ($overrideReason !== null && trim($overrideReason) !== '') {
            $this->audit->record($ctx->companyId, $ctx->userId ?: null, 'putaway_override', 'putaway_task', (string) $taskId, ['recommended_position_id' => $recId], ['actual_position_id' => $actualPosId, 'override_reason' => $overrideReason], $ctx->ipAddress, $ctx->requestId);
        }

        return $txnId;
    }
}

