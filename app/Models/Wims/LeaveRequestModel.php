<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class LeaveRequestModel extends Model
{
    protected $table         = 'wims_leave_requests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'employee_id', 'leave_type', 'from_date', 'to_date',
        'reason', 'status', 'approved_by', 'created_at',
    ];
}
