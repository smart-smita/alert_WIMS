<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\LocationHierarchyService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class LocationsController extends BaseController
{
    public function tree(int $warehouseId): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new LocationHierarchyService(Database::connect()))->getTree($ctx->companyId, $warehouseId),
        ]);
    }

    public function createZone(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new LocationHierarchyService(Database::connect()))->createZone($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createAisle(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new LocationHierarchyService(Database::connect()))->createAisle($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createRackRow(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new LocationHierarchyService(Database::connect()))->createRackRow($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function generateRack(): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $res = (new RackGeneratorService(Database::connect()))->generate($ctx->companyId, $payload, $ctx);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'DUPLICATE_LOCATION_CODE' ? 409 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function locate(string $codeOrId): ResponseInterface
    {
        $ctx = TenantContext::current();
        $pos = (new LocationHierarchyService(Database::connect()))->getPositionDetail($ctx->companyId, $codeOrId);
        if (!$pos) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => 'NOT_FOUND']);
        }
        return $this->response->setJSON(['success' => true, 'data' => $pos]);
    }
}

