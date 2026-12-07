<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsWarehouseMasterTables extends Migration
{
    public function up(): void
    {
        // 1. wims_warehouse_categories
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_default'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_warehouse_categories', true);

        // 2. wims_warehouses (create or extend with required fields)
        if (!$this->db->tableExists('wims_warehouses')) {
            $this->forge->addField([
                'id'                     => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'             => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'category_id'            => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'warehouse_code'         => ['type' => 'VARCHAR', 'constraint' => 32],
                'warehouse_name'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'ownership_type'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'owned'],
                'address'                => ['type' => 'TEXT', 'null' => true],
                'gps_lat'                => ['type' => 'DECIMAL', 'constraint' => '11,7', 'null' => true],
                'gps_lng'                => ['type' => 'DECIMAL', 'constraint' => '11,7', 'null' => true],
                'manager_name'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'contact_phone'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'contact_email'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'operating_hours'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'total_capacity_pallets' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'status'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_by'             => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['company_id', 'warehouse_code']);
            $this->forge->createTable('wims_warehouses', true);
        } else {
            $cols = [
                'company_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'category_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'ownership_type'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'owned'],
                'gps_lat'         => ['type' => 'DECIMAL', 'constraint' => '11,7', 'null' => true],
                'gps_lng'         => ['type' => 'DECIMAL', 'constraint' => '11,7', 'null' => true],
                'manager_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'contact_phone'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'contact_email'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'operating_hours' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            ];
            foreach ($cols as $name => $def) {
                if (!$this->db->fieldExists($name, 'wims_warehouses')) {
                    $this->forge->addColumn('wims_warehouses', [$name => $def]);
                }
            }
        }

        // 3. wims_warehouse_measurements
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'length_val'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'width_val'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'height_val'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'length_unit'         => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'm'],
            'total_floor_area'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'usable_storage_area' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'non_storage_area'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'area_unit'           => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'sq m'],
            'storage_volume'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'volume_unit'         => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'cu m'],
            'updated_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_warehouse_measurements', true);

        // 4. wims_warehouse_load_limits (never assume engineering values; all nullable until approved)
        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'floor_limit_kg_sqm' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'rack_limit_kg'      => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'bay_limit_kg'       => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'level_limit_kg'     => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'position_limit_kg'  => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'pallet_limit_kg'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'null' => true],
            'approved_by_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'approval_reference' => ['type' => 'VARCHAR', 'constraint' => 120],
            'approved_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_by'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_warehouse_load_limits', true);

        // 5. wims_files (reference table for uploaded files)
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'disk_path'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'mime_type'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_bytes'    => ['type' => 'BIGINT', 'unsigned' => true],
            'uploaded_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('company_id');
        $this->forge->createTable('wims_files', true);

        // 6. wims_warehouse_documents
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'file_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'doc_type'     => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'engineering'],
            'title'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'notes'        => ['type' => 'TEXT', 'null' => true],
            'uploaded_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_warehouse_documents', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_warehouse_documents', true);
        $this->forge->dropTable('wims_files', true);
        $this->forge->dropTable('wims_warehouse_load_limits', true);
        $this->forge->dropTable('wims_warehouse_measurements', true);
        $this->forge->dropTable('wims_warehouse_categories', true);
    }
}

