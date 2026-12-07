<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use Throwable;

final class RackGeneratorService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    /**
     * Atomically creates a rack and generates every bay, level, and position.
     */
    public function generate(int $companyId, array $input, ?TenantContext $ctx = null): array
    {
        $warehouseId = (int) ($input['warehouse_id'] ?? 0);
        $zoneId      = (int) ($input['zone_id'] ?? 0);
        $aisleId     = !empty($input['aisle_id']) ? (int) $input['aisle_id'] : null;
        $rackRowId   = !empty($input['rack_row_id']) ? (int) $input['rack_row_id'] : null;
        $aisleCode   = strtoupper(trim((string) ($input['aisle_code'] ?? 'A01')));
        $rackRowCode = strtoupper(trim((string) ($input['rack_row'] ?? 'RR01')));
        $rackCode    = strtoupper(trim((string) ($input['rack_code'] ?? '')));
        $rackName    = trim((string) ($input['rack_name'] ?? $rackCode));
        $rackType    = trim((string) ($input['rack_type'] ?? 'selective'));
        $bays        = max(1, min(50, (int) ($input['bays_count'] ?? 4)));
        $levels      = max(1, min(30, (int) ($input['levels_count'] ?? 3)));
        $positions   = max(1, min(30, (int) ($input['positions_per_bay'] ?? 2)));
        $maxLoadKg   = (float) ($input['max_load_kg'] ?? 5000);
        $posMaxWt    = (float) ($input['pos_max_weight_kg'] ?? round($maxLoadKg / max(1, $bays * $levels * $positions), 4));
        $posMaxVol   = (float) ($input['pos_max_volume_cbm'] ?? 1.8);

        if ($warehouseId <= 0 || $zoneId <= 0 || $rackCode === '') {
            throw new DomainException('VALIDATION_FAILED');
        }

        $warehouse = $this->db->table('wims_warehouses')
            ->where('company_id', $companyId)
            ->where('id', $warehouseId)
            ->get()->getRowArray();

        $zone = $this->db->table('wims_zones')
            ->where('company_id', $companyId)
            ->where('id', $zoneId)
            ->where('warehouse_id', $warehouseId)
            ->get()->getRowArray();

        if (!$warehouse || !$zone) {
            throw new DomainException('NOT_FOUND');
        }

        if ($aisleId !== null) {
            $aisle = $this->db->table('wims_aisles')->where('company_id', $companyId)->where('id', $aisleId)->get()->getRowArray();
            if ($aisle) {
                $aisleCode = $aisle['aisle_code'];
            }
        }
        if ($rackRowId !== null) {
            $rr = $this->db->table('wims_rack_rows')->where('company_id', $companyId)->where('id', $rackRowId)->get()->getRowArray();
            if ($rr) {
                $rackRowCode = $rr['row_code'];
            }
        }

        // Pre-build location codes and reject any duplicate before inserting
        $candidateCodes = [];
        for ($b = 1; $b <= $bays; $b++) {
            for ($l = 1; $l <= $levels; $l++) {
                for ($p = 1; $p <= $positions; $p++) {
                    $candidateCodes[] = sprintf(
                        '%s-%s-%s-%s-%s-B%02d-L%02d-P%02d',
                        $warehouse['warehouse_code'],
                        $zone['zone_code'],
                        $aisleCode,
                        $rackRowCode,
                        $rackCode,
                        $b,
                        $l,
                        $p
                    );
                }
            }
        }

        $existingCount = $this->db->table('wims_positions')
            ->where('company_id', $companyId)
            ->whereIn('location_code', array_slice($candidateCodes, 0, 50))
            ->countAllResults();

        if ($existingCount > 0) {
            throw new DomainException('DUPLICATE_LOCATION_CODE');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $rackRowData = [
                'company_id'        => $companyId,
                'warehouse_id'      => $warehouseId,
                'zone_id'           => $zoneId,
                'aisle_id'          => $aisleId,
                'rack_row_id'       => $rackRowId,
                'aisle_code'        => $aisleCode,
                'rack_row'          => $rackRowCode,
                'rack_code'         => $rackCode,
                'rack_name'         => $rackName,
                'rack_type'         => $rackType,
                'bays_count'        => $bays,
                'levels_count'      => $levels,
                'positions_per_bay' => $positions,
                'max_load_kg'       => $maxLoadKg,
                'pos_x'             => (int) ($input['pos_x'] ?? 40),
                'pos_y'             => (int) ($input['pos_y'] ?? 40),
                'width_px'          => max(80, (int) ($input['width_px'] ?? ($bays * 55))),
                'height_px'         => max(44, (int) ($input['height_px'] ?? 60)),
                'orientation'       => strtoupper((string) ($input['orientation'] ?? 'H')) === 'V' ? 'V' : 'H',
                'inspection_status' => WimsStatus::INSPECTION_VALID,
                'safety_status'     => 'Safe',
                'status'            => WimsStatus::ACTIVE,
                'created_at'        => $now,
                'updated_at'        => $now,
            ];

            $this->db->table('wims_racks')->insert($rackRowData);
            $rackId = (int) $this->db->insertID();

            $posBatch = [];
            $totalPos = 0;

            for ($b = 1; $b <= $bays; $b++) {
                $this->db->table('wims_bays')->insert([
                    'company_id'    => $companyId,
                    'warehouse_id'  => $warehouseId,
                    'rack_id'       => $rackId,
                    'bay_no'        => $b,
                    'bay_code'      => sprintf('B%02d', $b),
                    'max_weight_kg' => round($maxLoadKg / $bays, 4),
                    'status'        => WimsStatus::ACTIVE,
                    'created_at'    => $now,
                ]);
                $bayId = (int) $this->db->insertID();

                for ($l = 1; $l <= $levels; $l++) {
                    $this->db->table('wims_levels')->insert([
                        'company_id'    => $companyId,
                        'warehouse_id'  => $warehouseId,
                        'rack_id'       => $rackId,
                        'bay_id'        => $bayId,
                        'level_no'      => $l,
                        'level_code'    => sprintf('L%02d', $l),
                        'max_weight_kg' => round($maxLoadKg / ($bays * $levels), 4),
                        'status'        => WimsStatus::ACTIVE,
                        'created_at'    => $now,
                    ]);
                    $levelId = (int) $this->db->insertID();

                    for ($p = 1; $p <= $positions; $p++) {
                        $code = sprintf(
                            '%s-%s-%s-%s-%s-B%02d-L%02d-P%02d',
                            $warehouse['warehouse_code'],
                            $zone['zone_code'],
                            $aisleCode,
                            $rackRowCode,
                            $rackCode,
                            $b,
                            $l,
                            $p
                        );
                        $posBatch[] = [
                            'company_id'       => $companyId,
                            'warehouse_id'     => $warehouseId,
                            'zone_id'          => $zoneId,
                            'aisle_id'         => $aisleId,
                            'rack_row_id'      => $rackRowId,
                            'rack_id'          => $rackId,
                            'bay_id'           => $bayId,
                            'level_id'         => $levelId,
                            'bay_no'           => $b,
                            'level_no'         => $l,
                            'position_no'      => $p,
                            'location_code'    => $code,
                            'length_cm'        => (float) ($input['length_cm'] ?? 120),
                            'width_cm'         => (float) ($input['width_cm'] ?? 100),
                            'height_cm'        => (float) ($input['height_cm'] ?? 150),
                            'max_weight_kg'    => $posMaxWt,
                            'max_volume_cbm'   => $posMaxVol,
                            'max_qty'          => 100.00,
                            'storage_type'     => (string) ($input['storage_type'] ?? 'pallet'),
                            'occupancy_status' => 'empty',
                            'position_status'  => 'Empty',
                            'barcode_value'    => $code,
                            'qr_value'         => 'WIMS:POS:' . $code,
                            'qr_token'         => substr(hash('sha256', $code . '|' . $rackId), 0, 16),
                            'status'           => WimsStatus::ACTIVE,
                            'created_at'       => $now,
                        ];
                        $totalPos++;

                        if (count($posBatch) >= 250) {
                            $this->db->table('wims_positions')->insertBatch($posBatch);
                            $posBatch = [];
                        }
                    }
                }
            }

            if ($posBatch !== []) {
                $this->db->table('wims_positions')->insertBatch($posBatch);
            }

            if ($ctx !== null) {
                $this->audit->record(
                    $companyId,
                    $ctx->userId ?: null,
                    WimsStatus::AUDIT_CREATE,
                    'rack_structure',
                    (string) $rackId,
                    null,
                    ['rack_code' => $rackCode, 'bays' => $bays, 'levels' => $levels, 'positions_generated' => $totalPos],
                    $ctx->ipAddress,
                    $ctx->requestId
                );
            }

            $this->db->transCommit();
            return ['rack_id' => $rackId, 'positions_created' => $totalPos];
        } catch (Throwable $e) {
            $this->db->transRollback();
            if (stripos($e->getMessage(), 'UNIQUE') !== false || stripos($e->getMessage(), 'Duplicate') !== false) {
                throw new DomainException('DUPLICATE_LOCATION_CODE');
            }
            throw $e;
        }
    }

    /**
     * Legacy wrapper used by WimsSchemaService demo seeder.
     */
    public function createRackWithPositions(array $input): int
    {
        $wh = $this->db->table('wims_warehouses')->where('id', (int) ($input['warehouse_id'] ?? 0))->get()->getRowArray();
        $companyId = (int) ($wh['company_id'] ?? 1);
        $res = $this->generate($companyId, $input, null);
        return $res['rack_id'];
    }
}
