<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\RackSafetyService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class RackSafetyController extends BaseController
{
    public function createTemplate(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new RackSafetyService(Database::connect()))->createTemplate($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function schedule(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new RackSafetyService(Database::connect()))->scheduleInspection($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function submitInspection(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $res = (new RackSafetyService(Database::connect()))->submitInspection($payload, TenantContext::current());
            $code = !empty($res['duplicate']) ? 200 : 201;
            return $this->response->setStatusCode($code)->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function scanQr(string $token): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            $data = (new RackSafetyService(Database::connect()))->resolveQrToken($token, $ctx->companyId);
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function reportDamage(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $report = (new RackSafetyService(Database::connect()))->reportDamage($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $report]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function assignMaintenance(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new RackSafetyService(Database::connect()))->assignMaintenance($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function completeMaintenance(int $maintenanceId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $wo = (new RackSafetyService(Database::connect()))->completeMaintenance($maintenanceId, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true, 'data' => $wo]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function clearBlock(int $rackId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new RackSafetyService(Database::connect()))->clearSafetyBlock(
                $rackId,
                !empty($payload['position_id']) ? (int) $payload['position_id'] : null,
                (string) ($payload['reason'] ?? ''),
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
