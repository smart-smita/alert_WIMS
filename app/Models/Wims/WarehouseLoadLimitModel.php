<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WarehouseLoadLimitModel extends Model
{
    protected $table         = 'wims_warehouse_load_limits';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'floor_limit_kg_sqm', 'rack_limit_kg',
        'bay_limit_kg', 'level_limit_kg', 'position_limit_kg', 'pallet_limit_kg',
        'approved_by_name', 'approval_reference', 'approved_at', 'updated_by', 'updated_at',
    ];
}

