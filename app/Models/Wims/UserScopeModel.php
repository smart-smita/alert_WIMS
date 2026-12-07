<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class UserScopeModel extends Model
{
    protected $table         = 'wims_user_scopes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'user_id', 'role_id', 'warehouse_id', 'zone_id', 'client_id', 'status', 'created_at', 'updated_at'];
}

