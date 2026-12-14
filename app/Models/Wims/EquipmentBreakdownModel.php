<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentBreakdownModel extends Model
{
    protected $table         = 'wims_equipment_breakdowns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'equipment_id', 'reported_by',
        'description', 'repair_cost', 'status', 'resolved_at', 'created_at',
    ];
}
