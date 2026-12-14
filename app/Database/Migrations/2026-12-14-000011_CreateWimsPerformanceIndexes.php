<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsPerformanceIndexes extends Migration
{
    public function up(): void
    {
        $indexes = [
            ['wims_positions', 'idx_pos_comp_loc', 'company_id, location_code'],
            ['wims_positions', 'idx_pos_comp_wh_occ', 'company_id, warehouse_id, occupancy_status'],
            ['wims_inventory_balances', 'idx_inv_comp_wh_prod', 'company_id, warehouse_id, product_id'],
            ['wims_inventory_balances', 'idx_inv_comp_pos', 'company_id, position_id'],
            ['wims_stock_transactions', 'idx_txn_comp_created', 'company_id, created_at'],
            ['wims_stock_transactions', 'idx_txn_comp_prod_created', 'company_id, product_id, created_at'],
            ['wims_handling_units', 'idx_hu_comp_barcode', 'company_id, barcode_value'],
            ['wims_handling_units', 'idx_hu_comp_status', 'company_id, status'],
            ['wims_rack_inspections', 'idx_insp_comp_due_status', 'company_id, due_date, inspection_status'],
        ];

        foreach ($indexes as [$table, $indexName, $cols]) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $existing = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])->getResultArray();
            if ($existing === []) {
                $this->db->query("CREATE INDEX `{$indexName}` ON `{$table}` ({$cols})");
            }
        }
    }

    public function down(): void
    {
        $indexes = [
            ['wims_positions', 'idx_pos_comp_loc'],
            ['wims_positions', 'idx_pos_comp_wh_occ'],
            ['wims_inventory_balances', 'idx_inv_comp_wh_prod'],
            ['wims_inventory_balances', 'idx_inv_comp_pos'],
            ['wims_stock_transactions', 'idx_txn_comp_created'],
            ['wims_stock_transactions', 'idx_txn_comp_prod_created'],
            ['wims_handling_units', 'idx_hu_comp_barcode'],
            ['wims_handling_units', 'idx_hu_comp_status'],
            ['wims_rack_inspections', 'idx_insp_comp_due_status'],
        ];

        foreach ($indexes as [$table, $indexName]) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $existing = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])->getResultArray();
            if ($existing !== []) {
                $this->db->query("DROP INDEX `{$indexName}` ON `{$table}`");
            }
        }
    }
}
