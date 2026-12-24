<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\LayoutEditorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\VisualSceneService;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class VisualWarehouse extends BaseController
{
    public function map2d()
    {
        $_SESSION['active_tag'] = 'WimsVisual2D';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        return view('Wims/visual/map_2d', array_merge([
            'title'        => '2D SVG Warehouse Map & Elevation',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
        ], $this->buildVisualViewData($db, (int) $ctx->companyId, $whId, $warehouses)));
    }

    public function view3d()
    {
        $_SESSION['active_tag'] = 'WimsVisual3D';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        return view('Wims/visual/view_3d', array_merge([
            'title'        => '3D Warehouse Scene (Three.js)',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
        ], $this->buildVisualViewData($db, (int) $ctx->companyId, $whId, $warehouses)));
    }

    private function buildVisualViewData(BaseConnection $db, int $cid, int $whId, array $warehouses): array
    {
        $totalWarehouses = count($warehouses);
        $totalZones = $db->tableExists('wims_zones')
            ? (int) $db->table('wims_zones')->where('company_id', $cid)->countAllResults()
            : 0;
        $totalRacks = (int) $db->table('wims_racks')
            ->where('company_id', $cid)
            ->countAllResults();
        $totalBays = $db->tableExists('wims_bays')
            ? (int) $db->table('wims_bays')->where('company_id', $cid)->countAllResults()
            : 0;

        $stockRow = $db->table('wims_inventory_balances')
            ->select('COALESCE(SUM(qty_on_hand), 0) AS total_qty')
            ->where('company_id', $cid)
            ->get()
            ->getRowArray();
        $totalStockItems = (float) ($stockRow['total_qty'] ?? 0);

        $safetyAlerts = (int) $db->table('wims_racks')
            ->where('company_id', $cid)
            ->whereIn('inspection_status', ['overdue', 'blocked', 'due_soon'])
            ->countAllResults();

        $maintAlerts = (int) $db->table('wims_racks')
            ->where('company_id', $cid)
            ->whereIn('inspection_status', ['overdue', 'blocked'])
            ->countAllResults();

        $posQuery = $db->table('wims_positions p')
            ->select("COUNT(p.id) AS total_pos,
                SUM(CASE WHEN COALESCE(b.qty_sum, 0) > 0 THEN 1 ELSE 0 END) AS occupied_pos,
                SUM(CASE WHEN LOWER(COALESCE(p.occupancy_status,'')) = 'reserved' THEN 1 ELSE 0 END) AS reserved_pos,
                SUM(CASE WHEN LOWER(COALESCE(p.position_status,'')) = 'blocked' THEN 1 ELSE 0 END) AS blocked_pos")
            ->join('(SELECT position_id, SUM(qty_on_hand) AS qty_sum FROM wims_inventory_balances WHERE company_id = ' . $cid . ' GROUP BY position_id) b', 'b.position_id = p.id', 'left')
            ->where('p.company_id', $cid)
            ->where('p.status', 'active');
        if ($whId > 0) {
            $posQuery->where('p.warehouse_id', $whId);
        }
        $posRow       = $posQuery->get()->getRowArray();
        $totalPos     = (int) ($posRow['total_pos'] ?? 0);
        $occupiedPos  = (int) ($posRow['occupied_pos'] ?? 0);
        $reservedPos  = (int) ($posRow['reserved_pos'] ?? 0);
        $blockedPos   = (int) ($posRow['blocked_pos'] ?? 0);
        $availablePos = max(0, $totalPos - $occupiedPos - $reservedPos - $blockedPos);
        $occPct       = $totalPos > 0 ? round(($occupiedPos / $totalPos) * 100, 1) : 0.0;

        $initialScene = null;
        $initialOverlay = null;
        if ($whId > 0) {
            try {
                $sceneSvc = new VisualSceneService($db);
                $initialScene = $sceneSvc->getScene($cid, $whId);
                $initialOverlay = $sceneSvc->getOverlay($cid, $whId, 'occupancy');
            } catch (\Throwable $e) {
                $initialScene = null;
                $initialOverlay = null;
            }
        }

        return [
            'kpis' => [
                'warehouses'    => $totalWarehouses,
                'zones'         => $totalZones,
                'racks'         => $totalRacks,
                'bays'          => $totalBays,
                'positions'     => $totalPos,
                'occupied_pos'  => $occupiedPos,
                'available_pos' => $availablePos,
                'reserved_pos'  => $reservedPos,
                'blocked_pos'   => $blockedPos,
                'stock_qty'     => $totalStockItems,
                'safety'        => $safetyAlerts,
                'maint_alerts'  => $maintAlerts,
                'occ_pct'       => $occPct,
            ],
            'initialScene'   => $initialScene,
            'initialOverlay' => $initialOverlay,
        ];
    }

    public function editor()
    {
        $_SESSION['active_tag'] = 'WimsLayoutEditor';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $versions = $whId > 0 ? (new LayoutEditorService($db))->listVersions($ctx->companyId, $whId) : [];
        $racks    = $whId > 0 ? $db->table('wims_racks')->where('company_id', $ctx->companyId)->where('warehouse_id', $whId)->get()->getResultArray() : [];

        return view('Wims/visual/editor', [
            'title'        => 'Versioned Layout Editor',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
            'versions'     => $versions,
            'racks'        => $racks,
        ]);
    }
}

