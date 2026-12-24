<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAlertClientSiteMappingToWimsWarehouses extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('wims_warehouses')) {
            return;
        }

        $cols = [
            'alert_client_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'category_id'],
            'alert_location_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'alert_client_id'],
            'account_manager'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'manager_name'],
            'site_name'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'after' => 'account_manager'],
        ];

        foreach ($cols as $name => $def) {
            if (!$this->db->fieldExists($name, 'wims_warehouses')) {
                $this->forge->addColumn('wims_warehouses', [$name => $def]);
            }
        }
    }

    public function down(): void
    {
        if (!$this->db->tableExists('wims_warehouses')) {
            return;
        }
        foreach (['site_name', 'account_manager', 'alert_location_id', 'alert_client_id'] as $col) {
            if ($this->db->fieldExists($col, 'wims_warehouses')) {
                $this->forge->dropColumn('wims_warehouses', $col);
            }
        }
    }
}
