<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsHandlingUnitTables extends Migration
{
    public function up(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // Extend wims_companies with optional GS1 company prefix for SSCC-18 generation
        if ($this->db->tableExists('wims_companies') && !$this->db->fieldExists('gs1_company_prefix', 'wims_companies')) {
            $this->forge->addColumn('wims_companies', [
                'gs1_company_prefix' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'null'       => true,
                    'after'      => 'name',
                ],
            ]);
        }

        // 1. wims_hu_types
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'                => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'default_tare_weight' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'default_max_weight'  => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'default_max_volume'  => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'is_system'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_hu_types', true);

        // Seed the 10 standard HU types
        $huTypes = [
            ['carton', 'Carton', 'Standard corrugated carton', 0.5000, 30.0000, 0.1200],
            ['box', 'Box', 'Rigid storage or shipping box', 0.4000, 25.0000, 0.1000],
            ['bag', 'Bag', 'Flexible sack or polybag', 0.1000, 20.0000, 0.0800],
            ['pallet', 'Pallet', 'Standard warehouse pallet', 22.0000, 1200.0000, 1.8000],
            ['container', 'Container', 'Intermodal or bulk bin container', 150.0000, 5000.0000, 15.0000],
            ['crate', 'Crate', 'Wooden or heavy-duty protective crate', 18.0000, 800.0000, 1.2000],
            ['bundle', 'Bundle', 'Strapped or shrink-wrapped bundle', 0.3000, 100.0000, 0.4000],
            ['trolley', 'Trolley', 'Wheeled picking or staging trolley', 25.0000, 400.0000, 1.0000],
            ['luggage_item', 'Luggage Item', 'Individual passenger or airport luggage', 1.0000, 35.0000, 0.1500],
            ['custom', 'Custom', 'Custom handling unit type', 0.0000, 0.0000, 0.0000],
        ];
        foreach ($huTypes as [$code, $name, $desc, $tare, $maxW, $maxV]) {
            $exists = $this->db->table('wims_hu_types')->where('company_id', 0)->where('code', $code)->get()->getRowArray();
            if (!$exists) {
                $this->db->table('wims_hu_types')->insert([
                    'company_id'          => 0,
                    'code'                => $code,
                    'name'                => $name,
                    'description'         => $desc,
                    'default_tare_weight' => $tare,
                    'default_max_weight'  => $maxW,
                    'default_max_volume'  => $maxV,
                    'is_system'           => 1,
                    'status'              => 'active',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }
        }

        // 2. wims_handling_units
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'hu_type_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'hu_no'               => ['type' => 'VARCHAR', 'constraint' => 64],
            'sscc'                => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'parent_hu_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'current_position_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'client_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'created'],
            'gross_weight'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'tare_weight'         => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'net_weight'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'volume_cbm'          => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'barcode_value'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'qr_value'            => ['type' => 'VARCHAR', 'constraint' => 255],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'created_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'hu_no']);
        $this->forge->addUniqueKey('sscc');
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->addKey('parent_hu_id');
        $this->forge->addKey('current_position_id');
        $this->forge->addKey('status');
        $this->forge->createTable('wims_handling_units', true);

        // 3. wims_hu_contents (each child item keeps its own item_ref)
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'handling_unit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'item_ref'         => ['type' => 'VARCHAR', 'constraint' => 64],
            'product_id'       => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'batch_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'serial_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'qty'              => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '1.0000'],
            'uom'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'EA'],
            'weight'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'volume'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'active'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'item_ref']);
        $this->forge->addKey('handling_unit_id');
        $this->forge->addKey('product_id');
        $this->forge->addKey('batch_id');
        $this->forge->createTable('wims_hu_contents', true);

        // 4. wims_hu_movements (append-only)
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'handling_unit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'event_type'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'from_position_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'to_position_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'from_parent_hu_id'=> ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'to_parent_hu_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'from_status'      => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'to_status'        => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'scan_code'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'reference_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'performed_by'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'handling_unit_id']);
        $this->forge->addKey('event_type');
        $this->forge->addKey('created_at');
        $this->forge->createTable('wims_hu_movements', true);

        // 5. wims_label_templates
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'target_type'    => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'handling_unit'],
            'barcode_format' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'code128'],
            'width_mm'       => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => '100.00'],
            'height_mm'      => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => '150.00'],
            'template_body'  => ['type' => 'TEXT'],
            'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_label_templates', true);

        $templates = [
            ['HU-CODE128', 'HU Standard Code 128', 'code128', 1, '<div class="hu-label"><strong>{{hu_no}}</strong><div>{{hu_type}} &bull; {{status}}</div><div>{{barcode_svg}}</div><div>Loc: {{location_code}}</div></div>'],
            ['HU-GS1-128', 'HU GS1-128 SSCC Label', 'gs1_128', 0, '<div class="hu-label"><strong>(00) {{sscc}}</strong><div>HU: {{hu_no}} &bull; {{status}}</div><div>{{barcode_svg}}</div><div>Loc: {{location_code}}</div></div>'],
            ['HU-QR', 'HU QR Tracking Label', 'qr', 0, '<div class="hu-label"><strong>{{hu_no}}</strong><div>{{qr_svg}}</div><div>SSCC: {{sscc}} | Loc: {{location_code}}</div></div>'],
        ];
        foreach ($templates as [$tCode, $tName, $fmt, $isDef, $body]) {
            $exists = $this->db->table('wims_label_templates')->where('company_id', 0)->where('code', $tCode)->get()->getRowArray();
            if (!$exists) {
                $this->db->table('wims_label_templates')->insert([
                    'company_id'     => 0,
                    'code'           => $tCode,
                    'name'           => $tName,
                    'target_type'    => 'handling_unit',
                    'barcode_format' => $fmt,
                    'width_mm'       => 100.00,
                    'height_mm'      => 150.00,
                    'template_body'  => $body,
                    'is_default'     => $isDef,
                    'status'         => 'active',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }

        // 6. wims_label_print_jobs
        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'template_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'handling_unit_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'barcode_format'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'barcode_value'    => ['type' => 'VARCHAR', 'constraint' => 128],
            'copies'           => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'rendered_svg'     => ['type' => 'MEDIUMTEXT', 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'queued'],
            'printed_by'       => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'printed_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'handling_unit_id']);
        $this->forge->createTable('wims_label_print_jobs', true);

        // 7. wims_packaging_materials
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'hu_type_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'uom'           => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'EA'],
            'qty_on_hand'   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'reorder_level' => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_packaging_materials', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_packaging_materials', true);
        $this->forge->dropTable('wims_label_print_jobs', true);
        $this->forge->dropTable('wims_label_templates', true);
        $this->forge->dropTable('wims_hu_movements', true);
        $this->forge->dropTable('wims_hu_contents', true);
        $this->forge->dropTable('wims_handling_units', true);
        $this->forge->dropTable('wims_hu_types', true);

        if ($this->db->tableExists('wims_companies') && $this->db->fieldExists('gs1_company_prefix', 'wims_companies')) {
            $this->forge->dropColumn('wims_companies', 'gs1_company_prefix');
        }
    }
}
