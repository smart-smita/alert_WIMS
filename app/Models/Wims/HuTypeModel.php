<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class HuTypeModel extends Model
{
    protected $table         = 'wims_hu_types';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'code', 'name', 'description',
        'default_tare_weight', 'default_max_weight', 'default_max_volume',
        'is_system', 'status', 'created_at', 'updated_at',
    ];
}
