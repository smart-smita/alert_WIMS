<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackStatusHistoryModel extends Model
{
    protected $table         = 'wims_rack_status_history';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'rack_id', 'position_id',
        'from_status', 'to_status', 'reason', 'source_type',
        'source_id', 'changed_by', 'created_at',
    ];
}
