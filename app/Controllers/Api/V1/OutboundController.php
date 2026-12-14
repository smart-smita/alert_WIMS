<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\OutboundAllocationService;
use App\Services\Wims\OutboundService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class OutboundController extends BaseController
{
    public function createOrder(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new OutboundService(Database::connect()))->createOrder($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function allocate(int $orderId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = trim($this->request->getHeaderLine('Idempotency-Key')) ?: trim((string) ($payload['idempotency_key'] ?? ('alloc-' . $orderId)));

        try {
            $res = (new OutboundAllocationService(Database::connect()))->allocateOrder(
                $orderId,
                $key,
                $ctx,
                (bool) ($payload['create_picklist'] ?? true),
                !empty($payload['staging_position_id']) ? (int) $payload['staging_position_id'] : null
            );
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function confirmPick(int $pickLineId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = trim($this->request->getHeaderLine('Idempotency-Key')) ?: trim((string) ($payload['idempotency_key'] ?? ('pick-' . $pickLineId)));

        try {
            $res = (new OutboundService(Database::connect()))->confirmPickLine(
                $pickLineId,
                (string) ($payload['location_code'] ?? ''),
                (int) ($payload['product_id'] ?? 0),
                (float) ($payload['picked_qty'] ?? 0),
                $key,
                $ctx
            );
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function pack(int $orderId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = trim($this->request->getHeaderLine('Idempotency-Key')) ?: trim((string) ($payload['idempotency_key'] ?? ('pack-' . $orderId)));

        try {
            $pkgId = (new OutboundService(Database::connect()))->packOrder($orderId, $payload, $key, $ctx);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['package_id' => $pkgId]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function load(int $orderId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $loadId = (new OutboundService(Database::connect()))->loadVehicle($orderId, $payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['vehicle_load_id' => $loadId]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function gateOut(int $orderId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = trim($this->request->getHeaderLine('Idempotency-Key')) ?: trim((string) ($payload['idempotency_key'] ?? ('gout-' . $orderId)));

        try {
            $gateOutId = (new OutboundService(Database::connect()))->gateOut($orderId, $key, $ctx);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['gate_out_id' => $gateOutId]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
