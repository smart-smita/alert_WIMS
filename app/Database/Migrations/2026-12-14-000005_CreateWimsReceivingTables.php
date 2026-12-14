<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsReceivingTables extends Migration
{
    public function up(): void
    {
        // 1. wims_expected_receipts
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'receipt_no'    => ['type' => 'VARCHAR', 'constraint' => 64],
            'supplier_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'expected_date' => ['type' => 'DATE', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'created_by'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'receipt_no']);
        $this->forge->createTable('wims_expected_receipts', true);

        // 2. wims_asn
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'expected_receipt_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'asn_no'              => ['type' => 'VARCHAR', 'constraint' => 64],
            'carrier_name'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'vehicle_no'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'eta_at'              => ['type' => 'DATETIME', 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'asn_no']);
        $this->forge->createTable('wims_asn', true);

        // 3. wims_gate_logs
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'expected_receipt_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'asn_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'direction'           => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'in'],
            'vehicle_no'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'driver_name'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'driver_phone'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'dock_door'           => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'gate_in_at'          => ['type' => 'DATETIME', 'null' => true],
            'gate_out_at'         => ['type' => 'DATETIME', 'null' => true],
            'logged_by'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_gate_logs', true);

        // 4. wims_goods_receipts
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'expected_receipt_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'gate_log_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'grn_no'              => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'unloading'],
            'received_by'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'grn_no']);
        $this->forge->createTable('wims_goods_receipts', true);

        // 5. wims_goods_receipt_items
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'goods_receipt_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'expected_qty'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'received_qty'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'accepted_qty'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'rejected_qty'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'batch_no'          => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'mfg_date'          => ['type' => 'DATE', 'null' => true],
            'expiry_date'       => ['type' => 'DATE', 'null' => true],
            'batch_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'inspection_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'inspection_notes'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'goods_receipt_id']);
        $this->forge->createTable('wims_goods_receipt_items', true);

        // 6. wims_putaway_tasks
        $this->forge->addField([
            'id'                      => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'              => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'goods_receipt_item_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'               => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'product_id'              => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'                => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'qty'                     => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'stock_status'            => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'available'],
            'recommended_position_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'actual_position_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'override_reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'                  => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'confirmed_by'            => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'confirmed_at'            => ['type' => 'DATETIME', 'null' => true],
            'txn_id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'status']);
        $this->forge->createTable('wims_putaway_tasks', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_putaway_tasks', true);
        $this->forge->dropTable('wims_goods_receipt_items', true);
        $this->forge->dropTable('wims_goods_receipts', true);
        $this->forge->dropTable('wims_gate_logs', true);
        $this->forge->dropTable('wims_asn', true);
        $this->forge->dropTable('wims_expected_receipts', true);
    }
}

