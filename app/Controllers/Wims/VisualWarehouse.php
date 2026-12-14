<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\LayoutEditorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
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

        return view('Wims/visual/map_2d', [
            'title'        => '2D SVG Warehouse Map & Elevation',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
        ]);
    }

    public function view3d()
    {
        $_SESSION['active_tag'] = 'WimsVisual3D';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        return view('Wims/visual/view_3d', [
            'title'        => '3D Warehouse Scene (Three.js)',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
        ]);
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

