<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class BayModel extends Model
{
    protected $table         = 'wims_bays';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'rack_id', 'bay_no', 'bay_code', 'max_weight_kg', 'status', 'created_at'];
}

