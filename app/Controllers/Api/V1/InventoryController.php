<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\AdjustmentCountService;
use App\Services\Wims\StockService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class InventoryController extends BaseController
{
    public function balances(): ResponseInterface
    {
        $ctx  = TenantContext::current();
        $whId = (int) ($this->request->getGet('warehouse_id') ?? 0);
        $db   = Database::connect();

        $builder = $db->table('wims_inventory_balances b')
            ->select('b.*, (b.qty_on_hand - b.qty_reserved) AS qty_available, p.sku, p.product_name, pos.location_code')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = b.position_id', 'left')
            ->where('b.company_id', $ctx->companyId);

        if ($whId > 0) {
            $builder->where('b.warehouse_id', $whId);
        }

        return $this->response->setJSON([
            'success' => true,
            'data'    => $builder->orderBy('b.id', 'DESC')->limit(100)->get()->getResultArray(),
        ]);
    }

    public function ledger(): ResponseInterface
    {
        $ctx  = TenantContext::current();
        $whId = (int) ($this->request->getGet('warehouse_id') ?? 0);
        $db   = Database::connect();

        $builder = $db->table('wims_stock_transactions t')
            ->select('t.*, p.sku, p.product_name, fp.location_code AS from_code, tp.location_code AS to_code')
            ->join('wims_products p', 'p.id = t.product_id', 'left')
            ->join('wims_positions fp', 'fp.id = t.from_position_id', 'left')
            ->join('wims_positions tp', 'tp.id = t.to_position_id', 'left')
            ->where('t.company_id', $ctx->companyId);

        if ($whId > 0) {
            $builder->where('t.warehouse_id', $whId);
        }

        return $this->response->setJSON([
            'success' => true,
            'data'    => $builder->orderBy('t.id', 'DESC')->limit(100)->get()->getResultArray(),
        ]);
    }

    public function opening(): ResponseInterface
    {
        return $this->handleStockOp('openingStock');
    }

    public function receive(): ResponseInterface
    {
        return $this->handleStockOp('receive');
    }

    public function issue(): ResponseInterface
    {
        return $this->handleStockOp('issue');
    }

    public function transfer(): ResponseInterface
    {
        return $this->handleStockOp('transfer');
    }

    public function reserve(): ResponseInterface
    {
        return $this->handleStockOp('reserve');
    }

    public function release(): ResponseInterface
    {
        return $this->handleStockOp('release');
    }

    public function reverse(): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = $this->resolveIdempotencyKey($payload);
        if ($key === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'IDEMPOTENCY_KEY_REQUIRED']);
        }

        try {
            $txnId = (new StockService(Database::connect()))->reverse(
                $ctx->companyId,
                $ctx->userId,
                $key,
                (int) ($payload['txn_id'] ?? 0),
                (string) ($payload['reason'] ?? 'Reversal'),
                $ctx
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['txn_id' => $txnId]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function requestAdjustment(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new AdjustmentCountService(Database::connect()))->requestAdjustment($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function approveAdjustment(int $id): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = $this->resolveIdempotencyKey($payload) ?: ('adj-approve-' . $id);

        try {
            $txnId = (new AdjustmentCountService(Database::connect()))->approveAdjustment($id, $key, $ctx);
            return $this->response->setJSON(['success' => true, 'data' => ['txn_id' => $txnId]]);
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'SELF_APPROVAL_BLOCKED' ? 403 : 422;
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    private function handleStockOp(string $method): ResponseInterface
    {
        $ctx     = TenantContext::current();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $key     = $this->resolveIdempotencyKey($payload);
        if ($key === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'IDEMPOTENCY_KEY_REQUIRED']);
        }

        try {
            $txnId = (new StockService(Database::connect()))->{$method}($ctx->companyId, $ctx->userId, $key, $payload, $ctx);
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['txn_id' => $txnId]]);
        } catch (DomainException $e) {
            $code = $e->getMessage();
            $http = in_array($code, ['RACK_BLOCKED', 'CLIENT_SPACE_RESTRICTED'], true) ? 403 : 422;
            return $this->response->setStatusCode($http)->setJSON(['success' => false, 'error' => $code]);
        }
    }

    private function resolveIdempotencyKey(array $payload): string
    {
        $hdr = trim($this->request->getHeaderLine('Idempotency-Key'));
        return $hdr !== '' ? $hdr : trim((string) ($payload['idempotency_key'] ?? ''));
    }
}

