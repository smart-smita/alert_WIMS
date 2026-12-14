<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RelocationRequestModel extends Model
{
    protected $table         = 'wims_relocation_requests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'layout_version_id', 'status', 'requested_by', 'reason', 'created_at', 'updated_at'];
}

