<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\ReceivingService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class ReceivingController extends BaseController
{
    public function createExpected(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ReceivingService(Database::connect()))->createExpectedReceipt($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function gateEntry(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ReceivingService(Database::connect()))->logGateEntry($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function startGrn(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ReceivingService(Database::connect()))->startGoodsReceipt($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function inspectItem(int $grnId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $taskId = (new ReceivingService(Database::connect()))->inspectAndCreatePutaway($grnId, $payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['putaway_task_id' => $taskId]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function confirmPutaway(int $taskId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = trim($this->request->getHeaderLine('Idempotency-Key')) ?: trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'IDEMPOTENCY_KEY_REQUIRED']);
        }

        try {
            $txnId = (new ReceivingService(Database::connect()))->confirmPutaway(
                $taskId,
                (string) ($payload['location_code'] ?? ''),
                $key,
                $ctx,
                isset($payload['override_reason']) ? (string) $payload['override_reason'] : null
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['txn_id' => $txnId]]);
        } catch (DomainException $e) {
            $http = $e->getMessage() === 'RACK_BLOCKED' ? 403 : 422;
            return $this->response->setStatusCode($http)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

