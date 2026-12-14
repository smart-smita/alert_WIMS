<?php

declare(strict_types=1);

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

final class ReportingService
{
    public const REPORTS = [
        'stock_summary'         => ['title' => 'Stock Summary', 'table' => 'wims_inventory_balances', 'date_col' => 'updated_at'],
        'stock_ledger'          => ['title' => 'Stock Ledger', 'table' => 'wims_stock_transactions', 'date_col' => 'created_at'],
        'aging'                 => ['title' => 'Stock Aging', 'table' => 'wims_product_batches', 'date_col' => 'received_date'],
        'expiry'                => ['title' => 'Expiry Report', 'table' => 'wims_product_batches', 'date_col' => 'expiry_date'],
        'client_utilisation'    => ['title' => 'Client Utilisation', 'table' => 'wims_utilization_snapshots', 'date_col' => 'snapshot_date'],
        'rack_occupancy'        => ['title' => 'Rack Occupancy', 'table' => 'wims_racks', 'date_col' => 'created_at'],
        'location_detail'       => ['title' => 'Location Detail', 'table' => 'wims_positions', 'date_col' => 'created_at'],
        'adjustments'           => ['title' => 'Stock Adjustments', 'table' => 'wims_adjustment_requests', 'date_col' => 'created_at'],
        'counts'                => ['title' => 'Cycle Counts', 'table' => 'wims_counts', 'date_col' => 'created_at'],
        'movement'              => ['title' => 'Handling-Unit Movements', 'table' => 'wims_hu_movements', 'date_col' => 'created_at'],
        'damage'                => ['title' => 'Rack Damage Reports', 'table' => 'wims_damage_reports', 'date_col' => 'created_at'],
        'inspections'           => ['title' => 'Rack Inspections', 'table' => 'wims_rack_inspections', 'date_col' => 'inspection_date'],
        'equipment_maintenance' => ['title' => 'Equipment Maintenance', 'table' => 'wims_equipment_maintenance_plans', 'date_col' => 'next_due_date'],
        'attendance'            => ['title' => 'Attendance Log', 'table' => 'wims_attendance_logs', 'date_col' => 'work_date'],
        'productivity'          => ['title' => 'Task Productivity', 'table' => 'wims_operations_tasks', 'date_col' => 'created_at'],
        'billing'               => ['title' => 'Billing & Invoices', 'table' => 'wims_invoices', 'date_col' => 'period_end'],
        'outstanding_payments'  => ['title' => 'Outstanding Payments', 'table' => 'wims_invoices', 'date_col' => 'period_end'],
        'audit'                 => ['title' => 'Audit Log', 'table' => 'wims_audit_logs', 'date_col' => 'created_at'],
    ];

    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function fetchReport(string $reportKey, int $companyId, array $filters = []): array
    {
        if (!isset(self::REPORTS[$reportKey])) {
            throw new DomainException('Unknown report: ' . $reportKey);
        }

        $meta    = self::REPORTS[$reportKey];
        $table   = $meta['table'];
        $dateCol = $meta['date_col'];

        $builder = $this->db->table($table)->where('company_id', $companyId);

        if ($reportKey === 'outstanding_payments') {
            $builder->where('balance_due >', 0);
        }
        if (!empty($filters['warehouse_id']) && $this->db->fieldExists('warehouse_id', $table)) {
            $builder->where('warehouse_id', (int) $filters['warehouse_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where($dateCol . ' >=', (string) $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where($dateCol . ' <=', (string) $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            foreach (['invoice_no', 'hu_no', 'task_no', 'rack_code', 'location_code', 'finding_title', 'description', 'entity_type'] as $col) {
                if ($this->db->fieldExists($col, $table)) {
                    $builder->like($col, $term);
                    break;
                }
            }
        }

        $total   = (int) $builder->countAllResults(false);
        $page    = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(500, (int) ($filters['per_page'] ?? 50)));
        $rows    = $builder->orderBy('id', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return [
            'report'   => $reportKey,
            'title'    => $meta['title'],
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'rows'     => $rows,
        ];
    }

    public function buildCsvExport(array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($fh, array_values($row));
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    public function buildHtmlExport(string $title, array $rows): string
    {
        $html = '<h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>';
        if ($rows === []) {
            return $html . '<p>No records found.</p>';
        }
        $html .= '<table border="1" cellspacing="0" cellpadding="4"><thead><tr>';
        foreach (array_keys($rows[0]) as $col) {
            $html .= '<th>' . htmlspecialchars((string) $col, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $val) {
                $html .= '<td>' . htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table>';
    }
}
