<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackRowModel extends Model
{
    protected $table         = 'wims_rack_rows';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'zone_id', 'aisle_id', 'row_code', 'row_name', 'status', 'created_at', 'updated_at'];
}

