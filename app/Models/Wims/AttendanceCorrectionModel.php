<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AttendanceCorrectionModel extends Model
{
    protected $table         = 'wims_attendance_corrections';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'attendance_log_id', 'employee_id',
        'requested_by_user_id', 'requested_check_in_at', 'requested_check_out_at',
        'reason', 'status', 'approved_by_user_id', 'approved_at', 'created_at',
    ];
}
