<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class WimsDemoManage extends BaseCommand
{
    protected $group       = 'wims';
    protected $name        = 'wims:demo';
    protected $description = 'Safely seed or reset WIMS Company 1 demo records without affecting other companies.';

    public function run(array $params)
    {
        $action = strtolower((string) ($params[0] ?? 'seed'));
        $db     = Database::connect();

        if ($action === 'reset') {
            $tables = [
                'wims_payments', 'wims_invoice_lines', 'wims_invoices', 'wims_taxes',
                'wims_service_transactions', 'wims_utilization_snapshots', 'wims_rate_card_lines', 'wims_rate_cards',
                'wims_operations_tasks', 'wims_attendance_logs', 'wims_employees', 'wims_shifts', 'wims_departments',
                'wims_equipment_maintenance_plans', 'wims_equipment',
                'wims_rack_status_history', 'wims_rack_maintenance', 'wims_corrective_actions', 'wims_damage_reports',
                'wims_inspection_responses', 'wims_rack_inspections', 'wims_inspection_questions', 'wims_inspection_templates',
                'wims_hu_movements', 'wims_hu_contents', 'wims_handling_units',
                'wims_stock_transactions', 'wims_inventory_balances', 'wims_product_batches', 'wims_products',
                'wims_space_allocations', 'wims_clients',
                'wims_map_objects', 'wims_layout_versions',
                'wims_positions', 'wims_levels', 'wims_bays', 'wims_racks', 'wims_rack_rows', 'wims_aisles', 'wims_zones',
                'wims_warehouse_measurements', 'wims_warehouses',
            ];
            foreach ($tables as $t) {
                if ($db->tableExists($t) && $db->fieldExists('company_id', $t)) {
                    $db->table($t)->where('company_id', 1)->delete();
                }
            }
            CLI::write('Demo data for Company 1 safely removed.', 'yellow');
            if (($params[1] ?? '') !== 'reseed' && ($params[1] ?? '') !== '--reseed' && CLI::getOption('reseed') === null) {
                return;
            }
        }

        $seeder = \Config\Database::seeder();
        $seeder->call('WimsDemoSeeder');
        CLI::write('WimsDemoSeeder executed cleanly.', 'green');
    }
}
