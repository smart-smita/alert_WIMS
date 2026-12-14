<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentModel extends Model
{
    protected $table         = 'wims_equipment';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'equipment_type_id', 'asset_code', 'name',
        'serial_no', 'assigned_user_id', 'status', 'next_maintenance_at', 'created_at', 'updated_at',
    ];
}
