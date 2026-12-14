<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class OperationsTaskModel extends Model
{
    protected $table         = 'wims_operations_tasks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'task_no', 'task_type', 'title',
        'assigned_employee_id', 'assigned_user_id', 'target_qty', 'completed_qty',
        'target_rate_per_hr', 'active_seconds', 'productivity_rate', 'status',
        'started_at', 'completed_at', 'verified_by', 'verified_at',
        'rejection_reason', 'created_at', 'updated_at',
    ];
}
