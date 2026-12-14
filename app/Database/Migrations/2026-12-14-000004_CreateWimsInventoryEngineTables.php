<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsInventoryEngineTables extends Migration
{
    public function up(): void
    {
        // 1. wims_inventory_balances
        $this->db->query('DROP TABLE IF EXISTS wims_inventory_balances');
        $this->db->query("
            CREATE TABLE wims_inventory_balances (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                company_id BIGINT UNSIGNED NOT NULL,
                warehouse_id BIGINT UNSIGNED NOT NULL,
                client_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                position_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                batch_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                hu_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                status VARCHAR(24) NOT NULL DEFAULT 'available',
                qty_on_hand DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                qty_reserved DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                updated_at DATETIME NULL,
                UNIQUE KEY uq_wims_stock (company_id, position_id, client_id, product_id, batch_id, hu_id, status),
                KEY ix_wims_bal_wh (company_id, warehouse_id),
                CONSTRAINT chk_wims_qty CHECK (qty_on_hand >= 0 AND qty_reserved >= 0 AND qty_reserved <= qty_on_hand)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 2. wims_stock_transactions (append-only)
        $this->db->query('DROP TABLE IF EXISTS wims_stock_transactions');
        $this->db->query("
            CREATE TABLE wims_stock_transactions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                company_id BIGINT UNSIGNED NOT NULL,
                warehouse_id BIGINT UNSIGNED NOT NULL,
                idempotency_key VARCHAR(64) NOT NULL,
                txn_type VARCHAR(24) NOT NULL,
                reverses_txn_id BIGINT UNSIGNED NULL,
                client_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                product_id BIGINT UNSIGNED NOT NULL,
                batch_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                hu_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
                from_position_id BIGINT UNSIGNED NULL,
                to_position_id BIGINT UNSIGNED NULL,
                qty DECIMAL(18,4) NOT NULL,
                status_before VARCHAR(24) NULL,
                status_after VARCHAR(24) NULL,
                reference_no VARCHAR(64) NULL,
                reason VARCHAR(255) NULL,
                user_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_wims_idem (company_id, idempotency_key),
                KEY ix_wims_txn_wh (company_id, warehouse_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. wims_stock_reservations
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'position_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'       => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'qty'            => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'order'],
            'reference_id'   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'active'],
            'created_by'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'status']);
        $this->forge->createTable('wims_stock_reservations', true);

        // 4. wims_capacity_rollups
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'used_weight_kg'  => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'used_volume_cbm' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'used_pallets'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'position_id']);
        $this->forge->createTable('wims_capacity_rollups', true);

        // 5. wims_adjustment_reasons
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'code'              => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 120],
            'requires_approval' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_adjustment_reasons', true);

        // 6. wims_adjustment_requests
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'position_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'product_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'reason_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'qty_delta'    => ['type' => 'DECIMAL', 'constraint' => '18,4'],
            'reason_notes' => ['type' => 'VARCHAR', 'constraint' => 255],
            'requested_by' => ['type' => 'BIGINT', 'unsigned' => true],
            'approved_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'txn_id'       => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'approved_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'status']);
        $this->forge->createTable('wims_adjustment_requests', true);

        // 7. wims_counts
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'count_type'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'cycle'],
            'reference_no' => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'approved_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_counts', true);

        // 8. wims_count_lines
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'count_id'              => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'             => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'product_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'batch_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'system_qty'            => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'counted_qty'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'variance_qty'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'adjustment_request_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'count_id']);
        $this->forge->createTable('wims_count_lines', true);

        // 9. wims_approval_rules
        $this->forge->addField([
            'id'                       => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'               => ['type' => 'BIGINT', 'unsigned' => true],
            'rule_key'                 => ['type' => 'VARCHAR', 'constraint' => 64],
            'min_variance_qty'         => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'requires_second_approver' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'status'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'rule_key']);
        $this->forge->createTable('wims_approval_rules', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_approval_rules', true);
        $this->forge->dropTable('wims_count_lines', true);
        $this->forge->dropTable('wims_counts', true);
        $this->forge->dropTable('wims_adjustment_requests', true);
        $this->forge->dropTable('wims_adjustment_reasons', true);
        $this->forge->dropTable('wims_capacity_rollups', true);
        $this->forge->dropTable('wims_stock_reservations', true);
        $this->forge->dropTable('wims_stock_transactions', true);
        $this->forge->dropTable('wims_inventory_balances', true);
    }
}

