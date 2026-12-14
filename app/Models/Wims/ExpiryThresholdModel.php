<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ExpiryThresholdModel extends Model
{
    protected $table         = 'wims_expiry_thresholds';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'scope_type', 'scope_id', 'yellow_days', 'orange_days', 'red_days', 'updated_by', 'updated_at'];
}

