<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AdjustmentReasonModel extends Model
{
    protected $table         = 'wims_adjustment_reasons';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'requires_approval', 'status', 'created_at'];
}

