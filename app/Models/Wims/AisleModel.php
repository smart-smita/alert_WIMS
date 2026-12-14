<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AisleModel extends Model
{
    protected $table         = 'wims_aisles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'zone_id', 'aisle_code', 'aisle_name', 'status', 'created_at', 'updated_at'];
}

