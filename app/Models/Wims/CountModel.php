<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class CountModel extends Model
{
    protected $table         = 'wims_counts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'count_type', 'reference_no', 'status', 'created_by', 'approved_by', 'created_at', 'updated_at'];
}

