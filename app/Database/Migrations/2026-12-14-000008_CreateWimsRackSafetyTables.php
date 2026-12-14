<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsRackSafetyTables extends Migration
{
    public function up(): void
    {
        // Ensure wims_racks has qr_token for secure non-sensitive QR scanning
        if ($this->db->tableExists('wims_racks') && !$this->db->fieldExists('qr_token', 'wims_racks')) {
            $this->forge->addColumn('wims_racks', [
                'qr_token' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'after' => 'rack_code'],
            ]);
        }

        // 1. wims_inspection_templates
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'frequency_days' => ['type' => 'INT', 'unsigned' => true, 'default' => 30],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_inspection_templates', true);

        // 2. wims_inspection_questions
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'             => ['type' => 'BIGINT', 'unsigned' => true],
            'template_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'question_order'         => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'question_text'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'response_type'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pass_fail_na'],
            'default_severity'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Medium'],
            'requires_photo_on_fail' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_required'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'template_id']);
        $this->forge->createTable('wims_inspection_questions', true);

        // 3. wims_rack_inspections (extend prototype table safely if it already exists)
        if (!$this->db->tableExists('wims_rack_inspections')) {
            $this->forge->addField([
                'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'company_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1],
                'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
                'rack_id'              => ['type' => 'BIGINT', 'unsigned' => true],
                'position_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'template_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'inspection_date'      => ['type' => 'DATE'],
                'scheduled_date'       => ['type' => 'DATE', 'null' => true],
                'due_date'             => ['type' => 'DATE', 'null' => true],
                'assigned_to'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'inspector_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'inspector_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'severity'             => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'Medium'],
                'finding_title'        => ['type' => 'VARCHAR', 'constraint' => 200],
                'finding_details'      => ['type' => 'TEXT', 'null' => true],
                'action_taken'         => ['type' => 'TEXT', 'null' => true],
                'photo_path'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'inspection_status'    => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'scheduled'],
                'blocks_location'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'client_submission_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'sync_status'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'synced'],
                'completed_at'         => ['type' => 'DATETIME', 'null' => true],
                'cleared_by'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'cleared_at'           => ['type' => 'DATETIME', 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['company_id', 'client_submission_id']);
            $this->forge->addKey(['company_id', 'warehouse_id', 'rack_id']);
            $this->forge->createTable('wims_rack_inspections', true);
        } else {
            $cols = [
                'company_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 1, 'after' => 'id'],
                'template_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'position_id'],
                'scheduled_date'       => ['type' => 'DATE', 'null' => true, 'after' => 'inspection_date'],
                'due_date'             => ['type' => 'DATE', 'null' => true, 'after' => 'scheduled_date'],
                'assigned_to'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'due_date'],
                'client_submission_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'after' => 'blocks_location'],
                'sync_status'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'synced', 'after' => 'client_submission_id'],
                'completed_at'         => ['type' => 'DATETIME', 'null' => true, 'after' => 'sync_status'],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'after' => 'created_at'],
            ];
            foreach ($cols as $name => $def) {
                if (!$this->db->fieldExists($name, 'wims_rack_inspections')) {
                    $this->forge->addColumn('wims_rack_inspections', [$name => $def]);
                }
            }
        }

        // 4. wims_inspection_responses
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'inspection_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'question_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'answer_value'  => ['type' => 'VARCHAR', 'constraint' => 64],
            'is_finding'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'severity'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Low'],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'photo_file_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'photo_path'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'inspection_id']);
        $this->forge->createTable('wims_inspection_responses', true);

        // 5. wims_damage_reports
        $this->forge->addField([
            'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'               => ['type' => 'BIGINT', 'unsigned' => true],
            'bay_id'                => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'level_id'              => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'position_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'category'              => ['type' => 'VARCHAR', 'constraint' => 60],
            'description'           => ['type' => 'TEXT'],
            'severity'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Medium'],
            'photo_paths_json'      => ['type' => 'TEXT', 'null' => true],
            'responsible_person_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'notified_at'           => ['type' => 'DATETIME', 'null' => true],
            'reported_by'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'                => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'warehouse_id', 'rack_id']);
        $this->forge->addKey('severity');
        $this->forge->createTable('wims_damage_reports', true);

        // 6. wims_corrective_actions
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'source_type'   => ['type' => 'VARCHAR', 'constraint' => 32],
            'source_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'   => ['type' => 'TEXT', 'null' => true],
            'severity'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'owner_user_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'target_date'   => ['type' => 'DATE', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'completed_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'rack_id', 'status']);
        $this->forge->createTable('wims_corrective_actions', true);

        // 7. wims_rack_maintenance
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'              => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'corrective_action_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'assigned_to'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'work_order_no'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'description'          => ['type' => 'TEXT'],
            'before_photo_path'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'after_photo_path'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'repair_cost'          => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'assigned'],
            'completed_by'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'completed_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'work_order_no']);
        $this->forge->addKey(['company_id', 'rack_id', 'status']);
        $this->forge->createTable('wims_rack_maintenance', true);

        // 8. wims_rack_status_history (append-only)
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'rack_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'position_id'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'from_status'  => ['type' => 'VARCHAR', 'constraint' => 32],
            'to_status'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'source_type'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'source_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'changed_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'rack_id']);
        $this->forge->createTable('wims_rack_status_history', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_rack_status_history', true);
        $this->forge->dropTable('wims_rack_maintenance', true);
        $this->forge->dropTable('wims_corrective_actions', true);
        $this->forge->dropTable('wims_damage_reports', true);
        $this->forge->dropTable('wims_inspection_responses', true);
        $this->forge->dropTable('wims_inspection_questions', true);
        $this->forge->dropTable('wims_inspection_templates', true);
    }
}
