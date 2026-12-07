<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsTables extends Migration
{
    public function up()
    {
        // 1. wims_warehouses
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_code'         => ['type' => 'VARCHAR', 'constraint' => 32],
            'warehouse_name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'region'                 => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'cluster'                => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'account_name'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address'                => ['type' => 'TEXT', 'null' => true],
            'length_m'               => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 60.00],
            'width_m'                => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 40.00],
            'height_m'               => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 12.00],
            'total_capacity_pallets' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'status'                 => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'             => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('warehouse_code');
        $this->forge->createTable('wims_warehouses', true);

        // 2. wims_zones
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'zone_code'    => ['type' => 'VARCHAR', 'constraint' => 16],
            'zone_name'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'zone_type'    => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'Ambient'],
            'color_hex'    => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => '#3699FF'],
            'status'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('warehouse_id');
        $this->forge->createTable('wims_zones', true);

        // 3. wims_racks
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'zone_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'aisle_code'        => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'A01'],
            'rack_row'          => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'RR01'],
            'rack_code'         => ['type' => 'VARCHAR', 'constraint' => 32],
            'rack_name'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'rack_type'         => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'Selective'],
            'bays_count'        => ['type' => 'INT', 'constraint' => 11, 'default' => 4],
            'levels_count'      => ['type' => 'INT', 'constraint' => 11, 'default' => 3],
            'positions_per_bay' => ['type' => 'INT', 'constraint' => 11, 'default' => 2],
            'max_load_kg'       => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 5000.00],
            'pos_x'             => ['type' => 'INT', 'constraint' => 11, 'default' => 40],
            'pos_y'             => ['type' => 'INT', 'constraint' => 11, 'default' => 40],
            'width_px'          => ['type' => 'INT', 'constraint' => 11, 'default' => 180],
            'height_px'         => ['type' => 'INT', 'constraint' => 11, 'default' => 56],
            'orientation'       => ['type' => 'VARCHAR', 'constraint' => 4, 'default' => 'H'],
            'safety_status'     => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Safe'],
            'status'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['warehouse_id', 'zone_id']);
        $this->forge->createTable('wims_racks', true);

        // 4. wims_positions
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'zone_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rack_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bay_no'          => ['type' => 'INT', 'constraint' => 11],
            'level_no'        => ['type' => 'INT', 'constraint' => 11],
            'position_no'     => ['type' => 'INT', 'constraint' => 11],
            'location_code'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'qr_token'        => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'max_weight_kg'   => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 1000.00],
            'max_qty'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 100.00],
            'position_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Empty'],
            'assigned_client' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'block_reason'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('location_code');
        $this->forge->addKey(['warehouse_id', 'rack_id']);
        $this->forge->createTable('wims_positions', true);

        // 5. wims_products
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sku'             => ['type' => 'VARCHAR', 'constraint' => 64],
            'gtin'            => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'product_name'    => ['type' => 'VARCHAR', 'constraint' => 200],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'uom'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PCS'],
            'weight_kg'       => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 1.00],
            'is_fragile'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_hazardous'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'requires_expiry' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'min_stock_alert' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 10.00],
            'client_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'handling_notes'  => ['type' => 'TEXT', 'null' => true],
            'status'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->createTable('wims_products', true);

        // 6. wims_inventory_balances
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'position_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'batch_no'     => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'DEFAULT'],
            'expiry_date'  => ['type' => 'DATE', 'null' => true],
            'qty_on_hand'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'qty_reserved' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'client_name'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['warehouse_id', 'position_id', 'product_id']);
        $this->forge->createTable('wims_inventory_balances', true);

        // 7. wims_stock_transactions
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'txn_type'          => ['type' => 'VARCHAR', 'constraint' => 24],
            'reference_no'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'product_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'from_position_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'to_position_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'batch_no'          => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'expiry_date'       => ['type' => 'DATE', 'null' => true],
            'qty'               => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'client_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'remarks'           => ['type' => 'TEXT', 'null' => true],
            'performed_by'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'performed_by_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['warehouse_id', 'txn_type']);
        $this->forge->createTable('wims_stock_transactions', true);

        // 8. wims_rack_inspections
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'warehouse_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rack_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'position_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'inspection_date'   => ['type' => 'DATE'],
            'inspector_id'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'inspector_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'severity'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Medium'],
            'finding_title'     => ['type' => 'VARCHAR', 'constraint' => 200],
            'finding_details'   => ['type' => 'TEXT', 'null' => true],
            'action_taken'      => ['type' => 'TEXT', 'null' => true],
            'photo_path'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'inspection_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Open'],
            'blocks_location'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'cleared_by'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'cleared_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['warehouse_id', 'rack_id', 'inspection_status']);
        $this->forge->createTable('wims_rack_inspections', true);
    }

    public function down()
    {
        $this->forge->dropTable('wims_rack_inspections', true);
        $this->forge->dropTable('wims_stock_transactions', true);
        $this->forge->dropTable('wims_inventory_balances', true);
        $this->forge->dropTable('wims_products', true);
        $this->forge->dropTable('wims_positions', true);
        $this->forge->dropTable('wims_racks', true);
        $this->forge->dropTable('wims_zones', true);
        $this->forge->dropTable('wims_warehouses', true);
    }
}

