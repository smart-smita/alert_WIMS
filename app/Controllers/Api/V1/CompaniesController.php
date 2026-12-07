<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\CompanyService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class CompaniesController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'SUPER_ADMIN_ONLY']);
        }
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new CompanyService(Database::connect()))->listAll(),
        ]);
    }

    public function create(): ResponseInterface
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'SUPER_ADMIN_ONLY']);
        }

        $rules = [
            'code' => 'required|min_length[2]|max_length[32]',
            'name' => 'required|min_length[2]|max_length[150]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'error'   => 'VALIDATION_FAILED',
                'details' => $this->validator->getErrors(),
            ]);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new CompanyService(Database::connect()))->create($payload, $ctx);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(409)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function update(int $id): ResponseInterface
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'SUPER_ADMIN_ONLY']);
        }

        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new CompanyService(Database::connect()))->update($id, $payload, $ctx);
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deactivate(int $id): ResponseInterface
    {
        $ctx = TenantContext::current();
        if (!$ctx->isSuperAdmin) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => 'SUPER_ADMIN_ONLY']);
        }

        try {
            (new CompanyService(Database::connect()))->deactivate($id, $ctx);
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

