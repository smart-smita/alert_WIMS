<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AttendanceLogModel extends Model
{
    protected $table         = 'wims_attendance_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'employee_id', 'shift_id', 'work_date',
        'check_in_at', 'check_out_at', 'break_minutes', 'active_minutes',
        'late_minutes', 'early_leave_minutes', 'overtime_minutes',
        'is_late', 'is_early_leave', 'geofence_lat', 'geofence_lng',
        'geofence_status', 'status', 'created_at', 'updated_at',
    ];
}
