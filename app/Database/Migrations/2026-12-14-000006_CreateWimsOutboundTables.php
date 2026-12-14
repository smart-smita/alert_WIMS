<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsOutboundTables extends Migration
{
    public function up(): void
    {
        // 1. wims_dispatch_orders
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'order_no'            => ['type' => 'VARCHAR', 'constraint' => 64],
            'customer_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'destination_address' => ['type' => 'TEXT', 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'draft'],
            'created_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'order_no']);
        $this->forge->createTable('wims_dispatch_orders', true);

        // 2. wims_dispatch_items
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_order_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'requested_qty'     => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'allocated_qty'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'picked_qty'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'packed_qty'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'dispatched_qty'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'dispatch_order_id']);
        $this->forge->createTable('wims_dispatch_items', true);

        // 3. wims_pick_lists
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_order_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'pick_list_no'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'staging_position_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'assigned_to'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'pick_list_no']);
        $this->forge->createTable('wims_pick_lists', true);

        // 4. wims_pick_lines
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'pick_list_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_item_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'from_position_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'target_qty'       => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'picked_qty'       => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'short_qty'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'txn_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'picked_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'pick_list_id']);
        $this->forge->createTable('wims_pick_lines', true);

        // 5. wims_packages
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_order_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'package_no'           => ['type' => 'VARCHAR', 'constraint' => 64],
            'packaging_product_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'weight_kg'            => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'not_shipped'],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'package_no']);
        $this->forge->createTable('wims_packages', true);

        // 6. wims_package_lines
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'package_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_item_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'qty'              => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'package_id']);
        $this->forge->createTable('wims_package_lines', true);

        // 7. wims_vehicle_loads
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_order_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'vehicle_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'driver_name'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'dock_door'         => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'loaded'],
            'loaded_by'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'loaded_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'dispatch_order_id']);
        $this->forge->createTable('wims_vehicle_loads', true);

        // 8. wims_gate_out_logs
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'dispatch_order_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'vehicle_load_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'vehicle_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'gate_pass_no'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'dispatched_by'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'gate_out_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'gate_pass_no']);
        $this->forge->createTable('wims_gate_out_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_gate_out_logs', true);
        $this->forge->dropTable('wims_vehicle_loads', true);
        $this->forge->dropTable('wims_package_lines', true);
        $this->forge->dropTable('wims_packages', true);
        $this->forge->dropTable('wims_pick_lines', true);
        $this->forge->dropTable('wims_pick_lists', true);
        $this->forge->dropTable('wims_dispatch_items', true);
        $this->forge->dropTable('wims_dispatch_orders', true);
    }
}
