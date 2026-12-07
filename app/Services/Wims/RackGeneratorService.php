<?php

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

class RackGeneratorService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Creates a rack and bulk-generates its bay x level x position matrix.
     */
    public function createRackWithPositions(array $input): int
    {
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $zoneId      = (int) ($input['zone_id'] ?? 0);
        $aisleCode   = strtoupper(trim((string) ($input['aisle_code'] ?? 'A01')));
        $rackRow     = strtoupper(trim((string) ($input['rack_row'] ?? 'RR01')));
        $rackCode    = strtoupper(trim((string) ($input['rack_code'] ?? '')));
        $rackName    = trim((string) ($input['rack_name'] ?? $rackCode));
        $rackType    = trim((string) ($input['rack_type'] ?? 'Selective'));
        $bays        = max(1, min(30, (int) ($input['bays_count'] ?? 4)));
        $levels      = max(1, min(15, (int) ($input['levels_count'] ?? 3)));
        $positions   = max(1, min(10, (int) ($input['positions_per_bay'] ?? 2)));
        $maxLoadKg   = (float) ($input['max_load_kg'] ?? 5000);
        $posX        = (int) ($input['pos_x'] ?? 40);
        $posY        = (int) ($input['pos_y'] ?? 40);
        $widthPx     = max(80, (int) ($input['width_px'] ?? ($bays * 55)));
        $heightPx    = max(44, (int) ($input['height_px'] ?? 60));
        $orientation = strtoupper((string) ($input['orientation'] ?? 'H')) === 'V' ? 'V' : 'H';

        if ($warehouseId <= 0 || $zoneId <= 0 || $rackCode === '') {
            throw new DomainException('Warehouse, Zone, and Rack Code are required.');
        }

        $warehouse = $this->db->table('wims_warehouses')->where('id', $warehouseId)->get()->getRowArray();
        $zone      = $this->db->table('wims_zones')->where('id', $zoneId)->where('warehouse_id', $warehouseId)->get()->getRowArray();

        if (!$warehouse || !$zone) {
            throw new DomainException('Invalid warehouse or zone selected.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $this->db->table('wims_racks')->insert([
            'warehouse_id'      => $warehouseId,
            'zone_id'           => $zoneId,
            'aisle_code'        => $aisleCode,
            'rack_row'          => $rackRow,
            'rack_code'         => $rackCode,
            'rack_name'         => $rackName,
            'rack_type'         => $rackType,
            'bays_count'        => $bays,
            'levels_count'      => $levels,
            'positions_per_bay' => $positions,
            'max_load_kg'       => $maxLoadKg,
            'pos_x'             => $posX,
            'pos_y'             => $posY,
            'width_px'          => $widthPx,
            'height_px'         => $heightPx,
            'orientation'       => $orientation,
            'safety_status'     => 'Safe',
            'status'            => 1,
            'created_at'        => $now,
        ]);
        $rackId = (int) $this->db->insertID();

        $rows = [];
        for ($b = 1; $b <= $bays; $b++) {
            for ($l = 1; $l <= $levels; $l++) {
                for ($p = 1; $p <= $positions; $p++) {
                    $code = sprintf(
                        '%s-%s-%s-%s-%s-B%02d-L%02d-P%02d',
                        $warehouse['warehouse_code'],
                        $zone['zone_code'],
                        $aisleCode,
                        $rackRow,
                        $rackCode,
                        $b,
                        $l,
                        $p
                    );
                    $rows[] = [
                        'warehouse_id'    => $warehouseId,
                        'zone_id'         => $zoneId,
                        'rack_id'         => $rackId,
                        'bay_no'          => $b,
                        'level_no'        => $l,
                        'position_no'     => $p,
                        'location_code'   => $code,
                        'qr_token'        => substr(hash('sha256', $code . '|' . $rackId), 0, 16),
                        'max_weight_kg'   => round($maxLoadKg / max(1, $bays * $levels * $positions), 2),
                        'max_qty'         => 100.00,
                        'position_status' => 'Empty',
                        'created_at'      => $now,
                    ];
                }
            }
        }

        if (!empty($rows)) {
            $this->db->table('wims_positions')->insertBatch($rows);
        }

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            throw new DomainException('Failed to create rack and positions (duplicate location code or DB error).');
        }

        return $rackId;
    }
}

