<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class BillingService
{
    public const BASES = [
        'per_sq_ft', 'per_sq_m', 'per_pallet', 'per_rack', 'per_bin',
        'per_position', 'per_cubic', 'per_day', 'per_month',
    ];

    public const CHARGE_TYPES = [
        'storage', 'handling', 'picking', 'packing', 'labelling', 'equipment', 'labour',
    ];

    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function createRateCard(array $data, TenantContext $ctx): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('Rate card code and name are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('wims_rate_cards')->insert([
            'company_id' => $ctx->companyId,
            'client_id'  => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'code'       => $code,
            'name'       => $name,
            'currency'   => strtoupper(trim((string) ($data['currency'] ?? 'USD'))) ?: 'USD',
            'valid_from' => $data['valid_from'] ?? null,
            'valid_to'   => $data['valid_to'] ?? null,
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $cardId = (int) $this->db->insertID();

        foreach (($data['lines'] ?? []) as $line) {
            $this->db->table('wims_rate_card_lines')->insert([
                'company_id'     => $ctx->companyId,
                'rate_card_id'   => $cardId,
                'charge_type'    => (string) ($line['charge_type'] ?? 'storage'),
                'basis'          => (string) ($line['basis'] ?? 'per_pallet'),
                'rate_amount'    => number_format((float) ($line['rate_amount'] ?? 0), 2, '.', ''),
                'minimum_charge' => number_format((float) ($line['minimum_charge'] ?? 0), 2, '.', ''),
                'description'    => $line['description'] ?? null,
                'created_at'     => $now,
            ]);
        }
        $this->db->transComplete();

        return $cardId;
    }

    public function createTaxRule(array $data, TenantContext $ctx): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new DomainException('Tax code and name are required.');
        }

        $this->db->table('wims_taxes')->insert([
            'company_id'   => $ctx->companyId,
            'code'         => $code,
            'name'         => $name,
            'rate_percent' => number_format((float) ($data['rate_percent'] ?? 0), 4, '.', ''),
            'is_compound'  => !empty($data['is_compound']) ? 1 : 0,
            'is_active'    => 1,
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function recordDailyUtilizationSnapshots(string $snapshotDate): int
    {
        $now         = gmdate('Y-m-d H:i:s');
        $allocations = $this->db->table('wims_space_allocations')
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $count = 0;
        foreach ($allocations as $a) {
            $companyId   = (int) $a['company_id'];
            $warehouseId = (int) $a['warehouse_id'];
            $clientId    = (int) $a['client_id'];

            $exists = $this->db->table('wims_utilization_snapshots')
                ->where('company_id', $companyId)
                ->where('warehouse_id', $warehouseId)
                ->where('client_id', $clientId)
                ->where('snapshot_date', $snapshotDate)
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $areaSqM  = (float) ($a['allocated_area_sq_m'] ?? 0);
            $areaSqFt = $areaSqM * 10.7639;

            $this->db->table('wims_utilization_snapshots')->insert([
                'company_id'     => $companyId,
                'warehouse_id'   => $warehouseId,
                'client_id'      => $clientId,
                'snapshot_date'  => $snapshotDate,
                'area_sq_ft'     => number_format($areaSqFt, 4, '.', ''),
                'area_sq_m'      => number_format($areaSqM, 4, '.', ''),
                'pallets_used'   => number_format((float) ($a['allocated_pallets'] ?? 0), 4, '.', ''),
                'positions_used' => (int) ($a['allocated_positions'] ?? 0),
                'volume_cbm'     => number_format((float) ($a['allocated_volume_cbm'] ?? 0), 4, '.', ''),
                'created_at'     => $now,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Pure calculation helper: computes snapshot charges + service charges + company tax rules.
     */
    public function calculateInvoiceTotals(array $snapshotLines, array $serviceLines, float $taxRatePercent): array
    {
        $snapshotTotal = 0.0;
        foreach ($snapshotLines as $line) {
            $snapshotTotal += (float) $line['amount'];
        }

        $serviceTotal = 0.0;
        foreach ($serviceLines as $line) {
            $serviceTotal += (float) $line['amount'];
        }

        $subtotal   = round($snapshotTotal + $serviceTotal, 2);
        $taxTotal   = round($subtotal * ($taxRatePercent / 100.0), 2);
        $grandTotal = round($subtotal + $taxTotal, 2);

        return [
            'snapshot_total' => round($snapshotTotal, 2),
            'service_total'  => round($serviceTotal, 2),
            'subtotal'       => $subtotal,
            'tax_total'      => $taxTotal,
            'grand_total'    => $grandTotal,
        ];
    }

    public function generateDraftInvoice(int $clientId, int $warehouseId, string $periodStart, string $periodEnd, TenantContext $ctx): array
    {
        $snapshots = $this->db->table('wims_utilization_snapshots')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('client_id', $clientId)
            ->where('snapshot_date >=', $periodStart)
            ->where('snapshot_date <=', $periodEnd)
            ->get()
            ->getResultArray();

        $services = $this->db->table('wims_service_transactions')
            ->where('company_id', $ctx->companyId)
            ->where('warehouse_id', $warehouseId)
            ->where('client_id', $clientId)
            ->where('service_date >=', $periodStart)
            ->where('service_date <=', $periodEnd)
            ->where('invoice_id', null)
            ->get()
            ->getResultArray();

        // Resolve storage rate from client's active rate card (or company default rate card)
        $rateLine = $this->resolveStorageRateLine($ctx->companyId, $clientId);
        $basis    = $rateLine ? (string) $rateLine['basis'] : 'per_pallet';
        $rate     = $rateLine ? (float) $rateLine['rate_amount'] : 0.0;
        $minChg   = $rateLine ? (float) $rateLine['minimum_charge'] : 0.0;

        $snapshotLines = [];
        $totalUnits    = 0.0;
        foreach ($snapshots as $snap) {
            $totalUnits += match ($basis) {
                'per_sq_ft'    => (float) $snap['area_sq_ft'],
                'per_sq_m'     => (float) $snap['area_sq_m'],
                'per_position' => (float) $snap['positions_used'],
                'per_cubic'    => (float) $snap['volume_cbm'],
                'per_day'      => 1.0,
                default        => (float) $snap['pallets_used'],
            };
        }

        if ($snapshots !== []) {
            $storageAmt = max($minChg, round($totalUnits * $rate, 2));
            $snapshotLines[] = [
                'line_type'   => 'storage_snapshot',
                'description' => sprintf('Storage (%s to %s, %d snapshot day(s))', $periodStart, $periodEnd, count($snapshots)),
                'basis'       => $basis,
                'qty'         => $totalUnits,
                'unit_rate'   => $rate,
                'amount'      => $storageAmt,
            ];
        }

        $serviceLines = [];
        foreach ($services as $srv) {
            $serviceLines[] = [
                'line_type'   => 'service',
                'description' => (string) $srv['description'],
                'basis'       => (string) $srv['basis'],
                'qty'         => (float) $srv['qty'],
                'unit_rate'   => (float) $srv['unit_rate'],
                'amount'      => (float) $srv['amount'],
            ];
        }

        // Sum active company-configured tax rates (never hardcoded)
        $taxes = $this->db->table('wims_taxes')
            ->where('company_id', $ctx->companyId)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();
        $taxRatePercent = 0.0;
        foreach ($taxes as $t) {
            $taxRatePercent += (float) $t['rate_percent'];
        }

        $totals = $this->calculateInvoiceTotals($snapshotLines, $serviceLines, $taxRatePercent);
        $now    = gmdate('Y-m-d H:i:s');
        $invNo  = 'INV-' . gmdate('Ym') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->transStart();
        $this->db->table('wims_invoices')->insert([
            'company_id'   => $ctx->companyId,
            'warehouse_id' => $warehouseId,
            'client_id'    => $clientId,
            'invoice_no'   => $invNo,
            'period_start' => $periodStart,
            'period_end'   => $periodEnd,
            'subtotal'     => number_format($totals['subtotal'], 2, '.', ''),
            'tax_total'    => number_format($totals['tax_total'], 2, '.', ''),
            'grand_total'  => number_format($totals['grand_total'], 2, '.', ''),
            'paid_amount'  => '0.00',
            'balance_due'  => number_format($totals['grand_total'], 2, '.', ''),
            'status'       => 'draft',
            'created_by'   => $ctx->userId,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $invoiceId = (int) $this->db->insertID();

        foreach (array_merge($snapshotLines, $serviceLines) as $line) {
            $lineTax = round((float) $line['amount'] * ($taxRatePercent / 100.0), 2);
            $this->db->table('wims_invoice_lines')->insert([
                'company_id'  => $ctx->companyId,
                'invoice_id'  => $invoiceId,
                'line_type'   => $line['line_type'],
                'description' => $line['description'],
                'basis'       => $line['basis'],
                'qty'         => number_format((float) $line['qty'], 4, '.', ''),
                'unit_rate'   => number_format((float) $line['unit_rate'], 2, '.', ''),
                'amount'      => number_format((float) $line['amount'], 2, '.', ''),
                'tax_rate'    => number_format($taxRatePercent, 4, '.', ''),
                'tax_amount'  => number_format($lineTax, 2, '.', ''),
                'line_total'  => number_format((float) $line['amount'] + $lineTax, 2, '.', ''),
                'created_at'  => $now,
            ]);
        }

        foreach ($services as $srv) {
            $this->db->table('wims_service_transactions')->where('id', (int) $srv['id'])->update([
                'invoice_id' => $invoiceId,
                'status'     => 'billed',
            ]);
        }

        $this->audit->record($ctx->companyId, $ctx->userId, WimsStatus::AUDIT_CREATE, 'invoice', (string) $invoiceId, null, $totals, $ctx->ipAddress, $ctx->requestId);
        $this->db->transComplete();

        return $this->db->table('wims_invoices')->where('id', $invoiceId)->get()->getRowArray();
    }

    public function transitionInvoice(int $invoiceId, string $action, TenantContext $ctx): array
    {
        $inv = $this->db->table('wims_invoices')->where('company_id', $ctx->companyId)->where('id', $invoiceId)->get()->getRowArray();
        if (!$inv) {
            throw new DomainException('Invoice not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($action === 'review') {
            $this->db->table('wims_invoices')->where('id', $invoiceId)->update(['status' => 'reviewed', 'reviewed_by' => $ctx->userId, 'updated_at' => $now]);
        } elseif ($action === 'approve') {
            if ((int) $inv['created_by'] === $ctx->userId) {
                throw new DomainException('Self-approval is blocked for invoices.');
            }
            $this->db->table('wims_invoices')->where('id', $invoiceId)->update(['status' => 'approved', 'approved_by' => $ctx->userId, 'updated_at' => $now]);
        } elseif ($action === 'issue') {
            $this->db->table('wims_invoices')->where('id', $invoiceId)->update(['status' => 'issued', 'issued_at' => $now, 'updated_at' => $now]);
        } else {
            throw new DomainException('Unknown invoice action.');
        }

        return $this->db->table('wims_invoices')->where('id', $invoiceId)->get()->getRowArray();
    }

    public function allocatePayment(int $invoiceId, float $amount, string $method, ?string $referenceNo, TenantContext $ctx): array
    {
        if ($amount <= 0) {
            throw new DomainException('Payment amount must be positive.');
        }

        $this->db->transStart();
        $inv = $this->db->query('SELECT * FROM wims_invoices WHERE id = ? AND company_id = ? FOR UPDATE', [$invoiceId, $ctx->companyId])->getRowArray();
        if (!$inv) {
            throw new DomainException('Invoice not found.');
        }

        $balance = (float) $inv['balance_due'];
        if ($amount > $balance + 0.001) {
            throw new DomainException('Payment exceeds outstanding balance.');
        }

        $now    = gmdate('Y-m-d H:i:s');
        $payNo  = 'PAY-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->table('wims_payments')->insert([
            'company_id'   => $ctx->companyId,
            'client_id'    => (int) $inv['client_id'],
            'invoice_id'   => $invoiceId,
            'payment_no'   => $payNo,
            'payment_date' => gmdate('Y-m-d'),
            'amount'       => number_format($amount, 2, '.', ''),
            'method'       => $method,
            'reference_no' => $referenceNo,
            'recorded_by'  => $ctx->userId,
            'created_at'   => $now,
        ]);

        $newPaid    = round((float) $inv['paid_amount'] + $amount, 2);
        $newBalance = max(0.0, round((float) $inv['grand_total'] - $newPaid, 2));
        $newStatus  = $newBalance <= 0.00 ? 'paid' : 'partially_paid';

        $this->db->table('wims_invoices')->where('id', $invoiceId)->update([
            'paid_amount' => number_format($newPaid, 2, '.', ''),
            'balance_due' => number_format($newBalance, 2, '.', ''),
            'status'      => $newStatus,
            'updated_at'  => $now,
        ]);
        $this->db->transComplete();

        return $this->db->table('wims_invoices')->where('id', $invoiceId)->get()->getRowArray();
    }

    private function resolveStorageRateLine(int $companyId, int $clientId): ?array
    {
        $card = $this->db->table('wims_rate_cards')
            ->where('company_id', $companyId)
            ->where('client_id', $clientId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (!$card) {
            $card = $this->db->table('wims_rate_cards')
                ->where('company_id', $companyId)
                ->where('client_id', null)
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
        }
        if (!$card) {
            return null;
        }

        return $this->db->table('wims_rate_card_lines')
            ->where('rate_card_id', (int) $card['id'])
            ->where('charge_type', 'storage')
            ->get()
            ->getRowArray() ?: null;
    }
}
