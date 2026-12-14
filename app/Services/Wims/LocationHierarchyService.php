<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class LocationHierarchyService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function getTree(int $companyId, int $warehouseId): array
    {
        $zones = $this->db->table('wims_zones')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->orderBy('zone_code', 'ASC')->get()->getResultArray();
        $aisles = $this->db->table('wims_aisles')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->orderBy('aisle_code', 'ASC')->get()->getResultArray();
        $rows = $this->db->table('wims_rack_rows')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->orderBy('row_code', 'ASC')->get()->getResultArray();
        $racks = $this->db->table('wims_racks')->where('company_id', $companyId)->where('warehouse_id', $warehouseId)->orderBy('rack_code', 'ASC')->get()->getResultArray();

        return [
            'zones'     => $zones,
            'aisles'    => $aisles,
            'rack_rows' => $rows,
            'racks'     => $racks,
        ];
    }

    public function createZone(array $input, TenantContext $ctx): int
    {
        $whId = (int) ($input['warehouse_id'] ?? 0);
        $code = strtoupper(trim((string) ($input['zone_code'] ?? '')));
        $name = trim((string) ($input['zone_name'] ?? ''));
        if ($whId <= 0 || $code === '' || $name === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $whId,
            'zone_code'    => $code,
            'zone_name'    => $name,
            'zone_type'    => trim((string) ($input['zone_type'] ?? 'Ambient')),
            'color_hex'    => trim((string) ($input['color_hex'] ?? '#3699FF')),
            'status'       => WimsStatus::ACTIVE,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_zones')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'zone', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function createAisle(array $input, TenantContext $ctx): int
    {
        $whId   = (int) ($input['warehouse_id'] ?? 0);
        $zoneId = (int) ($input['zone_id'] ?? 0);
        $code   = strtoupper(trim((string) ($input['aisle_code'] ?? '')));
        $name   = trim((string) ($input['aisle_name'] ?? $code));
        if ($whId <= 0 || $zoneId <= 0 || $code === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $whId,
            'zone_id'      => $zoneId,
            'aisle_code'   => $code,
            'aisle_name'   => $name,
            'status'       => WimsStatus::ACTIVE,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_aisles')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'aisle', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function createRackRow(array $input, TenantContext $ctx): int
    {
        $whId    = (int) ($input['warehouse_id'] ?? 0);
        $zoneId  = (int) ($input['zone_id'] ?? 0);
        $aisleId = (int) ($input['aisle_id'] ?? 0);
        $code    = strtoupper(trim((string) ($input['row_code'] ?? '')));
        $name    = trim((string) ($input['row_name'] ?? $code));
        if ($whId <= 0 || $zoneId <= 0 || $aisleId <= 0 || $code === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $whId,
            'zone_id'      => $zoneId,
            'aisle_id'     => $aisleId,
            'row_code'     => $code,
            'row_name'     => $name,
            'status'       => WimsStatus::ACTIVE,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_rack_rows')->insert($row);
        $id = (int) $this->db->insertID();
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_CREATE, 'rack_row', (string) $id, null, $row, $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
        return $id;
    }

    public function deactivateNode(string $table, int $id, TenantContext $ctx): void
    {
        $allowed = ['wims_zones', 'wims_aisles', 'wims_rack_rows', 'wims_racks'];
        if (!in_array($table, $allowed, true)) {
            throw new DomainException('INVALID_LEVEL');
        }

        $before = $this->db->table($table)->where('company_id', $ctx->companyId)->where('id', $id)->get()->getRowArray();
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $after = ['status' => WimsStatus::INACTIVE, 'updated_at' => gmdate('Y-m-d H:i:s')];
        $this->db->transBegin();
        $this->db->table($table)->where('company_id', $ctx->companyId)->where('id', $id)->update($after);
        $this->audit->record($ctx->companyId, $ctx->userId ?: null, WimsStatus::AUDIT_DEACTIVATE, $table, (string) $id, $before, array_merge($before, $after), $ctx->ipAddress, $ctx->requestId);
        $this->db->transCommit();
    }

    public function assertPutawayAllowed(int $companyId, int $positionId): void
    {
        $pos = $this->db->table('wims_positions p')
            ->select('p.id, p.position_status, p.occupancy_status, r.inspection_status, r.safety_status')
            ->join('wims_racks r', 'r.id = p.rack_id', 'inner')
            ->where('p.company_id', $companyId)
            ->where('p.id', $positionId)
            ->get()
            ->getRowArray();

        if (!$pos) {
            throw new DomainException('NOT_FOUND');
        }

        if (
            $pos['inspection_status'] === WimsStatus::INSPECTION_BLOCKED
            || strcasecmp((string) $pos['safety_status'], 'Blocked') === 0
            || strcasecmp((string) $pos['position_status'], 'Blocked') === 0
        ) {
            throw new DomainException('RACK_BLOCKED');
        }
    }

    public function getPositionDetail(int $companyId, string $codeOrId): ?array
    {
        $builder = $this->db->table('wims_positions p')
            ->select('p.*, w.warehouse_code, w.warehouse_name, z.zone_code, z.zone_name, a.aisle_code, rr.row_code, r.rack_code, r.inspection_status')
            ->join('wims_warehouses w', 'w.id = p.warehouse_id', 'left')
            ->join('wims_zones z', 'z.id = p.zone_id', 'left')
            ->join('wims_aisles a', 'a.id = p.aisle_id', 'left')
            ->join('wims_rack_rows rr', 'rr.id = p.rack_row_id', 'left')
            ->join('wims_racks r', 'r.id = p.rack_id', 'left')
            ->where('p.company_id', $companyId);

        if (ctype_digit($codeOrId)) {
            $builder->where('p.id', (int) $codeOrId);
        } else {
            $builder->where('p.location_code', strtoupper(trim($codeOrId)));
        }

        $pos = $builder->get()->getRowArray();
        if (!$pos) {
            return null;
        }

        $balances = [];
        $usedWeight = 0.0;
        if ($this->db->tableExists('wims_inventory_balances') && $this->db->tableExists('wims_products')) {
            $balances = $this->db->table('wims_inventory_balances b')
                ->select('b.*, pr.sku, pr.product_name, pr.weight_kg, pr.uom')
                ->join('wims_products pr', 'pr.id = b.product_id', 'left')
                ->where('b.position_id', (int) $pos['id'])
                ->where('b.qty_on_hand >', 0)
                ->get()
                ->getResultArray();
            foreach ($balances as $b) {
                $usedWeight += (float) $b['qty_on_hand'] * (float) ($b['weight_kg'] ?? 0);
            }
        }

        $pos['balances']        = $balances;
        $pos['used_weight_kg']  = round($usedWeight, 4);
        $pos['free_weight_kg']  = max(0.0, round((float) $pos['max_weight_kg'] - $usedWeight, 4));
        $pos['free_volume_cbm'] = (float) $pos['max_volume_cbm'];

        return $pos;
    }

    public function listRackTypes(int $companyId): array
    {
        return $this->db->table('wims_rack_types')
            ->groupStart()->where('company_id', 0)->orWhere('company_id', $companyId)->groupEnd()
            ->where('status', WimsStatus::ACTIVE)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }
}

