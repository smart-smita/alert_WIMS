<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WarehouseCategoryModel extends Model
{
    protected $table         = 'wims_warehouse_categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'description', 'is_default', 'status', 'created_at', 'updated_at'];
}

