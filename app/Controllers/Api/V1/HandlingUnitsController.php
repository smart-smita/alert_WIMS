<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\HandlingUnitService;
use App\Services\Wims\HuLabelService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class HandlingUnitsController extends BaseController
{
    public function index(): ResponseInterface
    {
        $ctx  = TenantContext::current();
        $db   = Database::connect();
        $rows = $db->table('wims_handling_units hu')
            ->select('hu.*, ht.name AS hu_type_name, pos.location_code')
            ->join('wims_hu_types ht', 'ht.id = hu.hu_type_id', 'left')
            ->join('wims_positions pos', 'pos.id = hu.current_position_id', 'left')
            ->where('hu.company_id', $ctx->companyId)
            ->orderBy('hu.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['success' => true, 'data' => $rows]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $hu = (new HandlingUnitService(Database::connect()))->createHandlingUnit($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $hu]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function addContent(int $huId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $item = (new HandlingUnitService(Database::connect()))->addContentItem($huId, $payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $item]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function scan(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $res = (new HandlingUnitService(Database::connect()))->scanByCode(
                (string) ($payload['scan_code'] ?? ''),
                !empty($payload['to_position_id']) ? (int) $payload['to_position_id'] : null,
                isset($payload['status']) ? (string) $payload['status'] : null,
                isset($payload['notes']) ? (string) $payload['notes'] : null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function move(int $huId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $res = (new HandlingUnitService(Database::connect()))->moveOrScan(
                $huId,
                !empty($payload['to_position_id']) ? (int) $payload['to_position_id'] : null,
                isset($payload['status']) ? (string) $payload['status'] : null,
                'move',
                null,
                isset($payload['notes']) ? (string) $payload['notes'] : null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $res]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function pack(int $parentHuId): ResponseInterface
    {
        $payload   = $this->request->getJSON(true) ?: $this->request->getPost();
        $childHuId = (int) ($payload['child_hu_id'] ?? 0);
        try {
            (new HandlingUnitService(Database::connect()))->packChildIntoParent($childHuId, $parentHuId, TenantContext::current());
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function unpack(int $childHuId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            (new HandlingUnitService(Database::connect()))->unpackChild(
                $childHuId,
                !empty($payload['to_position_id']) ? (int) $payload['to_position_id'] : null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function timeline(int $huId): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            $data = (new HandlingUnitService(Database::connect()))->getHistoryTimeline($huId, $ctx->companyId);
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function printLabel(int $huId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $job = (new HuLabelService(Database::connect()))->generateLabelJob(
                $huId,
                !empty($payload['template_id']) ? (int) $payload['template_id'] : null,
                (string) ($payload['barcode_format'] ?? ''),
                (int) ($payload['copies'] ?? 1),
                TenantContext::current()
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $job]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
