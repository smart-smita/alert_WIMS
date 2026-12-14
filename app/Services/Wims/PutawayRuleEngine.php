<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class PutawayRuleEngine
{
    private BaseConnection $db;
    private LocationHierarchyService $locationSvc;
    private AllocationService $allocSvc;
    private CompatibilityService $compatSvc;

    public function __construct(BaseConnection $db)
    {
        $this->db          = $db;
        $this->locationSvc = new LocationHierarchyService($db);
        $this->allocSvc    = new AllocationService($db);
        $this->compatSvc   = new CompatibilityService($db);
    }

    /**
     * Evaluates in strict order and stops at the first failure:
     * 1. Position active & rack not blocked
     * 2. Client allocation
     * 3. Product compatibility & temperature
     * 4. Capacity under lock
     * 5. Batch rule
     */
    public function validatePosition(
        int $companyId,
        int $warehouseId,
        int $clientId,
        int $productId,
        int $batchId,
        float $qty,
        int $positionId
    ): void {
        // 1. Position active & rack not blocked
        $pos = $this->db->table('wims_positions')
            ->where('company_id', $companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('id', $positionId)
            ->get()->getRowArray();

        if (!$pos || ($pos['status'] ?? 'active') !== WimsStatus::ACTIVE) {
            throw new DomainException('POSITION_INACTIVE');
        }
        $this->locationSvc->assertPutawayAllowed($companyId, $positionId);

        // 2. Client allocation
        if ($clientId > 0) {
            $this->allocSvc->assertCanUseSpace($companyId, $clientId, $warehouseId, $positionId);
        }

        // 3. Product compatibility & temperature
        $this->compatSvc->assertPutawayCompatible($companyId, $productId, $positionId);

        // 4. Capacity check (weight, volume, pallets/qty)
        $prod = $this->db->table('wims_products')->where('id', $productId)->get()->getRowArray();
        if (!$prod) {
            throw new DomainException('PRODUCT_NOT_FOUND');
        }
        $unitWt  = (float) ($prod['weight_kg'] ?? 0);
        $unitVol = ((float) ($prod['length_cm'] ?? 0) * (float) ($prod['width_cm'] ?? 0) * (float) ($prod['height_cm'] ?? 0)) / 1000000.0;

        $balRows = $this->db->table('wims_inventory_balances b')
            ->select('b.qty_on_hand, p.weight_kg, p.length_cm, p.width_cm, p.height_cm')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->where('b.company_id', $companyId)
            ->where('b.position_id', $positionId)
            ->where('b.qty_on_hand >', 0)
            ->get()->getResultArray();

        $usedWt = 0.0;
        $usedVol = 0.0;
        $usedQty = 0.0;
        foreach ($balRows as $r) {
            $q        = (float) $r['qty_on_hand'];
            $usedQty += $q;
            $usedWt  += $q * (float) ($r['weight_kg'] ?? 0);
            $usedVol += $q * (((float) ($r['length_cm'] ?? 0) * (float) ($r['width_cm'] ?? 0) * (float) ($r['height_cm'] ?? 0)) / 1000000.0);
        }

        if ((float) ($pos['max_weight_kg'] ?? 0) > 0 && ($usedWt + $qty * $unitWt) > (float) $pos['max_weight_kg']) {
            throw new DomainException('CAPACITY_EXCEEDED_WEIGHT');
        }
        if ((float) ($pos['max_volume_cbm'] ?? 0) > 0 && ($usedVol + $qty * $unitVol) > (float) $pos['max_volume_cbm']) {
            throw new DomainException('CAPACITY_EXCEEDED_VOLUME');
        }
        if ((float) ($pos['max_qty'] ?? 0) > 0 && ($usedQty + $qty) > (float) $pos['max_qty']) {
            throw new DomainException('CAPACITY_EXCEEDED_PALLETS');
        }

        // 5. Batch rule
        $rules = $this->db->table('wims_product_handling_rules')
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->get()->getRowArray();

        if ($rules) {
            if ((int) $rules['is_batch_controlled'] === 1 && $batchId <= 0) {
                throw new DomainException('BATCH_REQUIRED');
            }
            if ((int) $rules['min_shelf_life_days'] > 0 && $batchId > 0) {
                $batch = $this->db->table('wims_product_batches')->where('id', $batchId)->get()->getRowArray();
                if ($batch && !empty($batch['expiry_date'])) {
                    $days = (int) floor((strtotime($batch['expiry_date'] . ' 00:00:00') - strtotime(gmdate('Y-m-d') . ' 00:00:00')) / 86400);
                    if ($days < (int) $rules['min_shelf_life_days']) {
                        throw new DomainException('MIN_SHELF_LIFE_NOT_MET');
                    }
                }
            }
        }
    }

    /**
     * Ranks valid positions by preferred zone/planned slots, lowest level for heavy goods, and nearest dock.
     */
    public function recommendPositions(
        int $companyId,
        int $warehouseId,
        int $clientId,
        int $productId,
        int $batchId,
        float $qty,
        ?string $preferredZoneType = null
    ): array {
        $prod    = $this->db->table('wims_products')->where('id', $productId)->get()->getRowArray();
        $isHeavy = ((float) ($prod['weight_kg'] ?? 0)) >= 20.0;

        $plannedIds = [];
        if ($this->db->tableExists('wims_planned_slots')) {
            $slots = $this->db->table('wims_planned_slots')
                ->where('company_id', $companyId)
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->orderBy('priority', 'ASC')
                ->get()->getResultArray();
            $plannedIds = array_column($slots, 'position_id');
        }

        $candidates = $this->db->table('wims_positions p')
            ->select('p.*, z.zone_type')
            ->join('wims_zones z', 'z.id = p.zone_id', 'left')
            ->where('p.company_id', $companyId)
            ->where('p.warehouse_id', $warehouseId)
            ->where('p.status', WimsStatus::ACTIVE)
            ->get()->getResultArray();

        $valid = [];
        foreach ($candidates as $c) {
            if ($preferredZoneType !== null && stripos((string) ($c['zone_type'] ?? ''), $preferredZoneType) === false) {
                continue;
            }
            try {
                $this->validatePosition($companyId, $warehouseId, $clientId, $productId, $batchId, $qty, (int) $c['id']);
                $score = 0;
                if (in_array($c['id'], $plannedIds, true)) {
                    $score -= 1000;
                }
                if ($isHeavy) {
                    $score += ((int) $c['level_no']) * 50; // Lowest level preferred
                }
                $score += ((int) $c['bay_no']) * 10 + (int) $c['position_no']; // Nearest dock
                $c['_score'] = $score;
                $valid[]     = $c;
            } catch (DomainException $e) {
                continue;
            }
        }

        usort($valid, static fn (array $a, array $b): int => $a['_score'] <=> $b['_score']);
        return $valid;
    }
}

