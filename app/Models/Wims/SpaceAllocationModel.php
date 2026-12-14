<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class SpaceAllocationModel extends Model
{
    protected $table         = 'wims_space_allocations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'client_id', 'contract_id', 'warehouse_id',
        'scope_level', 'scope_id', 'area_sqm', 'pallets_cap',
        'volume_cbm', 'weight_kg', 'valid_from', 'valid_to',
        'status', 'created_by', 'created_at', 'updated_at',
    ];
}

