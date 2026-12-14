<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsClientsAndSpaceTables extends Migration
{
    public function up(): void
    {
        // 1. wims_clients
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'contact_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'contact_email'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'contact_phone'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'billing_address' => ['type' => 'TEXT', 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_clients', true);

        // 2. wims_client_contracts
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'contract_no'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'start_date'       => ['type' => 'DATE'],
            'end_date'         => ['type' => 'DATE', 'null' => true],
            'billing_currency' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'INR'],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'contract_no']);
        $this->forge->addKey(['company_id', 'client_id', 'warehouse_id']);
        $this->forge->createTable('wims_client_contracts', true);

        // 3. wims_space_allocations
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'contract_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'scope_level'  => ['type' => 'VARCHAR', 'constraint' => 24],
            'scope_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'area_sqm'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'pallets_cap'  => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'volume_cbm'   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'weight_kg'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'valid_from'   => ['type' => 'DATE'],
            'valid_to'     => ['type' => 'DATE'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'scope_level', 'scope_id']);
        $this->forge->addKey(['company_id', 'client_id']);
        $this->forge->createTable('wims_space_allocations', true);

        // 4. wims_space_reservations
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'allocation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'area_sqm'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'pallets_qty'   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'volume_cbm'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'weight_kg'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'reserved_from' => ['type' => 'DATE'],
            'reserved_to'   => ['type' => 'DATE'],
            'reference_no'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_by'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'client_id', 'warehouse_id']);
        $this->forge->createTable('wims_space_reservations', true);

        // 5. wims_allocation_history (append-only)
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'allocation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'client_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'event_type'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'snapshot_json' => ['type' => 'TEXT'],
            'actor_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'allocation_id']);
        $this->forge->createTable('wims_allocation_history', true);

        // 6. wims_space_override_approvals
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'requesting_client_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'owner_client_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'allocation_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'requested_by'         => ['type' => 'BIGINT', 'unsigned' => true],
            'approved_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'reason'               => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'expires_at'           => ['type' => 'DATETIME'],
            'approved_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'allocation_id']);
        $this->forge->createTable('wims_space_override_approvals', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_space_override_approvals', true);
        $this->forge->dropTable('wims_allocation_history', true);
        $this->forge->dropTable('wims_space_reservations', true);
        $this->forge->dropTable('wims_space_allocations', true);
        $this->forge->dropTable('wims_client_contracts', true);
        $this->forge->dropTable('wims_clients', true);
    }
}

