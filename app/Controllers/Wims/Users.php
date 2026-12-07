<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\RoleService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\UserService;
use Config\Database;
use DomainException;

class Users extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsUsers';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/security/users', [
            'title' => 'Users & Scopes',
            'users' => (new UserService($db))->listForCompany($ctx->companyId),
            'roles' => (new RoleService($db))->listRoles($ctx->companyId),
        ]);
    }

    public function store()
    {
        $rules = [
            'username'  => 'required|min_length[3]|max_length[80]',
            'email'     => 'required|valid_email|max_length[150]',
            'full_name' => 'required|min_length[2]|max_length[150]',
            'password'  => 'required|min_length[6]|max_length[255]',
            'role_id'   => 'required|is_natural_no_zero',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        try {
            (new UserService(Database::connect()))->create($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/users'))->with('success', 'User created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function deactivate(int $id)
    {
        try {
            (new UserService(Database::connect()))->deactivate($id, TenantContext::current());
            return redirect()->to(base_url('wims/users'))->with('success', 'User deactivated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

