<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentTypeModel extends Model
{
    protected $table         = 'wims_equipment_types';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'is_system', 'status', 'created_at'];
}
