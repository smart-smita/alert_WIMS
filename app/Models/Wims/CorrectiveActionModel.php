<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class CorrectiveActionModel extends Model
{
    protected $table         = 'wims_corrective_actions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'rack_id', 'position_id',
        'source_type', 'source_id', 'title', 'description', 'severity',
        'owner_user_id', 'target_date', 'status', 'completed_at',
        'created_at', 'updated_at',
    ];
}
