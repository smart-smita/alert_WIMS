<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsTenancyAndSecurityTables extends Migration
{
    public function up(): void
    {
        // 1. wims_companies
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('wims_companies', true);

        // 2. wims_users (and extend Shield users / alert_users with company_id if present)
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'username'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'full_name'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'password_hash'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'api_token_hash' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'is_super_admin' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'last_login_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addUniqueKey('username');
        $this->forge->addKey('company_id');
        $this->forge->createTable('wims_users', true);

        if ($this->db->tableExists('users') && !$this->db->fieldExists('company_id', 'users')) {
            $this->forge->addColumn('users', [
                'company_id' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1, 'after' => 'id'],
            ]);
        }

        // 3. wims_roles
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 64],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'is_system'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_read_only' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_roles', true);

        // 4. wims_permissions
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'module'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'resource'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('wims_permissions', true);

        // 5. wims_role_permissions
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'role_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'permission_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id']);
        $this->forge->createTable('wims_role_permissions', true);

        // 6. wims_user_scopes
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'user_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'role_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'zone_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'client_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'user_id']);
        $this->forge->createTable('wims_user_scopes', true);

        // 7. wims_audit_logs (append-only)
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'user_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_id'   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'before_json' => ['type' => 'TEXT', 'null' => true],
            'after_json'  => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'request_id'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'created_at']);
        $this->forge->createTable('wims_audit_logs', true);

        // 8. wims_number_sequences
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'seq_key'       => ['type' => 'VARCHAR', 'constraint' => 64],
            'prefix'        => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => ''],
            'current_value' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'pad_length'    => ['type' => 'INT', 'constraint' => 11, 'default' => 6],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'seq_key']);
        $this->forge->createTable('wims_number_sequences', true);

        // 9. wims_settings
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'setting_key']);
        $this->forge->createTable('wims_settings', true);

        // 10. wims_units
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 24],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 80],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_units', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_units', true);
        $this->forge->dropTable('wims_settings', true);
        $this->forge->dropTable('wims_number_sequences', true);
        $this->forge->dropTable('wims_audit_logs', true);
        $this->forge->dropTable('wims_user_scopes', true);
        $this->forge->dropTable('wims_role_permissions', true);
        $this->forge->dropTable('wims_permissions', true);
        $this->forge->dropTable('wims_roles', true);
        $this->forge->dropTable('wims_users', true);
        $this->forge->dropTable('wims_companies', true);
    }
}

