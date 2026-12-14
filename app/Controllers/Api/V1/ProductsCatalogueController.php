<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class ProductsCatalogueController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new ProductExpiryService(Database::connect()))->listProducts($ctx->companyId),
        ]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ProductExpiryService(Database::connect()))->createProduct($payload, TenantContext::current(), $this->request->getFile('image'));
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'DUPLICATE_SKU' ? 409 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function saveHandlingRules(int $productId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new ProductExpiryService(Database::connect()))->saveHandlingRules($productId, $payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createBatch(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new ProductExpiryService(Database::connect()))->createBatch($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function expiryDashboard(): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new ProductExpiryService(Database::connect()))->getExpiryDashboard($ctx->companyId),
        ]);
    }

    public function saveThreshold(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new ProductExpiryService(Database::connect()))->saveThreshold($payload, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function trace(int $batchId): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            return $this->response->setJSON([
                'success' => true,
                'data'    => (new ProductExpiryService(Database::connect()))->recallTrace($ctx->companyId, $batchId),
            ]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function grantException(int $batchId): ResponseInterface
    {
        $payload    = $this->request->getJSON(true) ?: $this->request->getPost();
        $reason     = (string) ($payload['reason'] ?? '');
        $approverId = !empty($payload['approver_id']) ? (int) $payload['approver_id'] : null;

        try {
            $id = (new ProductExpiryService(Database::connect()))->grantExpiredException($batchId, $reason, TenantContext::current(), $approverId);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}

