<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;

final class DashboardKpiService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function getKpis(int $companyId, ?int $warehouseId = null): array
    {
        $today   = gmdate('Y-m-d');
        $nearExp = gmdate('Y-m-d', strtotime('+30 days'));

        $posBase = $this->db->table('wims_positions')->where('company_id', $companyId);
        if ($warehouseId) {
            $posBase->where('warehouse_id', $warehouseId);
        }
        $totalPositions = (int) $posBase->countAllResults();

        $usedBase = $this->db->table('wims_positions')->where('company_id', $companyId)->where('occupancy_status', 'occupied');
        if ($warehouseId) {
            $usedBase->where('warehouse_id', $warehouseId);
        }
        $usedPositions = (int) $usedBase->countAllResults();

        $occupancyPct = $totalPositions > 0 ? round(($usedPositions / $totalPositions) * 100, 2) : 0.0;

        $allocRow = $this->db->table('wims_space_allocations')
            ->selectSum('allocated_area_sq_m', 'allocated_area')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();

        $blockedRacks = (int) $this->db->table('wims_racks')
            ->where('company_id', $companyId)
            ->where('inspection_status', WimsStatus::INSPECTION_BLOCKED)
            ->countAllResults();

        $dueInspections = (int) $this->db->table('wims_racks')
            ->where('company_id', $companyId)
            ->where('next_inspection_date <=', $today)
            ->countAllResults();

        $openDamage = (int) $this->db->table('wims_damage_reports')
            ->where('company_id', $companyId)
            ->where('status', 'open')
            ->countAllResults();

        $nearExpiry = (int) $this->db->table('wims_product_batches')
            ->where('company_id', $companyId)
            ->where('expiry_date >=', $today)
            ->where('expiry_date <=', $nearExp)
            ->countAllResults();

        $expired = (int) $this->db->table('wims_product_batches')
            ->where('company_id', $companyId)
            ->where('expiry_date <', $today)
            ->countAllResults();

        $inboundToday = (int) $this->db->table('wims_goods_receipts')
            ->where('company_id', $companyId)
            ->like('created_at', $today, 'after')
            ->countAllResults();

        $outboundToday = (int) $this->db->table('wims_dispatch_orders')
            ->where('company_id', $companyId)
            ->like('created_at', $today, 'after')
            ->countAllResults();

        $lowStock = (int) $this->db->table('wims_inventory_balances')
            ->where('company_id', $companyId)
            ->where('qty_on_hand <=', 5)
            ->countAllResults();

        $pendingAdjustments = (int) $this->db->table('wims_adjustment_requests')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->countAllResults();

        $pendingCorrections = (int) $this->db->table('wims_attendance_corrections')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->countAllResults();

        return [
            'total_positions'      => $totalPositions,
            'used_positions'       => $usedPositions,
            'occupancy_percent'    => $occupancyPct,
            'available_positions'  => max(0, $totalPositions - $usedPositions),
            'client_allocated_sqm' => (float) ($allocRow['allocated_area'] ?? 0),
            'near_expiry_batches'  => $nearExpiry,
            'expired_batches'      => $expired,
            'blocked_racks'        => $blockedRacks,
            'racks_due_inspection' => $dueInspections,
            'open_damage_reports'  => $openDamage,
            'inbound_today'        => $inboundToday,
            'outbound_today'       => $outboundToday,
            'low_stock_items'      => $lowStock,
            'pending_approvals'    => $pendingAdjustments + $pendingCorrections,
        ];
    }
}
