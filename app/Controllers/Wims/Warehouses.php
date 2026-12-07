<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\CapacityCalculator;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseCategoryService;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class Warehouses extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsWarehouses';
        $ctx = TenantContext::current();

        return view('Wims/warehouses/index', [
            'title'      => 'Warehouse Master',
            'warehouses' => (new WarehouseMasterService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function createForm()
    {
        $_SESSION['active_tag'] = 'WimsWarehouses';
        $ctx = TenantContext::current();

        return view('Wims/warehouses/form', [
            'title'      => 'Create Warehouse',
            'warehouse'  => null,
            'categories' => (new WarehouseCategoryService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function store()
    {
        try {
            $id = (new WarehouseMasterService(Database::connect()))->create($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouses/view/' . $id))->with('success', 'Warehouse created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function editForm(int $id)
    {
        $_SESSION['active_tag'] = 'WimsWarehouses';
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $wh  = (new WarehouseMasterService($db))->findForCompany($ctx->companyId, $id);
        if (!$wh) {
            return redirect()->to(base_url('wims/warehouses'))->with('error', 'Warehouse not found.');
        }

        return view('Wims/warehouses/form', [
            'title'      => 'Edit Warehouse',
            'warehouse'  => $wh,
            'categories' => (new WarehouseCategoryService($db))->listForCompany($ctx->companyId),
        ]);
    }

    public function update(int $id)
    {
        try {
            (new WarehouseMasterService(Database::connect()))->update($id, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouses/view/' . $id))->with('success', 'Warehouse updated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function view(int $id)
    {
        $_SESSION['active_tag'] = 'WimsWarehouses';
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $svc = new WarehouseMasterService($db);
        $wh  = $svc->findForCompany($ctx->companyId, $id);
        if (!$wh) {
            return redirect()->to(base_url('wims/warehouses'))->with('error', 'Warehouse not found.');
        }

        return view('Wims/warehouses/detail', [
            'title'        => $wh['warehouse_name'],
            'warehouse'    => $wh,
            'measurements' => $svc->getMeasurements($ctx->companyId, $id),
            'loadLimits'   => $svc->getLoadLimits($ctx->companyId, $id),
            'documents'    => $svc->getDocuments($ctx->companyId, $id),
            'capacity'     => (new CapacityCalculator($db))->calculate($ctx->companyId, $id),
        ]);
    }

    public function saveMeasurements(int $id)
    {
        try {
            (new WarehouseMasterService(Database::connect()))->saveMeasurements($id, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouses/view/' . $id))->with('success', 'Measurements saved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function saveLoadLimits(int $id)
    {
        try {
            (new WarehouseMasterService(Database::connect()))->saveLoadLimits($id, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouses/view/' . $id))->with('success', 'Approved load limits saved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function uploadDocument(int $id)
    {
        $file = $this->request->getFile('document');
        if (!$file) {
            return redirect()->back()->with('error', 'No file selected.');
        }
        try {
            (new WarehouseMasterService(Database::connect()))->uploadDocument($id, $file, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouses/view/' . $id))->with('success', 'Document uploaded.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function deactivate(int $id)
    {
        try {
            (new WarehouseMasterService(Database::connect()))->deleteOrDeactivate($id, TenantContext::current());
            return redirect()->to(base_url('wims/warehouses'))->with('success', 'Warehouse deactivated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

