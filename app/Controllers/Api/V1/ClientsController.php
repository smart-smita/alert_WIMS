<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\AllocationService;
use App\Services\Wims\ClientService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class ClientsController extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new ClientService(Database::connect()))->listForUser(TenantContext::current()),
        ]);
    }

    public function create(): ResponseInterface
    {
        if (!$this->validate(['code' => 'required|max_length[32]', 'name' => 'required|max_length[150]'])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'VALIDATION_FAILED', 'details' => $this->validator->getErrors()]);
        }
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ClientService(Database::connect()))->create($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function contracts(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new ClientService(Database::connect()))->listContracts(TenantContext::current()),
        ]);
    }

    public function createContract(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ClientService(Database::connect()))->createContract($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'FORBIDDEN_CLIENT_SCOPE' ? 403 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function allocations(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new AllocationService(Database::connect()))->listAllocations(TenantContext::current()),
        ]);
    }

    public function createAllocation(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new AllocationService(Database::connect()))->createAllocation($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'OVERLAPPING_ALLOCATION' ? 409 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createReservation(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new AllocationService(Database::connect()))->createReservation($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'FORBIDDEN_CLIENT_SCOPE' ? 403 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function utilisation(int $clientId): ResponseInterface
    {
        $whId = (int) ($this->request->getGet('warehouse_id') ?? 0);
        try {
            $measures = (new AllocationService(Database::connect()))->calculateSevenMeasures(TenantContext::current(), $clientId, $whId);
            return $this->response->setJSON(['success' => true, 'data' => $measures]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function requestOverride(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new AllocationService(Database::connect()))->requestOverride($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function approveOverride(int $id): ResponseInterface
    {
        try {
            (new AllocationService(Database::connect()))->approveOverride($id, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'SELF_APPROVAL_BLOCKED' ? 403 : 404;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

