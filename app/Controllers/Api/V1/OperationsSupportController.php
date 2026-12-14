<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\EquipmentService;
use App\Services\Wims\PeopleService;
use App\Services\Wims\TaskProductivityService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class OperationsSupportController extends BaseController
{
    public function registerEquipment(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new EquipmentService(Database::connect()))->registerEquipment($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function maintenanceAlerts(): ResponseInterface
    {
        $ctx    = TenantContext::current();
        $alerts = (new EquipmentService(Database::connect()))->getDueMaintenanceAlerts($ctx->companyId);
        return $this->response->setJSON(['success' => true, 'data' => $alerts]);
    }

    public function employees(): ResponseInterface
    {
        $ctx  = TenantContext::current();
        $rows = (new PeopleService(Database::connect()))->listEmployees($ctx);
        return $this->response->setJSON(['success' => true, 'data' => $rows]);
    }

    public function createEmployee(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new PeopleService(Database::connect()))->createEmployee($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function checkIn(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $row = (new PeopleService(Database::connect()))->checkIn(
                (int) ($payload['employee_id'] ?? 0),
                (string) ($payload['check_in_at'] ?? gmdate('Y-m-d H:i:s')),
                isset($payload['lat']) ? (float) $payload['lat'] : null,
                isset($payload['lng']) ? (float) $payload['lng'] : null,
                TenantContext::current()
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $row]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function checkOut(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $row = (new PeopleService(Database::connect()))->checkOut(
                (int) ($payload['employee_id'] ?? 0),
                (string) ($payload['check_out_at'] ?? gmdate('Y-m-d H:i:s')),
                (int) ($payload['break_minutes'] ?? 0),
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $row]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function requestCorrection(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new PeopleService(Database::connect()))->requestCorrection(
                (int) ($payload['attendance_log_id'] ?? 0),
                $payload['requested_check_in_at'] ?? null,
                $payload['requested_check_out_at'] ?? null,
                (string) ($payload['reason'] ?? ''),
                TenantContext::current()
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function approveCorrection(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new PeopleService(Database::connect()))->approveCorrection($id, (bool) ($payload['approve'] ?? true), TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createTask(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new TaskProductivityService(Database::connect()))->createTask($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function startTask(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $task = (new TaskProductivityService(Database::connect()))->startTask($id, (int) ($payload['employee_id'] ?? 0), TenantContext::current());
            return $this->response->setJSON(['success' => true, 'data' => $task]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function completeTask(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $task = (new TaskProductivityService(Database::connect()))->completeTask(
                $id,
                (int) ($payload['employee_id'] ?? 0),
                (float) ($payload['completed_qty'] ?? 0),
                isset($payload['active_seconds']) ? (int) $payload['active_seconds'] : null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $task]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function verifyTask(int $id): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $task = (new TaskProductivityService(Database::connect()))->verifyTask(
                $id,
                (bool) ($payload['approved'] ?? true),
                $payload['rejection_reason'] ?? null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $task]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
