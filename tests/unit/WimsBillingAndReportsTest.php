<?php

declare(strict_types=1);

use App\Services\Wims\BillingService;
use App\Services\Wims\ReportingService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class WimsBillingAndReportsTest extends CIUnitTestCase
{
    public function testInvoiceTotalsEqualSnapshotsPlusServicesWithConfiguredTax(): void
    {
        $service = new BillingService(Database::connect());

        $totals = $service->calculateInvoiceTotals(
            [['amount' => 1200.00]],
            [['amount' => 300.00], ['amount' => 150.00]],
            18.0
        );

        $this->assertSame(1200.00, $totals['snapshot_total']);
        $this->assertSame(450.00, $totals['service_total']);
        $this->assertSame(1650.00, $totals['subtotal']);
        $this->assertSame(297.00, $totals['tax_total']);
        $this->assertSame(1947.00, $totals['grand_total']);
    }

    public function testExportFiguresEqualOnScreenReportRows(): void
    {
        $reporting = new ReportingService(Database::connect());

        $rows = [
            ['invoice_no' => 'INV-001', 'grand_total' => '1947.00', 'balance_due' => '947.00'],
            ['invoice_no' => 'INV-002', 'grand_total' => '500.00', 'balance_due' => '0.00'],
        ];

        $csv  = $reporting->buildCsvExport($rows);
        $html = $reporting->buildHtmlExport('Billing & Invoices', $rows);

        $this->assertStringContainsString('INV-001', $csv);
        $this->assertStringContainsString('1947.00', $csv);
        $this->assertStringContainsString('947.00', $csv);
        $this->assertStringContainsString('INV-002', $html);
        $this->assertStringContainsString('500.00', $html);
    }
}
