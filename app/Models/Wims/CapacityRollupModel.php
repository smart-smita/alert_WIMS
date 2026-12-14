<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class CapacityRollupModel extends Model
{
    protected $table         = 'wims_capacity_rollups';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'position_id', 'used_weight_kg', 'used_volume_cbm', 'used_pallets', 'updated_at'];
}

