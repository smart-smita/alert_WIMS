<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class HuMovementModel extends Model
{
    protected $table         = 'wims_hu_movements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'handling_unit_id', 'event_type',
        'from_position_id', 'to_position_id', 'from_parent_hu_id', 'to_parent_hu_id',
        'from_status', 'to_status', 'scan_code', 'reference_type',
        'reference_id', 'notes', 'performed_by', 'created_at',
    ];
}
