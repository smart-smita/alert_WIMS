<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackMaintenanceModel extends Model
{
    protected $table         = 'wims_rack_maintenance';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'rack_id', 'position_id',
        'corrective_action_id', 'assigned_to', 'work_order_no', 'description',
        'before_photo_path', 'after_photo_path', 'repair_cost', 'status',
        'completed_by', 'completed_at', 'created_at', 'updated_at',
    ];
}
