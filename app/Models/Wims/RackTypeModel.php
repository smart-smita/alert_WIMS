<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackTypeModel extends Model
{
    protected $table         = 'wims_rack_types';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'description', 'status', 'created_at', 'updated_at'];
}

