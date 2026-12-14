<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentAssignmentModel extends Model
{
    protected $table         = 'wims_equipment_assignments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'equipment_id', 'user_id', 'assigned_at', 'returned_at', 'notes'];
}
