<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\UnitConverter;
use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class VisualSceneService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function getScene(int $companyId, int $warehouseId, ?int $versionId = null): array
    {
        $wh = $this->db->table('wims_warehouses')
            ->where('company_id', $companyId)
            ->where('id', $warehouseId)
            ->get()->getRowArray();

        if (!$wh) {
            throw new DomainException('NOT_FOUND');
        }

        $dims = $this->getWarehouseDimensionsMetres($companyId, $warehouseId);

        if ($versionId !== null && $versionId > 0) {
            $version = $this->db->table('wims_layout_versions')
                ->where('company_id', $companyId)
                ->where('warehouse_id', $warehouseId)
                ->where('id', $versionId)
                ->get()->getRowArray();
        } else {
            $version = $this->db->table('wims_layout_versions')
                ->where('company_id', $companyId)
                ->where('warehouse_id', $warehouseId)
                ->where('status', 'published')
                ->orderBy('version_number', 'DESC')
                ->get()->getRowArray();
        }

        $objects = [];
        $racks   = [];
        if ($version) {
            $objects = $this->db->table('wims_map_objects')
                ->where('company_id', $companyId)
                ->where('layout_version_id', (int) $version['id'])
                ->where('visible', 1)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            $rackIds = [];
            foreach ($objects as $o) {
                if (($o['object_type'] ?? '') === 'rack' && !empty($o['ref_id'])) {
                    $rackIds[] = (int) $o['ref_id'];
                }
            }
            if ($rackIds !== []) {
                $rackRows = $this->db->table('wims_racks r')
                    ->select('r.*, rt.name AS rack_type_name')
                    ->join('wims_rack_types rt', 'rt.id = r.rack_type_id', 'left')
                    ->where('r.company_id', $companyId)
                    ->whereIn('r.id', $rackIds)
                    ->get()->getResultArray();

                $posRows = $this->db->table('wims_positions')
                    ->select('id, rack_id, bay_no, level_no, position_no, location_code, occupancy_status, position_status')
                    ->where('company_id', $companyId)
                    ->whereIn('rack_id', $rackIds)
                    ->get()->getResultArray();

                $balByPos = [];
                $posIds   = array_column($posRows, 'id');
                if ($posIds !== [] && $this->db->tableExists('wims_inventory_balances')) {
                    $bals = $this->db->table('wims_inventory_balances b')
                        ->select('b.position_id, SUM(b.qty_on_hand) AS qty_sum, MIN(p.sku) AS sample_sku')
                        ->join('wims_products p', 'p.id = b.product_id', 'left')
                        ->whereIn('b.position_id', $posIds)
                        ->where('b.qty_on_hand >', 0)
                        ->groupBy('b.position_id')
                        ->get()->getResultArray();
                    foreach ($bals as $b) {
                        $balByPos[(int) $b['position_id']] = $b;
                    }
                }

                $posByRack = [];
                foreach ($posRows as $p) {
                    $pid = (int) $p['id'];
                    $p['qty_sum']    = (float) ($balByPos[$pid]['qty_sum'] ?? 0);
                    $p['sample_sku'] = $balByPos[$pid]['sample_sku'] ?? null;
                    $posByRack[(int) $p['rack_id']][] = $p;
                }

                foreach ($rackRows as $rr) {
                    $rid = (int) $rr['id'];
                    $rr['positions'] = $posByRack[$rid] ?? [];
                    $racks[$rid]     = $rr;
                }
            }
        }

        return [
            'warehouse'  => $wh,
            'dimensions' => $dims,
            'version'    => $version,
            'objects'    => $objects,
            'racks'      => $racks,
        ];
    }

    public function getOverlay(int $companyId, int $warehouseId, string $layer): array
    {
        $validLayers = ['occupancy', 'capacity', 'client', 'expiry', 'rack_safety', 'damage', 'maintenance', 'movement'];
        if (!in_array($layer, $validLayers, true)) {
            throw new DomainException('INVALID_LAYER');
        }

        $racks = $this->db->table('wims_racks')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()->getResultArray();

        $overlay = [];
        foreach ($racks as $r) {
            $rackId = (int) $r['id'];
            $overlay[$rackId] = $this->computeRackLayerState($companyId, $r, $layer);
        }

        return [
            'layer' => $layer,
            'items' => $overlay,
        ];
    }

    public function getRackElevation(int $companyId, int $rackId): array
    {
        $rack = $this->db->table('wims_racks r')
            ->select('r.*, rt.name AS rack_type_name')
            ->join('wims_rack_types rt', 'rt.id = r.rack_type_id', 'left')
            ->where('r.company_id', $companyId)
            ->where('r.id', $rackId)
            ->get()->getRowArray();

        if (!$rack) {
            throw new DomainException('NOT_FOUND');
        }

        $positions = $this->db->table('wims_positions')
            ->where('company_id', $companyId)
            ->where('rack_id', $rackId)
            ->orderBy('level_no', 'DESC')
            ->orderBy('bay_no', 'ASC')
            ->orderBy('position_no', 'ASC')
            ->get()->getResultArray();

        $posIds = array_column($positions, 'id');
        $byPos  = [];
        if ($posIds !== [] && $this->db->tableExists('wims_inventory_balances')) {
            $balances = $this->db->table('wims_inventory_balances b')
                ->select('b.*, p.sku, p.product_name, p.uom, p.weight_kg, p.length_cm, p.width_cm, p.height_cm')
                ->join('wims_products p', 'p.id = b.product_id', 'left')
                ->whereIn('b.position_id', $posIds)
                ->where('b.qty_on_hand >', 0)
                ->get()->getResultArray();

            foreach ($balances as $b) {
                $byPos[(int) $b['position_id']][] = $b;
            }
        }

        foreach ($positions as &$pos) {
            $items          = $byPos[(int) $pos['id']] ?? [];
            $pos['items']   = $items;
            $pos['qty_sum'] = array_sum(array_map(static fn (array $i): float => (float) $i['qty_on_hand'], $items));
            $usedWt = 0.0;
            $usedVol = 0.0;
            foreach ($items as $it) {
                $q = (float) $it['qty_on_hand'];
                $usedWt += $q * (float) ($it['weight_kg'] ?? 0);
                $volUnit = ((float) ($it['length_cm'] ?? 0) * (float) ($it['width_cm'] ?? 0) * (float) ($it['height_cm'] ?? 0)) / 1000000.0;
                $usedVol += $q * $volUnit;
            }
            $maxWt  = (float) ($pos['max_weight_kg'] ?? 0);
            $maxVol = (float) ($pos['max_volume_cbm'] ?? 0);
            $pos['used_weight_kg']  = round($usedWt, 2);
            $pos['used_volume_cbm'] = round($usedVol, 4);
            $pos['occupancy_pct']   = $maxVol > 0 ? min(100, (int) round(($usedVol / $maxVol) * 100)) : ($pos['qty_sum'] > 0 ? 50 : 0);
        }
        unset($pos);

        return [
            'rack'      => $rack,
            'positions' => $positions,
        ];
    }

    public function searchLocate(int $companyId, string $q): array
    {
        $term = trim($q);
        if ($term === '') {
            return [];
        }

        return $this->db->table('wims_positions p')
            ->select('p.id AS position_id, p.location_code, p.rack_id, p.warehouse_id, r.rack_code')
            ->join('wims_racks r', 'r.id = p.rack_id', 'left')
            ->where('p.company_id', $companyId)
            ->groupStart()
            ->like('p.location_code', $term)
            ->orLike('r.rack_code', $term)
            ->groupEnd()
            ->limit(25)
            ->get()->getResultArray();
    }

    public function getWarehouseDimensionsMetres(int $companyId, int $warehouseId): array
    {
        $meas = $this->db->table('wims_warehouse_measurements')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()->getRowArray();

        if (!$meas) {
            return ['length_m' => 60.0, 'width_m' => 40.0, 'height_m' => 12.0];
        }

        $unit = (string) ($meas['length_unit'] ?: 'm');
        return [
            'length_m' => max(1.0, (float) UnitConverter::toBase((string) $meas['length_val'], $unit)),
            'width_m'  => max(1.0, (float) UnitConverter::toBase((string) $meas['width_val'], $unit)),
            'height_m' => max(1.0, (float) UnitConverter::toBase((string) $meas['height_val'], $unit)),
        ];
    }

    private function computeRackLayerState(int $companyId, array $rack, string $layer): array
    {
        $rackId = (int) $rack['id'];
        if (($rack['status'] ?? 'active') === WimsStatus::INACTIVE) {
            return ['color' => 'grey', 'status_text' => 'Inactive'];
        }

        // Expiry and Rack Safety are strictly separate layers
        if ($layer === 'rack_safety' || $layer === 'damage' || $layer === 'maintenance') {
            $insp = (string) ($rack['inspection_status'] ?? 'valid');
            if ($insp === WimsStatus::INSPECTION_BLOCKED || strcasecmp((string) ($rack['safety_status'] ?? ''), 'Blocked') === 0) {
                return ['color' => 'red', 'status_text' => 'Blocked'];
            }
            if ($insp === WimsStatus::INSPECTION_OVERDUE) {
                return ['color' => 'orange', 'status_text' => 'Repair / Overdue'];
            }
            if ($insp === WimsStatus::INSPECTION_DUE_SOON) {
                return ['color' => 'yellow', 'status_text' => 'Attention'];
            }
            return ['color' => 'green', 'status_text' => 'Normal'];
        }

        if ($layer === 'expiry') {
            if ($this->db->tableExists('wims_inventory_balances') && $this->db->tableExists('wims_positions')) {
                $soon = gmdate('Y-m-d', strtotime('+30 days'));
                $red  = gmdate('Y-m-d', strtotime('+7 days'));

                $expRows = $this->db->table('wims_inventory_balances b')
                    ->select('MIN(pb.expiry_date) AS min_exp')
                    ->join('wims_positions p', 'p.id = b.position_id', 'inner')
                    ->join('wims_product_batches pb', 'pb.id = b.batch_id', 'left')
                    ->where('p.company_id', $companyId)
                    ->where('p.rack_id', $rackId)
                    ->where('b.qty_on_hand >', 0)
                    ->where('pb.expiry_date IS NOT NULL', null, false)
                    ->get()->getRowArray();

                $minExp = $expRows['min_exp'] ?? null;
                if ($minExp !== null) {
                    if ($minExp < gmdate('Y-m-d')) {
                        return ['color' => 'red', 'status_text' => 'Expired'];
                    }
                    if ($minExp <= $red) {
                        return ['color' => 'orange', 'status_text' => 'Expiring <=7d'];
                    }
                    if ($minExp <= $soon) {
                        return ['color' => 'yellow', 'status_text' => 'Expiring <=30d'];
                    }
                }
            }
            return ['color' => 'green', 'status_text' => 'Normal'];
        }

        // Default occupancy / capacity / client / movement
        $posRows = $this->db->table('wims_positions')
            ->select('occupancy_status, position_status')
            ->where('company_id', $companyId)
            ->where('rack_id', $rackId)
            ->get()->getResultArray();

        $total = count($posRows);
        $occ   = 0;
        foreach ($posRows as $p) {
            if (($p['occupancy_status'] ?? '') === 'occupied' || ($p['position_status'] ?? '') === 'Occupied') {
                $occ++;
            }
        }
        $pct = $total > 0 ? (int) round(($occ / $total) * 100) : 0;

        if ($pct >= 90) {
            return ['color' => 'orange', 'status_text' => "Full ({$pct}%)"];
        }
        if ($pct > 0) {
            return ['color' => 'green', 'status_text' => "Occupied ({$pct}%)"];
        }
        return ['color' => 'green', 'status_text' => 'Empty (0%)'];
    }
}

