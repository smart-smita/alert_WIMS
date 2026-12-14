<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ProductCategoryModel extends Model
{
    protected $table         = 'wims_product_categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'description', 'status', 'created_at', 'updated_at'];
}

