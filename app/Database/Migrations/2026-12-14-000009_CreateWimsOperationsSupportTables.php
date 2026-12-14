<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWimsOperationsSupportTables extends Migration
{
    public function up(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // 1. wims_equipment_types
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'is_system'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_equipment_types', true);

        $eqTypes = [
            ['forklift', 'Forklift'],
            ['reach_truck', 'Reach Truck'],
            ['pallet_jack', 'Pallet Jack'],
            ['stacker', 'Stacker'],
            ['trolley', 'Trolley'],
            ['scanner', 'Barcode/RFID Scanner'],
            ['printer', 'Label Printer'],
            ['scale', 'Weighing Scale'],
            ['dock_leveller', 'Dock Leveller'],
            ['other', 'Other Equipment'],
        ];
        foreach ($eqTypes as [$code, $name]) {
            $exists = $this->db->table('wims_equipment_types')->where('company_id', 0)->where('code', $code)->get()->getRowArray();
            if (!$exists) {
                $this->db->table('wims_equipment_types')->insert([
                    'company_id' => 0,
                    'code'       => $code,
                    'name'       => $name,
                    'is_system'  => 1,
                    'status'     => 'active',
                    'created_at' => $now,
                ]);
            }
        }

        // 2. wims_equipment
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'equipment_type_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'asset_code'          => ['type' => 'VARCHAR', 'constraint' => 48],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 150],
            'serial_no'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'assigned_user_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'active'],
            'next_maintenance_at' => ['type' => 'DATE', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'asset_code']);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_equipment', true);

        // 3. wims_equipment_assignments
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'equipment_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'user_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'assigned_at'  => ['type' => 'DATETIME'],
            'returned_at'  => ['type' => 'DATETIME', 'null' => true],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'equipment_id']);
        $this->forge->createTable('wims_equipment_assignments', true);

        // 4. wims_equipment_maintenance_plans
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'equipment_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'plan_title'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'interval_days'  => ['type' => 'INT', 'unsigned' => true, 'default' => 30],
            'next_due_date'  => ['type' => 'DATE'],
            'last_done_date' => ['type' => 'DATE', 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'scheduled'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'next_due_date']);
        $this->forge->createTable('wims_equipment_maintenance_plans', true);

        // 5. wims_equipment_inspections
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'equipment_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'inspected_by'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'inspection_date' => ['type' => 'DATE'],
            'result'          => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pass'],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'equipment_id']);
        $this->forge->createTable('wims_equipment_inspections', true);

        // 6. wims_equipment_breakdowns
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'equipment_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'reported_by'  => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'description'  => ['type' => 'TEXT'],
            'repair_cost'  => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => '0.00'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'resolved_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'equipment_id']);
        $this->forge->createTable('wims_equipment_breakdowns', true);

        // 7. wims_departments
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_departments', true);

        // 8. wims_shifts
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'     => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'start_time'     => ['type' => 'TIME'],
            'end_time'       => ['type' => 'TIME'],
            'grace_minutes'  => ['type' => 'INT', 'unsigned' => true, 'default' => 10],
            'standard_hours' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => '8.00'],
            'weekly_off_day' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'Sunday'],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'code']);
        $this->forge->createTable('wims_shifts', true);

        // 9. wims_employees
        $this->forge->addField([
            'id'                      => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'              => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'user_id'                 => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'department_id'           => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'shift_id'                => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'employee_code'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'full_name'               => ['type' => 'VARCHAR', 'constraint' => 150],
            'collar_type'             => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'blue_collar'],
            'designation'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'geofence_consent'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'geofence_consent_text'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'location_retention_days' => ['type' => 'INT', 'unsigned' => true, 'default' => 30],
            'status'                  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'employee_code']);
        $this->forge->addKey(['company_id', 'warehouse_id']);
        $this->forge->createTable('wims_employees', true);

        // 10. wims_attendance_logs
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'          => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'employee_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'shift_id'            => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'work_date'           => ['type' => 'DATE'],
            'check_in_at'         => ['type' => 'DATETIME', 'null' => true],
            'check_out_at'        => ['type' => 'DATETIME', 'null' => true],
            'break_minutes'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'active_minutes'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'late_minutes'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'early_leave_minutes' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'overtime_minutes'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'is_late'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_early_leave'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'geofence_lat'        => ['type' => 'DECIMAL', 'constraint' => '10,6', 'null' => true],
            'geofence_lng'        => ['type' => 'DECIMAL', 'constraint' => '10,6', 'null' => true],
            'geofence_status'     => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'not_checked'],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'present'],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'employee_id', 'work_date']);
        $this->forge->createTable('wims_attendance_logs', true);

        // 11. wims_attendance_corrections
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'             => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'attendance_log_id'      => ['type' => 'BIGINT', 'unsigned' => true],
            'employee_id'            => ['type' => 'BIGINT', 'unsigned' => true],
            'requested_by_user_id'   => ['type' => 'BIGINT', 'unsigned' => true],
            'requested_check_in_at'  => ['type' => 'DATETIME', 'null' => true],
            'requested_check_out_at' => ['type' => 'DATETIME', 'null' => true],
            'reason'                 => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'                 => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'approved_by_user_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'approved_at'            => ['type' => 'DATETIME', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'status']);
        $this->forge->createTable('wims_attendance_corrections', true);

        // 12. wims_leave_requests
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'employee_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'leave_type'  => ['type' => 'VARCHAR', 'constraint' => 32],
            'from_date'   => ['type' => 'DATE'],
            'to_date'     => ['type' => 'DATE'],
            'reason'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'approved_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['company_id', 'employee_id']);
        $this->forge->createTable('wims_leave_requests', true);

        // 13. wims_operations_tasks
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'company_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'warehouse_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'task_no'              => ['type' => 'VARCHAR', 'constraint' => 48],
            'task_type'            => ['type' => 'VARCHAR', 'constraint' => 24],
            'title'                => ['type' => 'VARCHAR', 'constraint' => 180],
            'assigned_employee_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'assigned_user_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'target_qty'           => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'completed_qty'        => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'target_rate_per_hr'   => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'active_seconds'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'productivity_rate'    => ['type' => 'DECIMAL', 'constraint' => '18,4', 'default' => '0.0000'],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'assigned'],
            'started_at'           => ['type' => 'DATETIME', 'null' => true],
            'completed_at'         => ['type' => 'DATETIME', 'null' => true],
            'verified_by'          => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'verified_at'          => ['type' => 'DATETIME', 'null' => true],
            'rejection_reason'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['company_id', 'task_no']);
        $this->forge->addKey(['company_id', 'assigned_employee_id', 'status']);
        $this->forge->createTable('wims_operations_tasks', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('wims_operations_tasks', true);
        $this->forge->dropTable('wims_leave_requests', true);
        $this->forge->dropTable('wims_attendance_corrections', true);
        $this->forge->dropTable('wims_attendance_logs', true);
        $this->forge->dropTable('wims_employees', true);
        $this->forge->dropTable('wims_shifts', true);
        $this->forge->dropTable('wims_departments', true);
        $this->forge->dropTable('wims_equipment_breakdowns', true);
        $this->forge->dropTable('wims_equipment_inspections', true);
        $this->forge->dropTable('wims_equipment_maintenance_plans', true);
        $this->forge->dropTable('wims_equipment_assignments', true);
        $this->forge->dropTable('wims_equipment', true);
        $this->forge->dropTable('wims_equipment_types', true);
    }
}
