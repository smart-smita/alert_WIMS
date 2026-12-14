<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PackageLineModel extends Model
{
    protected $table         = 'wims_package_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'package_id', 'dispatch_item_id', 'product_id', 'batch_id', 'qty', 'created_at'];
}
