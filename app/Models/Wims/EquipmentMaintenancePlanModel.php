<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentMaintenancePlanModel extends Model
{
    protected $table         = 'wims_equipment_maintenance_plans';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'equipment_id', 'plan_title', 'interval_days',
        'next_due_date', 'last_done_date', 'status', 'created_at', 'updated_at',
    ];
}
