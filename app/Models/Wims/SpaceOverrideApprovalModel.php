<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class SpaceOverrideApprovalModel extends Model
{
    protected $table         = 'wims_space_override_approvals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'requesting_client_id', 'owner_client_id',
        'warehouse_id', 'allocation_id', 'position_id', 'requested_by',
        'approved_by', 'reason', 'status', 'expires_at', 'approved_at', 'created_at',
    ];
}

