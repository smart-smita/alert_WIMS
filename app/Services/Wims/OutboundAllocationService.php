<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class OutboundAllocationService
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

    public function allocateOrder(
        int $orderId,
        string $idempotencyKey,
        TenantContext $ctx,
        bool $createPickList = true,
        ?int $stagingPositionId = null
    ): array {
        $order = $this->db->table('wims_dispatch_orders')
            ->where('company_id', $ctx->companyId)
            ->where('id', $orderId)
            ->get()->getRowArray();

        if (!$order) {
            throw new DomainException('NOT_FOUND');
        }

        $items = $this->db->table('wims_dispatch_items')
            ->where('company_id', $ctx->companyId)
            ->where('dispatch_order_id', $orderId)
            ->get()->getResultArray();

        if ($items === []) {
            throw new DomainException('ORDER_HAS_NO_ITEMS');
        }

        $today   = gmdate('Y-m-d');
        $now     = gmdate('Y-m-d H:i:s');
        $pickSet = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $needed    = (float) $item['requested_qty'] - (float) $item['allocated_qty'];
            if ($needed <= 0) {
                continue;
            }

            $rules = $this->db->table('wims_product_handling_rules')
                ->where('company_id', $ctx->companyId)
                ->where('product_id', $productId)
                ->get()->getRowArray();

            $pickRule     = strtoupper((string) ($rules['pick_rule'] ?? 'FEFO'));
            $minShelfDays = (int) ($rules['min_shelf_life_days'] ?? 0);
            $minExpDate   = $minShelfDays > 0 ? gmdate('Y-m-d', strtotime("+{$minShelfDays} days")) : $today;

            $orderBy = $pickRule === 'FIFO'
                ? 'b.id ASC'
                : 'CASE WHEN pb.expiry_date IS NULL THEN 1 ELSE 0 END ASC, pb.expiry_date ASC, b.id ASC';

            $candidates = $this->db->table('wims_inventory_balances b')
                ->select('b.*, pb.expiry_date, pb.status AS batch_status')
                ->join('wims_positions p', 'p.id = b.position_id', 'inner')
                ->join('wims_racks r', 'r.id = p.rack_id', 'inner')
                ->join('wims_product_batches pb', 'pb.id = b.batch_id', 'left')
                ->where('b.company_id', $ctx->companyId)
                ->where('b.warehouse_id', (int) $order['warehouse_id'])
                ->where('b.product_id', $productId)
                ->where('b.status', WimsStatus::INV_AVAILABLE)
                ->where('(b.qty_on_hand - b.qty_reserved) >', 0, false)
                ->where('r.inspection_status !=', WimsStatus::INSPECTION_BLOCKED)
                ->where('r.safety_status !=', 'Blocked')
                ->where('p.position_status !=', 'Blocked')
                ->orderBy($orderBy, '', false)
                ->get()->getResultArray();

            $allocatedForItem = 0.0;
            foreach ($candidates as $cand) {
                if ($needed <= 0) {
                    break;
                }
                if ((int) $cand['batch_id'] > 0) {
                    if (($cand['batch_status'] ?? 'active') === 'quarantined') {
                        continue;
                    }
                    if (!empty($cand['expiry_date']) && $cand['expiry_date'] < $minExpDate) {
                        continue;
                    }
                }

                $avail = (float) $cand['qty_on_hand'] - (float) $cand['qty_reserved'];
                $take  = min($needed, $avail);
                if ($take <= 0) {
                    continue;
                }

                $resKey = $idempotencyKey . '-item-' . $item['id'] . '-bal-' . $cand['id'];
                $this->stock->reserve($ctx->companyId, $ctx->userId, $resKey, [
                    'position_id'    => (int) $cand['position_id'],
                    'product_id'     => $productId,
                    'client_id'      => (int) $cand['client_id'],
                    'batch_id'       => (int) $cand['batch_id'],
                    'qty'            => $take,
                    'reference_type' => 'dispatch_order',
                    'reference_id'   => (string) $orderId,
                    'reason'         => 'Outbound FEFO/FIFO allocation #' . $order['order_no'],
                ], $ctx);

                $pickSet[] = [
                    'dispatch_item_id' => (int) $item['id'],
                    'product_id'       => $productId,
                    'batch_id'         => (int) $cand['batch_id'],
                    'from_position_id' => (int) $cand['position_id'],
                    'target_qty'       => $take,
                ];

                $needed           -= $take;
                $allocatedForItem += $take;
            }

            if ($needed > 0.0001) {
                throw new DomainException('INSUFFICIENT_AVAILABLE_STOCK');
            }

            $this->db->table('wims_dispatch_items')->where('id', (int) $item['id'])->update([
                'allocated_qty' => round((float) $item['allocated_qty'] + $allocatedForItem, 4),
                'status'        => 'allocated',
            ]);
        }

        $pickListId = null;
        if ($createPickList && $pickSet !== []) {
            $this->db->table('wims_pick_lists')->insert([
                'company_id'          => $ctx->companyId,
                'warehouse_id'        => (int) $order['warehouse_id'],
                'dispatch_order_id'   => $orderId,
                'pick_list_no'        => 'PKL-' . $orderId . '-' . substr(bin2hex(random_bytes(3)), 0, 6),
                'staging_position_id' => $stagingPositionId,
                'status'              => 'open',
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $pickListId = (int) $this->db->insertID();

            foreach ($pickSet as $pl) {
                $this->db->table('wims_pick_lines')->insert([
                    'company_id'       => $ctx->companyId,
                    'warehouse_id'     => (int) $order['warehouse_id'],
                    'pick_list_id'     => $pickListId,
                    'dispatch_item_id' => $pl['dispatch_item_id'],
                    'product_id'       => $pl['product_id'],
                    'batch_id'         => $pl['batch_id'],
                    'from_position_id' => $pl['from_position_id'],
                    'target_qty'       => $pl['target_qty'],
                    'status'           => 'pending',
                ]);
            }
        }

        $this->db->table('wims_dispatch_orders')->where('id', $orderId)->update(['status' => 'allocated', 'updated_at' => $now]);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_UPDATE, 'dispatch_order', (string) $orderId, $order, ['status' => 'allocated', 'pick_list_id' => $pickListId], $ctx->ipAddress, $ctx->requestId);

        return ['order_id' => $orderId, 'pick_list_id' => $pickListId, 'lines_allocated' => count($pickSet)];
    }
}
