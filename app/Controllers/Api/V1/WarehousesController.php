<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\CapacityCalculator;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseCategoryService;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class WarehousesController extends BaseController
{
    public function categories(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new WarehouseCategoryService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function createCategory(): ResponseInterface
    {
        if (!$this->validate(['code' => 'required|max_length[50]', 'name' => 'required|max_length[120]'])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'VALIDATION_FAILED', 'details' => $this->validator->getErrors()]);
        }
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new WarehouseCategoryService(Database::connect()))->create($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function index(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new WarehouseMasterService(Database::connect()))->listForCompany($ctx->companyId),
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $ctx = TenantContext::current();
        $db  = Database::connect();
        $svc = new WarehouseMasterService($db);
        $wh  = $svc->findForCompany($ctx->companyId, $id);
        if (!$wh) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'NOT_FOUND']);
        }

        return $this->response->setJSON([
            'success' => true,
            'data'    => [
                'warehouse'    => $wh,
                'measurements' => $svc->getMeasurements($ctx->companyId, $id),
                'load_limits'  => $svc->getLoadLimits($ctx->companyId, $id),
                'documents'    => $svc->getDocuments($ctx->companyId, $id),
                'capacity'     => (new CapacityCalculator($db))->calculate($ctx->companyId, $id),
            ],
        ]);
    }

    public function create(): ResponseInterface
    {
        if (!$this->validate(['warehouse_code' => 'required|max_length[32]', 'warehouse_name' => 'required|max_length[150]'])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'VALIDATION_FAILED', 'details' => $this->validator->getErrors()]);
        }
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new WarehouseMasterService(Database::connect()))->create($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function update(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new WarehouseMasterService(Database::connect()))->update($id, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deactivate(int $id): ResponseInterface
    {
        try {
            (new WarehouseMasterService(Database::connect()))->deleteOrDeactivate($id, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'WAREHOUSE_HAS_TRANSACTIONS' ? 409 : 404;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function saveMeasurements(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new WarehouseMasterService(Database::connect()))->saveMeasurements($id, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function saveLoadLimits(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new WarehouseMasterService(Database::connect()))->saveLoadLimits($id, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'NOT_FOUND' ? 404 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function capacity(int $id): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new CapacityCalculator(Database::connect()))->calculate($ctx->companyId, $id),
        ]);
    }
}

