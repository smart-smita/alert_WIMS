<?php

declare(strict_types=1);

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

final class CompatibilityService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function assertPutawayCompatible(int $companyId, int $productId, int $positionId): void
    {
        $rules = $this->db->table('wims_product_handling_rules')
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->get()
            ->getRowArray();

        if (!$rules) {
            return;
        }

        $pos = $this->db->table('wims_positions p')
            ->select('p.*, z.zone_type')
            ->join('wims_zones z', 'z.id = p.zone_id', 'left')
            ->where('p.company_id', $companyId)
            ->where('p.id', $positionId)
            ->get()
            ->getRowArray();

        if (!$pos) {
            throw new DomainException('NOT_FOUND');
        }

        // 1. Temperature compatibility
        if ((int) $rules['temp_sensitive'] === 1) {
            if ($pos['temp_min_c'] === null || $pos['temp_max_c'] === null) {
                throw new DomainException('TEMP_INCOMPATIBLE');
            }
            if ($rules['temp_min_c'] !== null && (float) $pos['temp_min_c'] < (float) $rules['temp_min_c']) {
                throw new DomainException('TEMP_INCOMPATIBLE');
            }
            if ($rules['temp_max_c'] !== null && (float) $pos['temp_max_c'] > (float) $rules['temp_max_c']) {
                throw new DomainException('TEMP_INCOMPATIBLE');
            }
        }

        // 2. Hazardous compatibility
        if ((int) $rules['is_hazardous'] === 1) {
            $zoneType = strtolower((string) ($pos['zone_type'] ?? ''));
            $allowed  = strtolower((string) ($pos['allowed_categories'] ?? ''));
            if ($zoneType !== 'hazardous' && !str_contains($allowed, 'hazardous')) {
                throw new DomainException('HAZARDOUS_INCOMPATIBLE');
            }
        }

        // 3. Fragile / do-not-stack compatibility
        if (((int) $rules['is_fragile'] === 1 || (int) $rules['do_not_stack'] === 1) && $this->db->tableExists('wims_inventory_balances')) {
            $otherItems = $this->db->table('wims_inventory_balances')
                ->where('position_id', $positionId)
                ->where('product_id !=', $productId)
                ->where('qty_on_hand >', 0)
                ->countAllResults();

            if ($otherItems > 0) {
                throw new DomainException('FRAGILE_COMPATIBILITY_ERROR');
            }
        }
    }
}

