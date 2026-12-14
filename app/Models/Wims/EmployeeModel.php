<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table         = 'wims_employees';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'user_id', 'department_id', 'shift_id',
        'employee_code', 'full_name', 'collar_type', 'designation',
        'geofence_consent', 'geofence_consent_text', 'location_retention_days',
        'status', 'created_at', 'updated_at',
    ];
}
