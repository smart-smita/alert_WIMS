<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ZoneModel extends Model
{
    protected $table         = 'wims_zones';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'zone_code', 'zone_name', 'zone_type', 'color_hex', 'status', 'created_at', 'updated_at'];
}

