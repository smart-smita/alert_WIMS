<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class HuContentModel extends Model
{
    protected $table         = 'wims_hu_contents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'handling_unit_id', 'item_ref', 'product_id',
        'batch_id', 'serial_id', 'qty', 'uom', 'weight', 'volume',
        'status', 'created_at', 'updated_at',
    ];
}
