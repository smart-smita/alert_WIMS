<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsVisualWarehouseTables extends Migration
{
    public function up(): void
    {
        // 1. wims_layout_versions
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'version_number' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
            'author_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'published_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'published_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'status']);
        $this->forge->createTable('wims_layout_versions', true);

        // 2. wims_map_objects (metres internally; X=length, Y=up, Z=width, SW origin)
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'layout_version_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'object_type'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'ref_table'         => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'ref_id'            => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'label'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'x'                 => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'y'                 => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'z'                 => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'width'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1],
            'height'            => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1],
            'depth'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1],
            'rotation'          => ['type' => 'DECIMAL', 'constraint' => '10,4', 'default' => 0],
            'visible'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'layout_version_id']);
        $this->forge->createTable('wims_map_objects', true);

        // 3. wims_relocation_requests
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'layout_version_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'requested_by'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'reason'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_relocation_requests', true);

        // 4. wims_relocation_lines
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'relocation_request_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'               => ['type' => 'BIGINT', 'unsigned' => true],
            'from_position_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'to_position_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'product_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'qty'                   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'task_status'           => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'relocation_request_id']);
        $this->forge->createTable('wims_relocation_lines', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_relocation_lines', true);
        $this->forge->dropTable('wims_relocation_requests', true);
        $this->forge->dropTable('wims_map_objects', true);
        $this->forge->dropTable('wims_layout_versions', true);
    }
}

