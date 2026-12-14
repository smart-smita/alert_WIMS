<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AllocationHistoryModel extends Model
{
    protected $table         = 'wims_allocation_history';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'allocation_id', 'client_id', 'warehouse_id', 'event_type', 'snapshot_json', 'actor_id', 'created_at'];
}

