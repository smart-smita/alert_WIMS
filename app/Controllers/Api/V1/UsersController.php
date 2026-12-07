<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\TenantContext;
use App\Services\Wims\UserService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class UsersController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new UserService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function create(): ResponseInterface
    {
        $rules = [
            'username'  => 'required|min_length[3]|max_length[80]',
            'email'     => 'required|valid_email|max_length[150]',
            'full_name' => 'required|min_length[2]|max_length[150]',
            'password'  => 'required|min_length[6]|max_length[255]',
            'role_id'   => 'required|is_natural_no_zero',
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
            $id = (new UserService(Database::connect()))->create($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function update(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new UserService(Database::connect()))->update($id, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'NOT_FOUND' ? 404 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deactivate(int $id): ResponseInterface
    {
        try {
            (new UserService(Database::connect()))->deactivate($id, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'NOT_FOUND' ? 404 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

