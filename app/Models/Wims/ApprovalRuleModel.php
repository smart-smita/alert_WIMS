<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ApprovalRuleModel extends Model
{
    protected $table         = 'wims_approval_rules';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'rule_key', 'min_variance_qty', 'requires_second_approver', 'status', 'updated_at'];
}

