<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class CountLineModel extends Model
{
    protected $table         = 'wims_count_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'count_id', 'position_id', 'client_id', 'product_id', 'batch_id', 'system_qty', 'counted_qty', 'variance_qty', 'status', 'adjustment_request_id', 'created_at'];
}

