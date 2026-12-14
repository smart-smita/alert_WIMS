<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class LevelModel extends Model
{
    protected $table         = 'wims_levels';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'rack_id', 'bay_id', 'level_no', 'level_code', 'max_weight_kg', 'status', 'created_at'];
}

