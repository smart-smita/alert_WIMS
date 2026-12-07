<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\RoleService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class RolesController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new RoleService(Database::connect()))->listRoles($ctx->companyId),
        ]);
    }

    public function permissions(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new RoleService(Database::connect()))->listPermissions(),
        ]);
    }

    public function updatePermissions(int $roleId): ResponseInterface
    {
        $payload       = $this->request->getJSON(true) ?: $this->request->getPost();
        $permissionIds = $payload['permission_ids'] ?? [];
        if (!is_array($permissionIds)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'VALIDATION_FAILED']);
        }

        try {
            (new RoleService(Database::connect()))->syncPermissions($roleId, $permissionIds, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'NOT_FOUND' ? 404 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

