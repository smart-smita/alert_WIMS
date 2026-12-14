<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class AdjustmentCountService
{
    private BaseConnection $db;
    private StockService $stock;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->stock = new StockService($db);
        $this->audit = new AuditService($db);
    }

    public function requestAdjustment(array $input, TenantContext $ctx): int
    {
        $whId      = (int) ($input['warehouse_id'] ?? 0);
        $posId     = (int) ($input['position_id'] ?? 0);
        $productId = (int) ($input['product_id'] ?? 0);
        $delta     = (float) ($input['qty_delta'] ?? 0);
        $notes     = trim((string) ($input['reason_notes'] ?? ''));

        if ($whId <= 0 || $posId <= 0 || $productId <= 0 || abs($delta) < 0.0001 || $notes === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $whId,
            'client_id'    => (int) ($input['client_id'] ?? 0),
            'position_id'  => $posId,
            'product_id'   => $productId,
            'batch_id'     => (int) ($input['batch_id'] ?? 0),
            'reason_id'    => !empty($input['reason_id']) ? (int) $input['reason_id'] : null,
            'qty_delta'    => $delta,
            'reason_notes' => $notes,
            'requested_by' => $ctx->userId,
            'status'       => 'pending',
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_adjustment_requests')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'adjustment_request', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function approveAdjustment(int $reqId, string $idempotencyKey, TenantContext $ctx): int
    {
        $req = $this->db->table('wims_adjustment_requests')
            ->where('company_id', $ctx->companyId)
            ->where('id', $reqId)
            ->get()->getRowArray();

        if (!$req) {
            throw new DomainException('NOT_FOUND');
        }
        if ($req['status'] !== 'pending') {
            throw new DomainException('ALREADY_PROCESSED');
        }

        (new PermissionService($this->db))->assertNotSelfApproval((int) $req['requested_by'], $ctx->userId);

        $txnId = $this->stock->adjust($ctx->companyId, $ctx->userId, $idempotencyKey, [
            'position_id'  => (int) $req['position_id'],
            'product_id'   => (int) $req['product_id'],
            'client_id'    => (int) $req['client_id'],
            'batch_id'     => (int) $req['batch_id'],
            'qty_delta'    => (float) $req['qty_delta'],
            'reason'       => $req['reason_notes'],
            'reference_no' => 'ADJ-' . $reqId,
        ], $ctx);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_adjustment_requests')->where('id', $reqId)->update([
            'status'      => 'approved',
            'approved_by' => $ctx->userId,
            'txn_id'      => $txnId,
            'approved_at' => $now,
            'updated_at'  => $now,
        ]);

        return $txnId;
    }

    public function createCount(array $input, TenantContext $ctx): int
    {
        $whId  = (int) ($input['warehouse_id'] ?? 0);
        $type  = in_array($input['count_type'] ?? '', ['cycle', 'partial', 'full'], true) ? $input['count_type'] : 'cycle';
        $refNo = strtoupper(trim((string) ($input['reference_no'] ?? ('CNT-' . gmdate('YmdHis')))));
        if ($whId <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_counts')->insert([
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $whId,
            'count_type'   => $type,
            'reference_no' => $refNo,
            'status'       => 'open',
            'created_by'   => $ctx->userId,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        return (int) $this->db->insertID();
    }

    public function recordCountLine(int $countId, array $input, TenantContext $ctx): int
    {
        $posId     = (int) ($input['position_id'] ?? 0);
        $productId = (int) ($input['product_id'] ?? 0);
        $clientId  = (int) ($input['client_id'] ?? 0);
        $batchId   = (int) ($input['batch_id'] ?? 0);
        $counted   = (float) ($input['counted_qty'] ?? 0);

        $bal = $this->db->table('wims_inventory_balances')
            ->where('company_id', $ctx->companyId)
            ->where('position_id', $posId)
            ->where('client_id', $clientId)
            ->where('product_id', $productId)
            ->where('batch_id', $batchId)
            ->where('status', WimsStatus::INV_AVAILABLE)
            ->get()->getRowArray();

        $systemQty = (float) ($bal['qty_on_hand'] ?? 0);
        $variance  = round($counted - $systemQty, 4);

        $this->db->table('wims_count_lines')->insert([
            'company_id'   => $ctx->companyId,
            'count_id'     => $countId,
            'position_id'  => $posId,
            'client_id'    => $clientId,
            'product_id'   => $productId,
            'batch_id'     => $batchId,
            'system_qty'   => $systemQty,
            'counted_qty'  => $counted,
            'variance_qty' => $variance,
            'status'       => 'recorded',
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function submitCount(int $countId, TenantContext $ctx): string
    {
        $count = $this->db->table('wims_counts')->where('company_id', $ctx->companyId)->where('id', $countId)->get()->getRowArray();
        if (!$count) {
            throw new DomainException('NOT_FOUND');
        }

        $rule = $this->db->table('wims_approval_rules')
            ->where('company_id', $ctx->companyId)
            ->where('rule_key', 'count_variance')
            ->get()->getRowArray();
        $threshold = (float) ($rule['min_variance_qty'] ?? 0);

        $lines          = $this->db->table('wims_count_lines')->where('count_id', $countId)->get()->getResultArray();
        $needsApproval  = false;

        foreach ($lines as $l) {
            $var = (float) $l['variance_qty'];
            if (abs($var) > 0.0001) {
                $adjId = $this->requestAdjustment([
                    'warehouse_id' => (int) $count['warehouse_id'],
                    'client_id'    => (int) $l['client_id'],
                    'position_id'  => (int) $l['position_id'],
                    'product_id'   => (int) $l['product_id'],
                    'batch_id'     => (int) $l['batch_id'],
                    'qty_delta'    => $var,
                    'reason_notes' => 'Count variance #' . $count['reference_no'],
                ], $ctx);
                $this->db->table('wims_count_lines')->where('id', (int) $l['id'])->update(['adjustment_request_id' => $adjId]);
                if (abs($var) > $threshold) {
                    $needsApproval = true;
                }
            }
        }

        $newStatus = $needsApproval ? 'pending_approval' : 'posted';
        $this->db->table('wims_counts')->where('id', $countId)->update(['status' => $newStatus, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        return $newStatus;
    }
}

