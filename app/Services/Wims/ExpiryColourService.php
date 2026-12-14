<?php

declare(strict_types=1);

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;

final class ExpiryColourService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Resolves thresholds in priority order:
     * product -> category -> client -> warehouse -> company default (30/15/7).
     */
    public function resolveThresholds(
        int $companyId,
        ?int $productId = null,
        ?int $categoryId = null,
        ?int $clientId = null,
        ?int $warehouseId = null
    ): array {
        $scopes = [
            ['product', $productId],
            ['category', $categoryId],
            ['client', $clientId],
            ['warehouse', $warehouseId],
            ['company', 0],
        ];

        foreach ($scopes as [$type, $id]) {
            if ($id === null && $type !== 'company') {
                continue;
            }
            $row = $this->db->table('wims_expiry_thresholds')
                ->where('company_id', $companyId)
                ->where('scope_type', $type)
                ->where('scope_id', (int) $id)
                ->get()
                ->getRowArray();

            if ($row) {
                return [
                    'yellow_days' => (int) $row['yellow_days'],
                    'orange_days' => (int) $row['orange_days'],
                    'red_days'    => (int) $row['red_days'],
                    'source'      => $type,
                ];
            }
        }

        return [
            'yellow_days' => 30,
            'orange_days' => 15,
            'red_days'    => 7,
            'source'      => 'default',
        ];
    }

    /**
     * Computes expiry colour, days remaining, and status word at read time.
     * Never stores colour as data.
     */
    public function evaluate(?string $expiryDate, array $thresholds, ?string $todayUtc = null): array
    {
        if ($expiryDate === null || $expiryDate === '') {
            return [
                'colour'         => 'green',
                'days_remaining' => null,
                'status_text'    => 'No Expiry',
                'is_expired'     => false,
            ];
        }

        $todayTs  = strtotime(($todayUtc ?? gmdate('Y-m-d')) . ' 00:00:00');
        $expiryTs = strtotime($expiryDate . ' 00:00:00');
        $days     = (int) floor(($expiryTs - $todayTs) / 86400);

        if ($days < 0) {
            return [
                'colour'         => 'red',
                'days_remaining' => $days,
                'status_text'    => 'Expired',
                'is_expired'     => true,
            ];
        }
        if ($days <= (int) $thresholds['red_days']) {
            return [
                'colour'         => 'red',
                'days_remaining' => $days,
                'status_text'    => 'Critical',
                'is_expired'     => false,
            ];
        }
        if ($days <= (int) $thresholds['orange_days']) {
            return [
                'colour'         => 'orange',
                'days_remaining' => $days,
                'status_text'    => 'Urgent',
                'is_expired'     => false,
            ];
        }
        if ($days <= (int) $thresholds['yellow_days']) {
            return [
                'colour'         => 'yellow',
                'days_remaining' => $days,
                'status_text'    => 'Warning',
                'is_expired'     => false,
            ];
        }

        return [
            'colour'         => 'green',
            'days_remaining' => $days,
            'status_text'    => 'Normal',
            'is_expired'     => false,
        ];
    }
}

