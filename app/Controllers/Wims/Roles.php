<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\RoleService;
use App\Services\Wims\TenantContext;
use Config\Database;
use DomainException;

class Roles extends BaseController
{
    public function index()
    {
        $_SESSION['active_tag'] = 'WimsRoles';
        $ctx     = TenantContext::current();
        $svc     = new RoleService(Database::connect());
        $roles   = $svc->listRoles($ctx->companyId);
        $roleId  = (int) ($this->request->getGet('role_id') ?? ($roles[0]['id'] ?? 0));

        return view('Wims/security/roles', [
            'title'           => 'Roles & Permissions',
            'roles'           => $roles,
            'selectedRoleId'  => $roleId,
            'permissions'     => $svc->listPermissions(),
            'assignedPermIds' => $roleId > 0 ? $svc->getRolePermissionIds($roleId) : [],
        ]);
    }

    public function updatePermissions(int $roleId)
    {
        $permIds = $this->request->getPost('permission_ids') ?? [];
        try {
            (new RoleService(Database::connect()))->syncPermissions($roleId, is_array($permIds) ? $permIds : [], TenantContext::current());
            return redirect()->to(base_url('wims/roles?role_id=' . $roleId))->with('success', 'Role permissions updated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

