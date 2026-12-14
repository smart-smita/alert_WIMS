<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\LayoutEditorService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\VisualSceneService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class VisualWarehouseController extends BaseController
{
    public function scene(int $warehouseId): ResponseInterface
    {
        $ctx       = TenantContext::current();
        $versionId = $this->request->getGet('version_id') ? (int) $this->request->getGet('version_id') : null;
        try {
            $data = (new VisualSceneService(Database::connect()))->getScene($ctx->companyId, $warehouseId, $versionId);
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function overlay(int $warehouseId): ResponseInterface
    {
        $ctx   = TenantContext::current();
        $layer = (string) ($this->request->getGet('layer') ?? 'occupancy');
        try {
            $data = (new VisualSceneService(Database::connect()))->getOverlay($ctx->companyId, $warehouseId, $layer);
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function elevation(int $rackId): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            $data = (new VisualSceneService(Database::connect()))->getRackElevation($ctx->companyId, $rackId);
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function search(): ResponseInterface
    {
        $ctx = TenantContext::current();
        $q   = (string) ($this->request->getGet('q') ?? '');
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new VisualSceneService(Database::connect()))->searchLocate($ctx->companyId, $q),
        ]);
    }

    public function createDraft(int $warehouseId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $draftId = (new LayoutEditorService(Database::connect()))->createDraft($ctx->companyId, $warehouseId, $ctx);
        return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['draft_id' => $draftId]]);
    }

    public function upsertObject(int $draftId, int $objectId = 0): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new LayoutEditorService(Database::connect()))->upsertObject(
                $ctx->companyId,
                $draftId,
                $objectId > 0 ? $objectId : null,
                $payload,
                $ctx
            );
            return $this->response->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function validateDraft(int $draftId): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            $res = (new LayoutEditorService(Database::connect()))->validateDraft($ctx->companyId, $draftId);
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function publishDraft(int $draftId): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $reason  = trim((string) ($payload['reason'] ?? 'Published layout update'));

        try {
            $res = (new LayoutEditorService(Database::connect()))->publishDraft($ctx->companyId, $draftId, $reason, $ctx);
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            $status = str_starts_with($e->getMessage(), 'RELOCATION_REQUIRED') ? 409 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function versions(int $warehouseId): ResponseInterface
    {
        $ctx = TenantContext::current();
        return $this->response->setJSON([
            'success' => true,
            'data'    => (new LayoutEditorService(Database::connect()))->listVersions($ctx->companyId, $warehouseId),
        ]);
    }
}

