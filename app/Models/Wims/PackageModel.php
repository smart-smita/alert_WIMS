<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PackageModel extends Model
{
    protected $table         = 'wims_packages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'dispatch_order_id', 'package_no', 'packaging_product_id', 'weight_kg', 'status', 'created_at', 'updated_at'];
}
