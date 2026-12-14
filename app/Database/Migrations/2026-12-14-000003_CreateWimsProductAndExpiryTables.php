<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsProductAndExpiryTables extends Migration
{
    public function up(): void
    {
        // 1. wims_product_categories
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_product_categories', true);

        // 2. wims_products
        if (!$this->db->tableExists('wims_products')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'client_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
                'category_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'sku'           => ['type' => 'VARCHAR', 'constraint' => 64],
                'barcode'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'gtin'          => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'product_name'  => ['type' => 'VARCHAR', 'constraint' => 200],
                'uom'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PCS'],
                'length_cm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'width_cm'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'height_cm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'weight_kg'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1],
                'image_file_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['company_id', 'client_id', 'sku']);
            $this->forge->createTable('wims_products', true);
        } else {
            $cols = [
                'company_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'client_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
                'category_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'barcode'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'length_cm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'width_cm'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'height_cm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
                'image_file_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ];
            foreach ($cols as $name => $def) {
                if (!$this->db->fieldExists($name, 'wims_products')) {
                    $this->forge->addColumn('wims_products', [$name => $def]);
                }
            }
        }

        // 3. wims_product_handling_rules
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'is_perishable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_fragile'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_glass'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'shock_sensitive'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'moisture_sensitive'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'temp_sensitive'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'temp_min_c'          => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'temp_max_c'          => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'keep_upright'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'do_not_stack'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'max_stack_qty'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'is_hazardous'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_high_value'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_serialised'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_batch_controlled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'pick_rule'           => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'FEFO'],
            'min_shelf_life_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'product_id']);
        $this->forge->createTable('wims_product_handling_rules', true);

        // 4. wims_planned_slots
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'priority'     => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'product_id', 'warehouse_id']);
        $this->forge->createTable('wims_planned_slots', true);

        // 5. wims_product_batches
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_no'             => ['type' => 'VARCHAR', 'constraint' => 64],
            'mfg_date'             => ['type' => 'DATE', 'null' => true],
            'expiry_date'          => ['type' => 'DATE', 'null' => true],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'active'],
            'last_notified_colour' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'quarantined_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'product_id', 'batch_no']);
        $this->forge->createTable('wims_product_batches', true);

        // 6. wims_serial_numbers
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'serial_no'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'position_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'in_stock'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'product_id', 'serial_no']);
        $this->forge->createTable('wims_serial_numbers', true);

        // 7. wims_expiry_thresholds
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'scope_type'  => ['type' => 'VARCHAR', 'constraint' => 20],
            'scope_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'yellow_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 30],
            'orange_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 15],
            'red_days'    => ['type' => 'INT', 'constraint' => 11, 'default' => 7],
            'updated_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'scope_type', 'scope_id']);
        $this->forge->createTable('wims_expiry_thresholds', true);

        // 8. wims_expired_stock_exceptions
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'requested_by' => ['type' => 'BIGINT', 'unsigned' => true],
            'approved_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'approved'],
            'expires_at'   => ['type' => 'DATETIME'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'batch_id']);
        $this->forge->createTable('wims_expired_stock_exceptions', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_expired_stock_exceptions', true);
        $this->forge->dropTable('wims_expiry_thresholds', true);
        $this->forge->dropTable('wims_serial_numbers', true);
        $this->forge->dropTable('wims_product_batches', true);
        $this->forge->dropTable('wims_planned_slots', true);
        $this->forge->dropTable('wims_product_handling_rules', true);
        $this->forge->dropTable('wims_product_categories', true);
    }
}

