<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class HandlingUnitService
{
    private const ALLOWED_TRANSITIONS = [
        WimsStatus::HU_CREATED => [
            WimsStatus::HU_RECEIVED, WimsStatus::HU_INSPECTED, WimsStatus::HU_STORED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_QUARANTINED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_RECEIVED => [
            WimsStatus::HU_INSPECTED, WimsStatus::HU_STORED, WimsStatus::HU_QUARANTINED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_INSPECTED => [
            WimsStatus::HU_STORED, WimsStatus::HU_RESERVED, WimsStatus::HU_AT_STAGING,
            WimsStatus::HU_QUARANTINED, WimsStatus::HU_DAMAGED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_STORED => [
            WimsStatus::HU_RESERVED, WimsStatus::HU_AT_STAGING, WimsStatus::HU_DAMAGED,
            WimsStatus::HU_QUARANTINED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_RESERVED => [
            WimsStatus::HU_AT_STAGING, WimsStatus::HU_STORED, WimsStatus::HU_LOADED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_QUARANTINED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_AT_STAGING => [
            WimsStatus::HU_LOADED, WimsStatus::HU_RESERVED, WimsStatus::HU_STORED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_QUARANTINED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_LOADED => [
            WimsStatus::HU_IN_TRANSIT, WimsStatus::HU_DISPATCHED, WimsStatus::HU_AT_STAGING,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_IN_TRANSIT => [
            WimsStatus::HU_DISPATCHED, WimsStatus::HU_DELIVERED, WimsStatus::HU_RETURNED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_DISPATCHED => [
            WimsStatus::HU_IN_TRANSIT, WimsStatus::HU_DELIVERED, WimsStatus::HU_RETURNED,
            WimsStatus::HU_DAMAGED, WimsStatus::HU_MISSING,
        ],
        WimsStatus::HU_DELIVERED => [
            WimsStatus::HU_RETURNED, WimsStatus::HU_DAMAGED,
        ],
        WimsStatus::HU_RETURNED => [
            WimsStatus::HU_INSPECTED, WimsStatus::HU_QUARANTINED, WimsStatus::HU_DAMAGED, WimsStatus::HU_STORED,
        ],
        WimsStatus::HU_DAMAGED => [
            WimsStatus::HU_QUARANTINED, WimsStatus::HU_RETURNED,
        ],
        WimsStatus::HU_MISSING => [
            WimsStatus::HU_STORED, WimsStatus::HU_QUARANTINED, WimsStatus::HU_DAMAGED,
        ],
        WimsStatus::HU_QUARANTINED => [
            WimsStatus::HU_INSPECTED, WimsStatus::HU_DAMAGED, WimsStatus::HU_RETURNED, WimsStatus::HU_STORED,
        ],
    ];

    private BaseConnection $db;
    private AuditService $audit;
    private SsccService $sscc;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
        $this->sscc  = new SsccService();
    }

    public static function allStatuses(): array
    {
        return array_keys(self::ALLOWED_TRANSITIONS);
    }

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return in_array($to, self::allStatuses(), true);
        }

        return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
    }

    public function createHandlingUnit(array $data, TenantContext $ctx): array
    {
        $warehouseId = (int) ($data['warehouse_id'] ?? 0);
        $huTypeId    = (int) ($data['hu_type_id'] ?? 0);
        if ($warehouseId <= 0 || $huTypeId <= 0) {
            throw new DomainException('warehouse_id and hu_type_id are required.');
        }

        $huType = $this->db->table('wims_hu_types')->where('id', $huTypeId)->get()->getRowArray();
        if (!$huType) {
            throw new DomainException('Handling unit type not found.');
        }

        $now  = gmdate('Y-m-d H:i:s');
        $huNo = trim((string) ($data['hu_no'] ?? ''));
        if ($huNo === '') {
            $huNo = 'HU-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $dup = $this->db->table('wims_handling_units')
            ->where('company_id', $ctx->companyId)
            ->where('hu_no', $huNo)
            ->countAllResults();
        if ($dup > 0) {
            throw new DomainException('Handling unit number already exists: ' . $huNo);
        }

        $ssccValue = null;
        if (!empty($data['sscc'])) {
            $candidate = trim((string) $data['sscc']);
            if (!$this->sscc->isValidSscc($candidate)) {
                throw new DomainException('Provided SSCC has an invalid check digit.');
            }
            $ssccValue = $candidate;
        } elseif (!empty($data['generate_sscc'])) {
            $prefix = $this->sscc->resolveCompanyPrefix($this->db, $ctx->companyId);
            if ($prefix !== null) {
                $maxRow    = $this->db->table('wims_handling_units')->selectMax('id')->get()->getRowArray();
                $serial    = (int) ($maxRow['id'] ?? 0) + 1;
                $ssccValue = $this->sscc->generateSscc($prefix, $serial);
            }
        }

        $tareWeight = isset($data['tare_weight']) ? (float) $data['tare_weight'] : (float) $huType['default_tare_weight'];
        $netWeight  = isset($data['net_weight']) ? (float) $data['net_weight'] : 0.0;
        $gross      = $tareWeight + $netWeight;
        $positionId = !empty($data['current_position_id']) ? (int) $data['current_position_id'] : null;
        $qrValue    = sprintf('HU:%s|SSCC:%s', $huNo, $ssccValue ?? 'INTERNAL');

        $this->db->transStart();
        $this->db->table('wims_handling_units')->insert([
            'company_id'          => $ctx->companyId,
            'warehouse_id'        => $warehouseId,
            'hu_type_id'          => $huTypeId,
            'hu_no'               => $huNo,
            'sscc'                => $ssccValue,
            'parent_hu_id'        => null,
            'current_position_id' => $positionId,
            'client_id'           => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'status'              => WimsStatus::HU_CREATED,
            'gross_weight'        => number_format($gross, 4, '.', ''),
            'tare_weight'         => number_format($tareWeight, 4, '.', ''),
            'net_weight'          => number_format($netWeight, 4, '.', ''),
            'volume_cbm'          => number_format((float) ($data['volume_cbm'] ?? 0), 4, '.', ''),
            'barcode_value'       => $huNo,
            'qr_value'            => $qrValue,
            'notes'               => $data['notes'] ?? null,
            'created_by'          => $ctx->userId,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $huId = (int) $this->db->insertID();

        $this->db->table('wims_hu_movements')->insert([
            'company_id'       => $ctx->companyId,
            'warehouse_id'     => $warehouseId,
            'handling_unit_id' => $huId,
            'event_type'       => 'create',
            'to_position_id'   => $positionId,
            'to_status'        => WimsStatus::HU_CREATED,
            'scan_code'        => $huNo,
            'notes'            => 'Handling unit created',
            'performed_by'     => $ctx->userId,
            'created_at'       => $now,
        ]);

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId,
            WimsStatus::AUDIT_CREATE,
            'handling_unit',
            (string) $huId,
            null,
            ['hu_no' => $huNo, 'sscc' => $ssccValue],
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transComplete();

        return $this->db->table('wims_handling_units')->where('id', $huId)->get()->getRowArray();
    }

    public function addContentItem(int $huId, array $item, TenantContext $ctx): array
    {
        $hu = $this->db->table('wims_handling_units')
            ->where('company_id', $ctx->companyId)
            ->where('id', $huId)
            ->get()
            ->getRowArray();
        if (!$hu) {
            throw new DomainException('Handling unit not found.');
        }

        $itemRef = trim((string) ($item['item_ref'] ?? ''));
        if ($itemRef === '') {
            $itemRef = 'ITEM-' . strtoupper(bin2hex(random_bytes(4)));
        }

        $dup = $this->db->table('wims_hu_contents')
            ->where('company_id', $ctx->companyId)
            ->where('item_ref', $itemRef)
            ->countAllResults();
        if ($dup > 0) {
            throw new DomainException('Duplicate item_ref: ' . $itemRef);
        }

        $qty    = (float) ($item['qty'] ?? 1);
        $weight = (float) ($item['weight'] ?? 0);
        $volume = (float) ($item['volume'] ?? 0);
        if ($qty <= 0) {
            throw new DomainException('Content quantity must be positive.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_hu_contents')->insert([
            'company_id'       => $ctx->companyId,
            'handling_unit_id' => $huId,
            'item_ref'         => $itemRef,
            'product_id'       => !empty($item['product_id']) ? (int) $item['product_id'] : null,
            'batch_id'         => !empty($item['batch_id']) ? (int) $item['batch_id'] : null,
            'serial_id'        => !empty($item['serial_id']) ? (int) $item['serial_id'] : null,
            'qty'              => number_format($qty, 4, '.', ''),
            'uom'              => trim((string) ($item['uom'] ?? 'EA')) ?: 'EA',
            'weight'           => number_format($weight, 4, '.', ''),
            'volume'           => number_format($volume, 4, '.', ''),
            'status'           => WimsStatus::ACTIVE,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $contentId = (int) $this->db->insertID();

        $newNet   = (float) $hu['net_weight'] + $weight;
        $newGross = (float) $hu['tare_weight'] + $newNet;
        $newVol   = (float) $hu['volume_cbm'] + $volume;

        $this->db->table('wims_handling_units')->where('id', $huId)->update([
            'net_weight'   => number_format($newNet, 4, '.', ''),
            'gross_weight' => number_format($newGross, 4, '.', ''),
            'volume_cbm'   => number_format($newVol, 4, '.', ''),
            'updated_at'   => $now,
        ]);
        $this->db->transComplete();

        return $this->db->table('wims_hu_contents')->where('id', $contentId)->get()->getRowArray();
    }

    public function packChildIntoParent(int $childHuId, int $parentHuId, TenantContext $ctx): void
    {
        if ($childHuId === $parentHuId) {
            throw new DomainException('A handling unit cannot be packed into itself.');
        }

        $this->db->transStart();
        $ids = [$childHuId, $parentHuId];
        sort($ids);
        foreach ($ids as $lockId) {
            $this->db->query('SELECT id FROM wims_handling_units WHERE id = ? AND company_id = ? FOR UPDATE', [$lockId, $ctx->companyId]);
        }

        $child  = $this->db->table('wims_handling_units')->where('company_id', $ctx->companyId)->where('id', $childHuId)->get()->getRowArray();
        $parent = $this->db->table('wims_handling_units')->where('company_id', $ctx->companyId)->where('id', $parentHuId)->get()->getRowArray();
        if (!$child || !$parent) {
            throw new DomainException('Parent or child handling unit not found.');
        }

        // Prevent circular nesting
        $ancestorId = $parent['parent_hu_id'] ? (int) $parent['parent_hu_id'] : null;
        $hops       = 0;
        while ($ancestorId !== null && $hops < 32) {
            if ($ancestorId === $childHuId) {
                throw new DomainException('Circular nesting detected.');
            }
            $anc        = $this->db->table('wims_handling_units')->select('parent_hu_id')->where('id', $ancestorId)->get()->getRowArray();
            $ancestorId = ($anc && $anc['parent_hu_id']) ? (int) $anc['parent_hu_id'] : null;
            $hops++;
        }

        $now        = gmdate('Y-m-d H:i:s');
        $oldParent  = $child['parent_hu_id'] ? (int) $child['parent_hu_id'] : null;
        $targetPos  = $parent['current_position_id'] ? (int) $parent['current_position_id'] : ($child['current_position_id'] ? (int) $child['current_position_id'] : null);

        $this->db->table('wims_handling_units')->where('id', $childHuId)->update([
            'parent_hu_id'        => $parentHuId,
            'current_position_id' => $targetPos,
            'updated_at'          => $now,
        ]);

        $this->db->table('wims_hu_movements')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => (int) $child['warehouse_id'],
            'handling_unit_id'  => $childHuId,
            'event_type'        => 'pack',
            'from_position_id'  => $child['current_position_id'],
            'to_position_id'    => $targetPos,
            'from_parent_hu_id' => $oldParent,
            'to_parent_hu_id'   => $parentHuId,
            'from_status'       => $child['status'],
            'to_status'         => $child['status'],
            'scan_code'         => $child['hu_no'],
            'reference_type'    => 'parent_hu',
            'reference_id'      => $parentHuId,
            'notes'             => 'Packed into ' . $parent['hu_no'],
            'performed_by'      => $ctx->userId,
            'created_at'        => $now,
        ]);

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId,
            WimsStatus::AUDIT_UPDATE,
            'handling_unit',
            (string) $childHuId,
            ['parent_hu_id' => $oldParent],
            ['parent_hu_id' => $parentHuId],
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transComplete();
    }

    public function unpackChild(int $childHuId, ?int $toPositionId, TenantContext $ctx): void
    {
        $this->db->transStart();
        $this->db->query('SELECT id FROM wims_handling_units WHERE id = ? AND company_id = ? FOR UPDATE', [$childHuId, $ctx->companyId]);

        $child = $this->db->table('wims_handling_units')->where('company_id', $ctx->companyId)->where('id', $childHuId)->get()->getRowArray();
        if (!$child) {
            throw new DomainException('Handling unit not found.');
        }
        if (empty($child['parent_hu_id'])) {
            throw new DomainException('Handling unit is not packed inside a parent.');
        }

        $now       = gmdate('Y-m-d H:i:s');
        $oldParent = (int) $child['parent_hu_id'];
        $newPos    = $toPositionId ?? ($child['current_position_id'] ? (int) $child['current_position_id'] : null);

        $this->db->table('wims_handling_units')->where('id', $childHuId)->update([
            'parent_hu_id'        => null,
            'current_position_id' => $newPos,
            'updated_at'          => $now,
        ]);

        $this->db->table('wims_hu_movements')->insert([
            'company_id'        => $ctx->companyId,
            'warehouse_id'      => (int) $child['warehouse_id'],
            'handling_unit_id'  => $childHuId,
            'event_type'        => 'unpack',
            'from_position_id'  => $child['current_position_id'],
            'to_position_id'    => $newPos,
            'from_parent_hu_id' => $oldParent,
            'to_parent_hu_id'   => null,
            'from_status'       => $child['status'],
            'to_status'         => $child['status'],
            'scan_code'         => $child['hu_no'],
            'reference_type'    => 'parent_hu',
            'reference_id'      => $oldParent,
            'notes'             => 'Unpacked from parent HU #' . $oldParent,
            'performed_by'      => $ctx->userId,
            'created_at'        => $now,
        ]);

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId,
            WimsStatus::AUDIT_UPDATE,
            'handling_unit',
            (string) $childHuId,
            ['parent_hu_id' => $oldParent],
            ['parent_hu_id' => null, 'current_position_id' => $newPos],
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transComplete();
    }

    public function scanByCode(
        string $scanCode,
        ?int $toPositionId,
        ?string $toStatus,
        ?string $notes,
        TenantContext $ctx
    ): array {
        $code = trim($scanCode);
        if ($code === '') {
            throw new DomainException('Scan code is required.');
        }

        $hu = $this->db->table('wims_handling_units')
            ->where('company_id', $ctx->companyId)
            ->groupStart()
                ->where('hu_no', $code)
                ->orWhere('sscc', $code)
                ->orWhere('barcode_value', $code)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (!$hu) {
            throw new DomainException('Handling unit not found for scan code: ' . $code);
        }

        return $this->moveOrScan((int) $hu['id'], $toPositionId, $toStatus, 'scan', $code, $notes, $ctx);
    }

    public function moveOrScan(
        int $huId,
        ?int $toPositionId,
        ?string $toStatus,
        string $eventType,
        ?string $scanCode,
        ?string $notes,
        TenantContext $ctx
    ): array {
        $this->db->transStart();

        $hu = $this->db->query(
            'SELECT * FROM wims_handling_units WHERE id = ? AND company_id = ? FOR UPDATE',
            [$huId, $ctx->companyId]
        )->getRowArray();

        if (!$hu) {
            throw new DomainException('Handling unit not found.');
        }

        $fromStatus = (string) $hu['status'];
        $nextStatus = ($toStatus !== null && trim($toStatus) !== '') ? trim($toStatus) : $fromStatus;
        if (!self::canTransition($fromStatus, $nextStatus)) {
            throw new DomainException("Illegal handling-unit status transition from {$fromStatus} to {$nextStatus}.");
        }

        $fromPos = $hu['current_position_id'] ? (int) $hu['current_position_id'] : null;
        $nextPos = $toPositionId ?? $fromPos;
        $now     = gmdate('Y-m-d H:i:s');

        $this->db->table('wims_handling_units')->where('id', $huId)->update([
            'current_position_id' => $nextPos,
            'status'              => $nextStatus,
            'updated_at'          => $now,
        ]);

        $this->db->table('wims_hu_movements')->insert([
            'company_id'       => $ctx->companyId,
            'warehouse_id'     => (int) $hu['warehouse_id'],
            'handling_unit_id' => $huId,
            'event_type'       => $eventType,
            'from_position_id' => $fromPos,
            'to_position_id'   => $nextPos,
            'from_status'      => $fromStatus,
            'to_status'        => $nextStatus,
            'scan_code'        => $scanCode ?? $hu['hu_no'],
            'notes'            => $notes,
            'performed_by'     => $ctx->userId,
            'created_at'       => $now,
        ]);

        // Cascade position movement to all nested descendants (one movement row per child)
        $movedChildren = 0;
        if ($nextPos !== $fromPos) {
            $descendants = $this->collectDescendantIds($huId, $ctx->companyId);
            sort($descendants);
            foreach ($descendants as $childId) {
                $child = $this->db->query(
                    'SELECT * FROM wims_handling_units WHERE id = ? AND company_id = ? FOR UPDATE',
                    [$childId, $ctx->companyId]
                )->getRowArray();
                if (!$child) {
                    continue;
                }
                $childFromPos = $child['current_position_id'] ? (int) $child['current_position_id'] : null;
                $this->db->table('wims_handling_units')->where('id', $childId)->update([
                    'current_position_id' => $nextPos,
                    'updated_at'          => $now,
                ]);
                $this->db->table('wims_hu_movements')->insert([
                    'company_id'       => $ctx->companyId,
                    'warehouse_id'     => (int) $child['warehouse_id'],
                    'handling_unit_id' => $childId,
                    'event_type'       => 'parent_move',
                    'from_position_id' => $childFromPos,
                    'to_position_id'   => $nextPos,
                    'from_status'      => $child['status'],
                    'to_status'        => $child['status'],
                    'scan_code'        => $scanCode ?? $hu['hu_no'],
                    'reference_type'   => 'parent_hu',
                    'reference_id'     => $huId,
                    'notes'            => 'Moved with parent ' . $hu['hu_no'],
                    'performed_by'     => $ctx->userId,
                    'created_at'       => $now,
                ]);
                $movedChildren++;
            }
        }

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId,
            WimsStatus::AUDIT_UPDATE,
            'handling_unit',
            (string) $huId,
            ['status' => $fromStatus, 'current_position_id' => $fromPos],
            ['status' => $nextStatus, 'current_position_id' => $nextPos, 'moved_children' => $movedChildren],
            $ctx->ipAddress,
            $ctx->requestId
        );

        $this->db->transComplete();

        return [
            'handling_unit'  => $this->db->table('wims_handling_units')->where('id', $huId)->get()->getRowArray(),
            'moved_children' => $movedChildren,
        ];
    }

    public function getHistoryTimeline(int $huId, int $companyId): array
    {
        $hu = $this->db->table('wims_handling_units hu')
            ->select('hu.*, ht.name AS hu_type_name, pos.location_code')
            ->join('wims_hu_types ht', 'ht.id = hu.hu_type_id', 'left')
            ->join('wims_positions pos', 'pos.id = hu.current_position_id', 'left')
            ->where('hu.company_id', $companyId)
            ->where('hu.id', $huId)
            ->get()
            ->getRowArray();

        if (!$hu) {
            throw new DomainException('Handling unit not found.');
        }

        $contents = $this->db->table('wims_hu_contents c')
            ->select('c.*, p.sku, p.product_name')
            ->join('wims_products p', 'p.id = c.product_id', 'left')
            ->where('c.company_id', $companyId)
            ->where('c.handling_unit_id', $huId)
            ->orderBy('c.id', 'ASC')
            ->get()
            ->getResultArray();

        $children = $this->db->table('wims_handling_units hu')
            ->select('hu.*, ht.name AS hu_type_name')
            ->join('wims_hu_types ht', 'ht.id = hu.hu_type_id', 'left')
            ->where('hu.company_id', $companyId)
            ->where('hu.parent_hu_id', $huId)
            ->orderBy('hu.id', 'ASC')
            ->get()
            ->getResultArray();

        $movements = $this->db->table('wims_hu_movements m')
            ->select('m.*, fp.location_code AS from_location, tp.location_code AS to_location')
            ->join('wims_positions fp', 'fp.id = m.from_position_id', 'left')
            ->join('wims_positions tp', 'tp.id = m.to_position_id', 'left')
            ->where('m.company_id', $companyId)
            ->where('m.handling_unit_id', $huId)
            ->orderBy('m.id', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'handling_unit' => $hu,
            'contents'      => $contents,
            'children'      => $children,
            'movements'     => $movements,
        ];
    }

    private function collectDescendantIds(int $parentId, int $companyId): array
    {
        $result = [];
        $queue  = [$parentId];
        while ($queue !== []) {
            $current = array_shift($queue);
            $rows    = $this->db->table('wims_handling_units')
                ->select('id')
                ->where('company_id', $companyId)
                ->where('parent_hu_id', $current)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $cid = (int) $row['id'];
                if (!in_array($cid, $result, true)) {
                    $result[] = $cid;
                    $queue[]  = $cid;
                }
            }
        }

        return $result;
    }
}
