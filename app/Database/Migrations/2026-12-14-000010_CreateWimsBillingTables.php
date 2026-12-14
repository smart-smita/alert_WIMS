<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsBillingTables extends Migration
{
    public function up(): void
    {
        // 1. wims_rate_cards
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'currency'   => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'USD'],
            'valid_from' => ['type' => 'DATE', 'null' => true],
            'valid_to'   => ['type' => 'DATE', 'null' => true],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_rate_cards', true);

        // 2. wims_rate_card_lines
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'rate_card_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'charge_type'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'basis'          => ['type' => 'VARCHAR', 'constraint' => 32],
            'rate_amount'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'minimum_charge' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'rate_card_id']);
        $this->forge->createTable('wims_rate_card_lines', true);

        // 3. wims_utilization_snapshots
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'snapshot_date'  => ['type' => 'DATE'],
            'area_sq_ft'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'area_sq_m'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'pallets_used'   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'positions_used' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'volume_cbm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'warehouse_id', 'client_id', 'snapshot_date']);
        $this->forge->createTable('wims_utilization_snapshots', true);

        // 4. wims_service_transactions
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'service_date'   => ['type' => 'DATE'],
            'charge_type'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'basis'          => ['type' => 'VARCHAR', 'constraint' => 32],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 200],
            'qty'            => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '1.0000'],
            'unit_rate'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'invoice_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'unbilled'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'client_id', 'service_date']);
        $this->forge->addKey('invoice_id');
        $this->forge->createTable('wims_service_transactions', true);

        // 5. wims_taxes (company-configured tax rules, never hardcoded)
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'rate_percent' => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => '0.0000'],
            'is_compound'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_taxes', true);

        // 6. wims_invoices
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'invoice_no'   => ['type' => 'VARCHAR', 'constraint' => 48],
            'period_start' => ['type' => 'DATE'],
            'period_end'   => ['type' => 'DATE'],
            'subtotal'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'tax_total'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'grand_total'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'paid_amount'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'balance_due'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'draft'],
            'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'reviewed_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'approved_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'issued_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'invoice_no']);
        $this->forge->addKey(['company_id', 'client_id', 'status']);
        $this->forge->createTable('wims_invoices', true);

        // 7. wims_invoice_lines
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'invoice_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'line_type'   => ['type' => 'VARCHAR', 'constraint' => 32],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'basis'       => ['type' => 'VARCHAR', 'constraint' => 32],
            'qty'         => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '1.0000'],
            'unit_rate'   => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'amount'      => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'tax_rate'    => ['type' => 'DECIMAL', 'constraint' => '8,4', 'default' => '0.0000'],
            'tax_amount'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'line_total'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'invoice_id']);
        $this->forge->createTable('wims_invoice_lines', true);

        // 8. wims_payments
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'invoice_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'payment_no'   => ['type' => 'VARCHAR', 'constraint' => 48],
            'payment_date' => ['type' => 'DATE'],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '18,2'],
            'method'       => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'bank_transfer'],
            'reference_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'recorded_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'payment_no']);
        $this->forge->addKey(['company_id', 'invoice_id']);
        $this->forge->createTable('wims_payments', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_payments', true);
        $this->forge->dropTable('wims_invoice_lines', true);
        $this->forge->dropTable('wims_invoices', true);
        $this->forge->dropTable('wims_taxes', true);
        $this->forge->dropTable('wims_service_transactions', true);
        $this->forge->dropTable('wims_utilization_snapshots', true);
        $this->forge->dropTable('wims_rate_card_lines', true);
        $this->forge->dropTable('wims_rate_cards', true);
    }
}
