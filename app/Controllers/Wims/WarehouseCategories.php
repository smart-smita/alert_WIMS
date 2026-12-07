<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseCategoryService;
use Config\Database;
use DomainException;

class WarehouseCategories extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsWarehouseCategories';
        $ctx = TenantContext::current();

        return view('Wims/warehouses/categories', [
            'title'      => 'Warehouse Categories',
            'categories' => (new WarehouseCategoryService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function store()
    {
        try {
            (new WarehouseCategoryService(Database::connect()))->create($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouse-categories'))->with('success', 'Category added.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function update(int $id)
    {
        try {
            (new WarehouseCategoryService(Database::connect()))->update($id, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/warehouse-categories'))->with('success', 'Category updated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

