<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RelocationLineModel extends Model
{
    protected $table         = 'wims_relocation_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'relocation_request_id', 'rack_id', 'from_position_id', 'to_position_id', 'product_id', 'qty', 'task_status', 'created_at'];
}

