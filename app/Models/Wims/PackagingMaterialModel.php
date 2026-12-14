<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PackagingMaterialModel extends Model
{
    protected $table         = 'wims_packaging_materials';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'code', 'name', 'hu_type_id',
        'uom', 'qty_on_hand', 'reorder_level', 'unit_cost',
        'status', 'created_at', 'updated_at',
    ];
}
