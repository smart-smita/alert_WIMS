<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class UnitModel extends Model
{
    protected $table         = 'wims_units';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'status', 'created_at', 'updated_at'];
}

