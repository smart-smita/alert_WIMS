<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'wims_audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'user_id', 'action', 'entity_type', 'entity_id',
        'before_json', 'after_json', 'ip_address', 'request_id', 'created_at',
    ];
}

