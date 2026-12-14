<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\TenantContext;
use Config\Database;
use DomainException;

class ProductCatalogue extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsProducts';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/catalogue/products', [
            'title'      => 'Products & Handling Rules',
            'products'   => (new ProductExpiryService($db))->listProducts($ctx->companyId),
            'categories' => $db->table('wims_product_categories')->where('company_id', $ctx->companyId)->get()->getResultArray(),
        ]);
    }

    public function store()
    {
        try {
            (new ProductExpiryService(Database::connect()))->createProduct(
                $this->request->getPost(),
                TenantContext::current(),
                $this->request->getFile('image')
            );
            return redirect()->to(base_url('wims/catalogue'))->with('success', 'Product created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function saveRules(int $productId)
    {
        try {
            (new ProductExpiryService(Database::connect()))->saveHandlingRules($productId, $this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/catalogue'))->with('success', 'Handling rules saved.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function expiryDashboard()
    {
        $_SESSION['active_tag'] = 'WimsExpiry';
        $ctx = TenantContext::current();
        $svc = new ProductExpiryService(Database::connect());

        return view('Wims/catalogue/expiry_dashboard', [
            'title'    => 'Expiry Dashboard & Thresholds',
            'batches'  => $svc->getExpiryDashboard($ctx->companyId),
            'products' => $svc->listProducts($ctx->companyId),
        ]);
    }

    public function storeBatch()
    {
        try {
            (new ProductExpiryService(Database::connect()))->createBatch($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/expiry'))->with('success', 'Batch created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function saveThreshold()
    {
        try {
            (new ProductExpiryService(Database::connect()))->saveThreshold($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/expiry'))->with('success', 'Expiry threshold updated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function fragile()
    {
        $_SESSION['active_tag'] = 'WimsFragile';
        $ctx = TenantContext::current();
        $all = (new ProductExpiryService(Database::connect()))->listProducts($ctx->companyId);
        $fragile = array_values(array_filter($all, static fn (array $p): bool => !empty($p['is_fragile']) || !empty($p['is_hazardous'])));

        return view('Wims/catalogue/fragile', [
            'title'    => 'Fragile & Hazardous Inventory',
            'products' => $fragile,
        ]);
    }

    public function recallTrace(?int $batchId = null)
    {
        $_SESSION['active_tag'] = 'WimsRecall';
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $svc = new ProductExpiryService($db);

        $id    = (int) ($batchId ?? $this->request->getGet('batch_id') ?? 0);
        $trace = null;
        if ($id > 0) {
            try {
                $trace = $svc->recallTrace($ctx->companyId, $id);
            } catch (DomainException $e) {
                session()->setFlashdata('error', $e->getMessage());
            }
        }

        return view('Wims/catalogue/recall_trace', [
            'title'   => 'Batch Recall Trace',
            'batches' => $svc->getExpiryDashboard($ctx->companyId),
            'trace'   => $trace,
        ]);
    }
}

