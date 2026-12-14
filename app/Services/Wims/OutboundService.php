<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class OutboundService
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

    public function createOrder(array $input, TenantContext $ctx): int
    {
        $whId     = (int) ($input['warehouse_id'] ?? 0);
        $custName = trim((string) ($input['customer_name'] ?? ''));
        $items    = $input['items'] ?? [];

        if ($whId <= 0 || $custName === '' || !is_array($items) || $items === []) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now     = gmdate('Y-m-d H:i:s');
        $orderNo = strtoupper(trim((string) ($input['order_no'] ?? ('DO-' . gmdate('YmdHis')))));

        $this->db->transBegin();
        $this->db->table('wims_dispatch_orders')->insert([
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $whId,
            'client_id'           => (int) ($input['client_id'] ?? 0),
            'order_no'            => $orderNo,
            'customer_name'       => $custName,
            'destination_address' => trim((string) ($input['destination_address'] ?? '')),
            'status'              => 'draft',
            'created_by'          => $ctx->userId ?: null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $orderId = (int) $this->db->insertID();

        foreach ($items as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            $qty = (float) ($it['qty'] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                $this->db->transRollback();
                throw new DomainException('VALIDATION_FAILED');
            }
            $this->db->table('wims_dispatch_items')->insert([
                'company_id'        => $ctx->companyId,
                'warehouse_id'      => $whId,
                'dispatch_order_id' => $orderId,
                'product_id'        => $pid,
                'requested_qty'     => $qty,
                'status'            => 'pending',
                'created_at'        => $now,
            ]);
        }

        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'dispatch_order', (string) $orderId, null, ['order_no' => $orderNo, 'items' => count($items)], $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $orderId;
    }

    public function confirmPickLine(
        int $pickLineId,
        string $scannedLocationCode,
        int $scannedProductId,
        float $pickedQty,
        string $idempotencyKey,
        TenantContext $ctx
    ): array {
        $line = $this->db->table('wims_pick_lines l')
            ->select('l.*, pl.staging_position_id, pl.dispatch_order_id, pos.location_code')
            ->join('wims_pick_lists pl', 'pl.id = l.pick_list_id', 'inner')
            ->join('wims_positions pos', 'pos.id = l.from_position_id', 'inner')
            ->where('l.company_id', $ctx->companyId)
            ->where('l.id', $pickLineId)
            ->get()->getRowArray();

        if (!$line) {
            throw new DomainException('NOT_FOUND');
        }
        if (strcasecmp(trim($scannedLocationCode), (string) $line['location_code']) !== 0) {
            throw new DomainException('LOCATION_SCAN_MISMATCH');
        }
        if ($scannedProductId !== (int) $line['product_id']) {
            throw new DomainException('PRODUCT_SCAN_MISMATCH');
        }

        $target   = (float) $line['target_qty'];
        $shortQty = max(0.0, round($target - $pickedQty, 4));
        $now      = gmdate('Y-m-d H:i:s');
        $txnId    = null;

        if ($pickedQty > 0 && !empty($line['staging_position_id'])) {
            $order = $this->db->table('wims_dispatch_orders')->where('id', (int) $line['dispatch_order_id'])->get()->getRowArray();
            $clientId = (int) ($order['client_id'] ?? 0);
            // Release reservation at source, transfer to staging, re-reserve at staging
            $this->stock->release($ctx->companyId, $ctx->userId, $idempotencyKey . '-rel', [
                'position_id' => (int) $line['from_position_id'],
                'product_id'  => (int) $line['product_id'],
                'client_id'   => $clientId,
                'batch_id'    => (int) $line['batch_id'],
                'qty'         => $pickedQty,
            ], $ctx);
            $txnId = $this->stock->transfer($ctx->companyId, $ctx->userId, $idempotencyKey . '-trf', [
                'from_position_id' => (int) $line['from_position_id'],
                'to_position_id'   => (int) $line['staging_position_id'],
                'product_id'       => (int) $line['product_id'],
                'client_id'        => $clientId,
                'batch_id'         => (int) $line['batch_id'],
                'qty'              => $pickedQty,
                'reason'           => 'Pick to staging',
            ], $ctx);
            $this->stock->reserve($ctx->companyId, $ctx->userId, $idempotencyKey . '-res', [
                'position_id'    => (int) $line['staging_position_id'],
                'product_id'     => (int) $line['product_id'],
                'client_id'      => $clientId,
                'batch_id'       => (int) $line['batch_id'],
                'qty'            => $pickedQty,
                'reference_type' => 'dispatch_order',
                'reference_id'   => (string) $line['dispatch_order_id'],
            ], $ctx);
        }

        $status = $shortQty > 0 ? 'short_picked' : 'picked';
        $this->db->table('wims_pick_lines')->where('id', $pickLineId)->update([
            'picked_qty' => $pickedQty,
            'short_qty'  => $shortQty,
            'status'     => $status,
            'txn_id'     => $txnId,
            'picked_at'  => $now,
        ]);

        $item = $this->db->table('wims_dispatch_items')->where('id', (int) $line['dispatch_item_id'])->get()->getRowArray();
        if ($item) {
            $this->db->table('wims_dispatch_items')->where('id', (int) $item['id'])->update([
                'picked_qty' => round((float) $item['picked_qty'] + $pickedQty, 4),
                'status'     => $status,
            ]);
        }

        // Short pick triggers a cycle count task
        $countId = null;
        if ($shortQty > 0) {
            $cntSvc  = new AdjustmentCountService($this->db);
            $countId = $cntSvc->createCount([
                'warehouse_id' => (int) $line['warehouse_id'],
                'count_type'   => 'cycle',
                'reference_no' => 'SHORT-PKL-' . $pickLineId,
            ], $ctx);
        }

        return ['status' => $status, 'picked_qty' => $pickedQty, 'short_qty' => $shortQty, 'count_id' => $countId];
    }

    public function packOrder(int $orderId, array $input, string $idempotencyKey, TenantContext $ctx): int
    {
        $order = $this->db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            throw new DomainException('NOT_FOUND');
        }

        $items = $this->db->table('wims_dispatch_items')->where('dispatch_order_id', $orderId)->get()->getResultArray();
        $now   = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();
        $this->db->table('wims_packages')->insert([
            'company_id'           => $ctx->companyId,
            'warehouse_id'         => (int) $order['warehouse_id'],
            'dispatch_order_id'    => $orderId,
            'package_no'           => strtoupper(trim((string) ($input['package_no'] ?? ('PKG-' . $orderId . '-' . gmdate('His'))))),
            'packaging_product_id' => !empty($input['packaging_product_id']) ? (int) $input['packaging_product_id'] : null,
            'weight_kg'            => (float) ($input['weight_kg'] ?? 0),
            'status'               => WimsStatus::PKG_NOT_SHIPPED,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $pkgId = (int) $this->db->insertID();

        foreach ($items as $it) {
            $qtyToPack = (float) $it['allocated_qty'] - (float) $it['packed_qty'];
            if ($qtyToPack <= 0) {
                continue;
            }
            $this->db->table('wims_package_lines')->insert([
                'company_id'       => $ctx->companyId,
                'package_id'       => $pkgId,
                'dispatch_item_id' => (int) $it['id'],
                'product_id'       => (int) $it['product_id'],
                'batch_id'         => 0,
                'qty'              => $qtyToPack,
                'created_at'       => $now,
            ]);
            $this->db->table('wims_dispatch_items')->where('id', (int) $it['id'])->update([
                'packed_qty' => round((float) $it['packed_qty'] + $qtyToPack, 4),
                'status'     => 'packed',
            ]);
        }

        if (!empty($input['packaging_product_id']) && !empty($input['packaging_position_id'])) {
            $this->stock->issue($ctx->companyId, $ctx->userId, $idempotencyKey . '-pkgmat', [
                'position_id'  => (int) $input['packaging_position_id'],
                'product_id'   => (int) $input['packaging_product_id'],
                'qty'          => 1,
                'reference_no' => 'PKG-' . $pkgId,
                'reason'       => 'Packaging material consumed',
            ], $ctx);
        }

        $this->db->table('wims_dispatch_orders')->where('id', $orderId)->update(['status' => 'packed', 'updated_at' => $now]);
        $this->db->transCommit();
        return $pkgId;
    }

    public function loadVehicle(int $orderId, array $input, TenantContext $ctx): int
    {
        $order = $this->db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            throw new DomainException('NOT_FOUND');
        }

        $vehicleNo = strtoupper(trim((string) ($input['vehicle_no'] ?? '')));
        if ($vehicleNo === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_vehicle_loads')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => (int) $order['warehouse_id'],
            'dispatch_order_id' => $orderId,
            'vehicle_no'        => $vehicleNo,
            'driver_name'       => trim((string) ($input['driver_name'] ?? '')),
            'dock_door'         => trim((string) ($input['dock_door'] ?? 'OUT-1')),
            'status'            => 'loaded',
            'loaded_by'         => $ctx->userId ?: null,
            'loaded_at'         => $now,
            'created_at'        => $now,
        ]);
        $loadId = (int) $this->db->insertID();
        $this->db->table('wims_dispatch_orders')->where('id', $orderId)->update(['status' => 'loaded', 'updated_at' => $now]);
        return $loadId;
    }

    public function gateOut(int $orderId, string $idempotencyKey, TenantContext $ctx): int
    {
        $order = $this->db->table('wims_dispatch_orders')->where('company_id', $ctx->companyId)->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            throw new DomainException('NOT_FOUND');
        }

        $items = $this->db->table('wims_dispatch_items')->where('dispatch_order_id', $orderId)->get()->getResultArray();
        foreach ($items as $it) {
            if ((float) $it['packed_qty'] < (float) $it['allocated_qty'] || (float) $it['allocated_qty'] <= 0) {
                throw new DomainException('PACK_AND_LOAD_REQUIRED');
            }
        }

        $load = $this->db->table('wims_vehicle_loads')
            ->where('company_id', $ctx->companyId)
            ->where('dispatch_order_id', $orderId)
            ->where('status', 'loaded')
            ->get()->getRowArray();

        if (!$load) {
            throw new DomainException('PACK_AND_LOAD_REQUIRED');
        }

        // Release reservations and issue stock from reserved positions
        $reservations = $this->db->table('wims_stock_reservations')
            ->where('company_id', $ctx->companyId)
            ->where('reference_type', 'dispatch_order')
            ->where('reference_id', (string) $orderId)
            ->where('status', 'active')
            ->get()->getResultArray();

        foreach ($reservations as $res) {
            $this->stock->release($ctx->companyId, $ctx->userId, $idempotencyKey . '-rel-' . $res['id'], [
                'position_id' => (int) $res['position_id'],
                'product_id'  => (int) $res['product_id'],
                'client_id'   => (int) $res['client_id'],
                'batch_id'    => (int) $res['batch_id'],
                'qty'         => (float) $res['qty'],
            ], $ctx);
            $this->stock->issue($ctx->companyId, $ctx->userId, $idempotencyKey . '-iss-' . $res['id'], [
                'position_id'  => (int) $res['position_id'],
                'product_id'   => (int) $res['product_id'],
                'client_id'    => (int) $res['client_id'],
                'batch_id'     => (int) $res['batch_id'],
                'qty'          => (float) $res['qty'],
                'reference_no' => $order['order_no'],
                'reason'       => 'Gate-out dispatch #' . $order['order_no'],
            ], $ctx);
            $this->db->table('wims_stock_reservations')->where('id', (int) $res['id'])->update(['status' => 'consumed', 'updated_at' => gmdate('Y-m-d H:i:s')]);
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('wims_packages')->where('dispatch_order_id', $orderId)->update(['status' => WimsStatus::PKG_SHIPPED, 'updated_at' => $now]);
        $this->db->table('wims_vehicle_loads')->where('id', (int) $load['id'])->update(['status' => 'departed']);
        $this->db->table('wims_dispatch_items')->where('dispatch_order_id', $orderId)->update(['status' => 'dispatched']);
        $this->db->table('wims_dispatch_orders')->where('id', $orderId)->update(['status' => 'dispatched', 'updated_at' => $now]);

        $this->db->table('wims_gate_out_logs')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => (int) $order['warehouse_id'],
            'dispatch_order_id' => $orderId,
            'vehicle_load_id'   => (int) $load['id'],
            'vehicle_no'        => $load['vehicle_no'],
            'gate_pass_no'      => 'GP-' . $orderId . '-' . gmdate('His'),
            'dispatched_by'     => $ctx->userId ?: null,
            'gate_out_at'       => $now,
            'created_at'        => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
