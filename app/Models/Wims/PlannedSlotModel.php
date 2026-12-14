<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PlannedSlotModel extends Model
{
    protected $table         = 'wims_planned_slots';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'product_id', 'warehouse_id', 'position_id', 'priority', 'created_at'];
}

