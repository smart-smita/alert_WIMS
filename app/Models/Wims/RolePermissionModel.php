<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RolePermissionModel extends Model
{
    protected $table         = 'wims_role_permissions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['role_id', 'permission_id', 'created_at'];
}

