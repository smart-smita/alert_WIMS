<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class EquipmentInspectionModel extends Model
{
    protected $table         = 'wims_equipment_inspections';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'equipment_id', 'inspected_by', 'inspection_date', 'result', 'notes', 'created_at'];
}
