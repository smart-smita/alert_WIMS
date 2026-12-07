<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\UnitConverter;
use CodeIgniter\Database\BaseConnection;

final class CapacityCalculator
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function calculate(int $companyId, int $warehouseId): array
    {
        $meas = $this->db->table('wims_warehouse_measurements')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()
            ->getRowArray();

        $limits = $this->db->table('wims_warehouse_load_limits')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->get()
            ->getRowArray();

        $floorAreaM2  = 0.0;
        $usableAreaM2 = 0.0;
        $volumeM3     = 0.0;

        if ($meas) {
            $lenUnit  = (string) ($meas['length_unit'] ?: 'm');
            $areaUnit = (string) ($meas['area_unit'] ?: 'sq m');
            $volUnit  = (string) ($meas['volume_unit'] ?: 'cu m');

            $lengthM = (float) UnitConverter::toBase((string) $meas['length_val'], $lenUnit);
            $widthM  = (float) UnitConverter::toBase((string) $meas['width_val'], $lenUnit);
            $heightM = (float) UnitConverter::toBase((string) $meas['height_val'], $lenUnit);

            $floorAreaM2 = (float) $meas['total_floor_area'] > 0
                ? (float) UnitConverter::toBase((string) $meas['total_floor_area'], $areaUnit)
                : round($lengthM * $widthM, 4);

            $usableAreaM2 = (float) $meas['usable_storage_area'] > 0
                ? (float) UnitConverter::toBase((string) $meas['usable_storage_area'], $areaUnit)
                : $floorAreaM2;

            $volumeM3 = (float) $meas['storage_volume'] > 0
                ? (float) UnitConverter::toBase((string) $meas['storage_volume'], $volUnit)
                : round($usableAreaM2 * $heightM, 4);
        }

        $nonStorageAreaM2 = max(0.0, round($floorAreaM2 - $usableAreaM2, 4));

        $rackCapacity   = 0;
        $occupied       = 0;
        $weightCapacity = 0.0;
        $maxRackLoad    = 0.0;
        $maxPosWeight   = 0.0;

        if ($this->db->tableExists('wims_positions')) {
            $posRows = $this->db->table('wims_positions')
                ->where('warehouse_id', $warehouseId)
                ->get()
                ->getResultArray();
            $rackCapacity = count($posRows);
            foreach ($posRows as $p) {
                if (($p['position_status'] ?? '') === 'Occupied') {
                    $occupied++;
                }
                $pw = (float) ($p['max_weight_kg'] ?? 0);
                if ($pw > $maxPosWeight) {
                    $maxPosWeight = $pw;
                }
            }
        }

        if ($this->db->tableExists('wims_racks')) {
            $racks = $this->db->table('wims_racks')
                ->where('warehouse_id', $warehouseId)
                ->get()
                ->getResultArray();
            foreach ($racks as $r) {
                $rl = (float) ($r['max_load_kg'] ?? 0);
                $weightCapacity += $rl;
                if ($rl > $maxRackLoad) {
                    $maxRackLoad = $rl;
                }
            }
        }

        $available = max(0, $rackCapacity - $occupied);
        $warnings  = [];

        if ($limits) {
            if ($limits['rack_limit_kg'] !== null && $maxRackLoad > (float) $limits['rack_limit_kg']) {
                $warnings[] = [
                    'code'    => 'RACK_LIMIT_EXCEEDED',
                    'message' => sprintf('Configured rack load (%.2f kg) exceeds approved rack limit (%.2f kg).', $maxRackLoad, (float) $limits['rack_limit_kg']),
                ];
            }
            if ($limits['position_limit_kg'] !== null && $maxPosWeight > (float) $limits['position_limit_kg']) {
                $warnings[] = [
                    'code'    => 'POSITION_LIMIT_EXCEEDED',
                    'message' => sprintf('Configured position load (%.2f kg) exceeds approved position limit (%.2f kg).', $maxPosWeight, (float) $limits['position_limit_kg']),
                ];
            }
            if ($limits['floor_limit_kg_sqm'] !== null && $floorAreaM2 > 0) {
                $maxTotalFloorKg = $floorAreaM2 * (float) $limits['floor_limit_kg_sqm'];
                if ($weightCapacity > $maxTotalFloorKg) {
                    $warnings[] = [
                        'code'    => 'FLOOR_LIMIT_EXCEEDED',
                        'message' => sprintf('Total configured rack weight (%.2f kg) exceeds approved floor limit (%.2f kg).', $weightCapacity, $maxTotalFloorKg),
                    ];
                }
            }
        }

        return [
            'floor_area_sqm'          => round($floorAreaM2, 4),
            'usable_storage_area_sqm' => round($usableAreaM2, 4),
            'non_storage_area_sqm'    => $nonStorageAreaM2,
            'storage_volume_cum'      => round($volumeM3, 4),
            'rack_capacity_positions' => $rackCapacity,
            'weight_capacity_kg'      => round($weightCapacity, 4),
            'occupied_positions'      => $occupied,
            'available_positions'     => $available,
            'warnings'                => $warnings,
        ];
    }
}

