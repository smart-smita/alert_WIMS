<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\BillingService;
use App\Services\Wims\DashboardKpiService;
use App\Services\Wims\ReportingService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class BillingReports extends BaseController
{
    public function rateCards()
    {
        $_SESSION['active_tag'] = 'WimsBillingRates';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/billing/rate_cards', [
            'title'   => 'Rate Cards & Taxes',
            'clients' => $db->table('wims_clients')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'cards'   => $db->table('wims_rate_cards')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'taxes'   => $db->table('wims_taxes')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'bases'   => BillingService::BASES,
            'charges' => BillingService::CHARGE_TYPES,
        ]);
    }

    public function storeRateCard()
    {
        $post = $this->request->getPost();
        try {
            (new BillingService(Database::connect()))->createRateCard([
                'client_id' => $post['client_id'] ?: null,
                'code'      => $post['code'] ?? '',
                'name'      => $post['name'] ?? '',
                'currency'  => $post['currency'] ?? 'USD',
                'lines'     => [[
                    'charge_type'    => $post['charge_type'] ?? 'storage',
                    'basis'          => $post['basis'] ?? 'per_pallet',
                    'rate_amount'    => $post['rate_amount'] ?? 0,
                    'minimum_charge' => $post['minimum_charge'] ?? 0,
                ]],
            ], TenantContext::current());
            return redirect()->to(base_url('wims/billing/rate-cards'))->with('success', 'Rate card created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function storeTax()
    {
        $post = $this->request->getPost();
        try {
            (new BillingService(Database::connect()))->createTaxRule($post, TenantContext::current());
            return redirect()->to(base_url('wims/billing/rate-cards'))->with('success', 'Tax rule created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function invoices()
    {
        $_SESSION['active_tag'] = 'WimsBillingInvoices';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/billing/invoices', [
            'title'      => 'Invoices & Payments',
            'clients'    => $db->table('wims_clients')->where('company_id', $ctx->companyId)->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'invoices'   => $db->table('wims_invoices i')
                ->select('i.*, c.name AS client_name')
                ->join('wims_clients c', 'c.id = i.client_id', 'left')
                ->where('i.company_id', $ctx->companyId)
                ->orderBy('i.id', 'DESC')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function generateInvoice()
    {
        $post = $this->request->getPost();
        try {
            (new BillingService(Database::connect()))->generateDraftInvoice(
                (int) ($post['client_id'] ?? 0),
                (int) ($post['warehouse_id'] ?? 0),
                (string) ($post['period_start'] ?? gmdate('Y-m-01')),
                (string) ($post['period_end'] ?? gmdate('Y-m-d')),
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/billing/invoices'))->with('success', 'Draft invoice generated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function allocatePayment(int $invoiceId)
    {
        $post = $this->request->getPost();
        try {
            (new BillingService(Database::connect()))->allocatePayment(
                $invoiceId,
                (float) ($post['amount'] ?? 0),
                (string) ($post['method'] ?? 'bank_transfer'),
                $post['reference_no'] ?? null,
                TenantContext::current()
            );
            return redirect()->to(base_url('wims/billing/invoices'))->with('success', 'Payment allocated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function kpis()
    {
        $_SESSION['active_tag'] = 'WimsBillingKpis';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/billing/kpis', [
            'title' => 'Executive KPI Dashboard',
            'kpis'  => (new DashboardKpiService($db))->getKpis($ctx->companyId),
        ]);
    }

    public function reports()
    {
        $_SESSION['active_tag'] = 'WimsBillingReports';
        $ctx       = TenantContext::current();
        $db        = Database::connect();
        $reportKey = (string) ($this->request->getGet('report') ?: 'stock_summary');
        $service   = new ReportingService($db);
        $filters   = $this->request->getGet();
        $result    = $service->fetchReport($reportKey, $ctx->companyId, $filters);

        $export = (string) ($this->request->getGet('export') ?? '');
        if ($export === 'excel') {
            $csv = $service->buildCsvExport($result['rows']);
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $reportKey . '.csv"')
                ->setBody($csv);
        }
        if ($export === 'pdf') {
            $html = $service->buildHtmlExport($result['title'], $result['rows']);
            if (class_exists('\Dompdf\Dompdf')) {
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->render();
                return $this->response
                    ->setHeader('Content-Type', 'application/pdf')
                    ->setHeader('Content-Disposition', 'inline; filename="' . $reportKey . '.pdf"')
                    ->setBody($dompdf->output());
            }
            return $this->response->setBody($html);
        }

        return view('Wims/billing/reports', [
            'title'      => 'Reports & Export',
            'reports'    => ReportingService::REPORTS,
            'reportKey'  => $reportKey,
            'result'     => $result,
            'filters'    => $filters,
        ]);
    }
}
