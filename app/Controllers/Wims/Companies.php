<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\CompanyService;
use App\Services\Wims\TenantContext;
use Config\Database;
use DomainException;

class Companies extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsCompanies';
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return redirect()->to(base_url('wims'))->with('error', 'Super Admin access required.');
        }

        return view('Wims/security/companies', [
            'title'     => 'Companies (Multi-Tenant)',
            'companies' => (new CompanyService(Database::connect()))->listAll(),
        ]);
    }

    public function store()
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return redirect()->back()->with('error', 'Super Admin access required.');
        }

        if (!$this->validate(['code' => 'required|min_length[2]|max_length[32]', 'name' => 'required|min_length[2]|max_length[150]'])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            (new CompanyService(Database::connect()))->create($this->request->getPost(), $ctx);
            return redirect()->to(base_url('wims/companies'))->with('success', 'Company created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function deactivate(int $id)
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return redirect()->back()->with('error', 'Super Admin access required.');
        }

        try {
            (new CompanyService(Database::connect()))->deactivate($id, $ctx);
            return redirect()->to(base_url('wims/companies'))->with('success', 'Company deactivated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

