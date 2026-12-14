<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Wims\BillingService;
use App\Services\Wims\DashboardKpiService;
use App\Services\Wims\ReportingService;
use App\Services\Wims\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;

class BillingReportsController extends BaseController
{
    public function createRateCard(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new BillingService(Database::connect()))->createRateCard($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function createTax(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $id = (new BillingService(Database::connect()))->createTaxRule($payload, TenantContext::current());
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => ['id' => $id]]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function generateInvoice(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $inv = (new BillingService(Database::connect()))->generateDraftInvoice(
                (int) ($payload['client_id'] ?? 0),
                (int) ($payload['warehouse_id'] ?? 0),
                (string) ($payload['period_start'] ?? gmdate('Y-m-01')),
                (string) ($payload['period_end'] ?? gmdate('Y-m-d')),
                TenantContext::current()
            );
            return $this->response->setStatusCode(201)->setJSON(['success' => true, 'data' => $inv]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function transitionInvoice(int $id, string $action): ResponseInterface
    {
        try {
            $inv = (new BillingService(Database::connect()))->transitionInvoice($id, $action, TenantContext::current());
            return $this->response->setJSON(['success' => true, 'data' => $inv]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function allocatePayment(int $invoiceId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        try {
            $inv = (new BillingService(Database::connect()))->allocatePayment(
                $invoiceId,
                (float) ($payload['amount'] ?? 0),
                (string) ($payload['method'] ?? 'bank_transfer'),
                $payload['reference_no'] ?? null,
                TenantContext::current()
            );
            return $this->response->setJSON(['success' => true, 'data' => $inv]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function kpis(): ResponseInterface
    {
        $ctx  = TenantContext::current();
        $whId = $this->request->getGet('warehouse_id') ? (int) $this->request->getGet('warehouse_id') : null;
        $data = (new DashboardKpiService(Database::connect()))->getKpis($ctx->companyId, $whId);
        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    public function report(string $reportKey): ResponseInterface
    {
        $ctx = TenantContext::current();
        try {
            $data = (new ReportingService(Database::connect()))->fetchReport($reportKey, $ctx->companyId, $this->request->getGet());
            return $this->response->setJSON(['success' => true, 'data' => $data]);
        } catch (DomainException $e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
