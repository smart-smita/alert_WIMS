<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsLocationHierarchyTables extends Migration
{
    public function up(): void
    {
        // 1. wims_rack_types
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_rack_types', true);

        // 2. wims_zones
        if (!$this->db->tableExists('wims_zones')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
                'zone_code'    => ['type' => 'VARCHAR', 'constraint' => 16],
                'zone_name'    => ['type' => 'VARCHAR', 'constraint' => 100],
                'zone_type'    => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'Ambient'],
                'color_hex'    => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => '#3699FF'],
                'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['company_id', 'warehouse_id', 'zone_code']);
            $this->forge->createTable('wims_zones', true);
        } else {
            if (!$this->db->fieldExists('company_id', 'wims_zones')) {
                $this->forge->addColumn('wims_zones', ['company_id' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1]]);
            }
            if (!$this->db->fieldExists('updated_at', 'wims_zones')) {
                $this->forge->addColumn('wims_zones', ['updated_at' => ['type' => 'DATETIME', 'null' => true]]);
            }
        }

        // 3. wims_aisles
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'zone_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'aisle_code'   => ['type' => 'VARCHAR', 'constraint' => 16],
            'aisle_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'zone_id', 'aisle_code']);
        $this->forge->createTable('wims_aisles', true);

        // 4. wims_rack_rows
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'zone_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'aisle_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'row_code'     => ['type' => 'VARCHAR', 'constraint' => 16],
            'row_name'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'aisle_id', 'row_code']);
        $this->forge->createTable('wims_rack_rows', true);

        // 5. wims_racks
        if (!$this->db->tableExists('wims_racks')) {
            $this->forge->addField([
                'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
                'zone_id'              => ['type' => 'BIGINT', 'unsigned' => true],
                'aisle_id'             => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_row_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_type_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'aisle_code'           => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'A01'],
                'rack_row'             => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'RR01'],
                'rack_code'            => ['type' => 'VARCHAR', 'constraint' => 32],
                'rack_name'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'rack_type'            => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'selective'],
                'bays_count'           => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'levels_count'         => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'positions_per_bay'    => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'max_load_kg'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 5000],
                'pos_x'                => ['type' => 'INT', 'constraint' => 11, 'default' => 40],
                'pos_y'                => ['type' => 'INT', 'constraint' => 11, 'default' => 40],
                'width_px'             => ['type' => 'INT', 'constraint' => 11, 'default' => 180],
                'height_px'            => ['type' => 'INT', 'constraint' => 11, 'default' => 56],
                'orientation'          => ['type' => 'VARCHAR', 'constraint' => 4, 'default' => 'H'],
                'last_inspection_date' => ['type' => 'DATE', 'null' => true],
                'next_inspection_date' => ['type' => 'DATE', 'null' => true],
                'inspection_status'    => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'valid'],
                'safety_status'        => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Safe'],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['company_id', 'warehouse_id', 'zone_id']);
            $this->forge->createTable('wims_racks', true);
        } else {
            $cols = [
                'company_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'aisle_id'             => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_row_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_type_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'last_inspection_date' => ['type' => 'DATE', 'null' => true],
                'next_inspection_date' => ['type' => 'DATE', 'null' => true],
                'inspection_status'    => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'valid'],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ];
            foreach ($cols as $name => $def) {
                if (!$this->db->fieldExists($name, 'wims_racks')) {
                    $this->forge->addColumn('wims_racks', [$name => $def]);
                }
            }
        }

        // 6. wims_bays
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'bay_no'        => ['type' => 'INT', 'constraint' => 11],
            'bay_code'      => ['type' => 'VARCHAR', 'constraint' => 16],
            'max_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'rack_id', 'bay_no']);
        $this->forge->createTable('wims_bays', true);

        // 7. wims_levels
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'bay_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'level_no'      => ['type' => 'INT', 'constraint' => 11],
            'level_code'    => ['type' => 'VARCHAR', 'constraint' => 16],
            'max_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 0],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'bay_id', 'level_no']);
        $this->forge->createTable('wims_levels', true);

        // 8. wims_positions
        if (!$this->db->tableExists('wims_positions')) {
            $this->forge->addField([
                'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'            => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'warehouse_id'          => ['type' => 'BIGINT', 'unsigned' => true],
                'zone_id'               => ['type' => 'BIGINT', 'unsigned' => true],
                'aisle_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_row_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_id'               => ['type' => 'BIGINT', 'unsigned' => true],
                'bay_id'                => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'level_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'bay_no'                => ['type' => 'INT', 'constraint' => 11],
                'level_no'              => ['type' => 'INT', 'constraint' => 11],
                'position_no'           => ['type' => 'INT', 'constraint' => 11],
                'location_code'         => ['type' => 'VARCHAR', 'constraint' => 100],
                'length_cm'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 120],
                'width_cm'              => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 100],
                'height_cm'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 150],
                'max_weight_kg'         => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1000],
                'max_volume_cbm'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1.8],
                'max_qty'               => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 100],
                'storage_type'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'pallet'],
                'temp_min_c'            => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'temp_max_c'            => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'humidity_min_pct'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'humidity_max_pct'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'allowed_categories'    => ['type' => 'TEXT', 'null' => true],
                'client_restriction_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'occupancy_status'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'empty'],
                'position_status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Empty'],
                'barcode_value'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'qr_value'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'qr_token'              => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'block_reason'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['company_id', 'location_code']);
            $this->forge->addKey(['company_id', 'warehouse_id', 'rack_id']);
            $this->forge->createTable('wims_positions', true);
        } else {
            $cols = [
                'company_id'            => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'aisle_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'rack_row_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'bay_id'                => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'level_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'length_cm'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 120],
                'width_cm'              => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 100],
                'height_cm'             => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 150],
                'max_volume_cbm'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => 1.8],
                'storage_type'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'pallet'],
                'temp_min_c'            => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'temp_max_c'            => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'humidity_min_pct'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'humidity_max_pct'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
                'allowed_categories'    => ['type' => 'TEXT', 'null' => true],
                'client_restriction_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'occupancy_status'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'empty'],
                'barcode_value'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'qr_value'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            ];
            foreach ($cols as $name => $def) {
                if (!$this->db->fieldExists($name, 'wims_positions')) {
                    $this->forge->addColumn('wims_positions', [$name => $def]);
                }
            }
        }

        // 9. View: wims_position_path
        $this->db->query('DROP VIEW IF EXISTS wims_position_path');
        $this->db->query("
            CREATE VIEW wims_position_path AS
            SELECT
                p.id AS position_id,
                p.company_id,
                p.location_code,
                p.occupancy_status,
                p.position_status,
                p.barcode_value,
                p.qr_value,
                w.id AS warehouse_id,
                w.warehouse_code,
                w.warehouse_name,
                z.id AS zone_id,
                z.zone_code,
                z.zone_name,
                a.id AS aisle_id,
                a.aisle_code,
                a.aisle_name,
                rr.id AS rack_row_id,
                rr.row_code,
                rr.row_name,
                r.id AS rack_id,
                r.rack_code,
                r.rack_name,
                r.inspection_status,
                p.bay_id,
                p.bay_no,
                p.level_id,
                p.level_no,
                p.position_no
            FROM wims_positions p
            LEFT JOIN wims_warehouses w ON w.id = p.warehouse_id
            LEFT JOIN wims_zones z ON z.id = p.zone_id
            LEFT JOIN wims_aisles a ON a.id = p.aisle_id
            LEFT JOIN wims_rack_rows rr ON rr.id = p.rack_row_id
            LEFT JOIN wims_racks r ON r.id = p.rack_id
        ");
    }

    public function down(): void
    {
        $this->db->query('DROP VIEW IF EXISTS wims_position_path');
        $this->forge->dropTable('wims_levels', true);
        $this->forge->dropTable('wims_bays', true);
        $this->forge->dropTable('wims_rack_rows', true);
        $this->forge->dropTable('wims_aisles', true);
        $this->forge->dropTable('wims_rack_types', true);
    }
}

