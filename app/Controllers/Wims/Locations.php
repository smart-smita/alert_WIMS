<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\LabelGeneratorService;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class Locations extends BaseController
{
    public function tree()
    {
        $_SESSION['active_tag'] = 'WimsHierarchy';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));
        $locSvc     = new LocationHierarchyService($db);

        return view('Wims/locations/tree', [
            'title'        => 'Location Hierarchy & Bulk Generator',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
            'tree'         => $whId > 0 ? $locSvc->getTree($ctx->companyId, $whId) : ['zones' => [], 'aisles' => [], 'rack_rows' => [], 'racks' => []],
            'rackTypes'    => $locSvc->listRackTypes($ctx->companyId),
        ]);
    }

    public function storeZone()
    {
        try {
            (new LocationHierarchyService(Database::connect()))->createZone($this->request->getPost(), TenantContext::current());
            return redirect()->back()->with('success', 'Zone created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function storeAisle()
    {
        try {
            (new LocationHierarchyService(Database::connect()))->createAisle($this->request->getPost(), TenantContext::current());
            return redirect()->back()->with('success', 'Aisle created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function storeRackRow()
    {
        try {
            (new LocationHierarchyService(Database::connect()))->createRackRow($this->request->getPost(), TenantContext::current());
            return redirect()->back()->with('success', 'Rack row created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function generateRack()
    {
        $ctx = TenantContext::current();
        try {
            $res = (new RackGeneratorService(Database::connect()))->generate($ctx->companyId, $this->request->getPost(), $ctx);
            return redirect()->to(base_url('wims/locations/rack/' . $res['rack_id']))->with('success', "Rack created with {$res['positions_created']} positions.");
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rackDetail(int $rackId)
    {
        $_SESSION['active_tag'] = 'WimsHierarchy';
        $ctx  = TenantContext::current();
        $db   = Database::connect();
        $rack = $db->table('wims_racks')->where('company_id', $ctx->companyId)->where('id', $rackId)->get()->getRowArray();
        if (!$rack) {
            return redirect()->to(base_url('wims/locations'))->with('error', 'Rack not found.');
        }

        $bays      = $db->table('wims_bays')->where('company_id', $ctx->companyId)->where('rack_id', $rackId)->orderBy('bay_no', 'ASC')->get()->getResultArray();
        $levels    = $db->table('wims_levels')->where('company_id', $ctx->companyId)->where('rack_id', $rackId)->orderBy('level_no', 'DESC')->get()->getResultArray();
        $positions = $db->table('wims_positions')->where('company_id', $ctx->companyId)->where('rack_id', $rackId)->orderBy('level_no', 'DESC')->orderBy('bay_no', 'ASC')->orderBy('position_no', 'ASC')->get()->getResultArray();

        return view('Wims/locations/rack_detail', [
            'title'     => 'Rack ' . $rack['rack_code'],
            'rack'      => $rack,
            'bays'      => $bays,
            'levels'    => $levels,
            'positions' => $positions,
        ]);
    }

    public function labels(int $rackId)
    {
        $ctx  = TenantContext::current();
        $db   = Database::connect();
        $rack = $db->table('wims_racks')->where('company_id', $ctx->companyId)->where('id', $rackId)->get()->getRowArray();
        if (!$rack) {
            return redirect()->to(base_url('wims/locations'))->with('error', 'Rack not found.');
        }

        $positions = $db->table('wims_positions')->where('company_id', $ctx->companyId)->where('rack_id', $rackId)->orderBy('location_code', 'ASC')->get()->getResultArray();
        $lblSvc    = new LabelGeneratorService();
        foreach ($positions as &$p) {
            $p['barcode_svg'] = $lblSvc->renderCode128Svg((string) ($p['barcode_value'] ?: $p['location_code']));
            $p['qr_svg']      = $lblSvc->renderQrSvg((string) ($p['qr_value'] ?: $p['location_code']));
        }
        unset($p);

        return view('Wims/locations/labels', [
            'title'     => 'Printable Labels - ' . $rack['rack_code'],
            'rack'      => $rack,
            'positions' => $positions,
        ]);
    }

    public function positionDetail(?string $codeOrId = null)
    {
        $_SESSION['active_tag'] = 'WimsHierarchy';
        $ctx   = TenantContext::current();
        $query = trim((string) ($codeOrId ?? $this->request->getGet('code') ?? ''));
        $pos   = $query !== '' ? (new LocationHierarchyService(Database::connect()))->getPositionDetail($ctx->companyId, $query) : null;

        return view('Wims/locations/position_detail', [
            'title'    => 'Position Detail & Scan',
            'query'    => $query,
            'position' => $pos,
        ]);
    }
}

