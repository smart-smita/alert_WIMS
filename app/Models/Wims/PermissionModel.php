<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PermissionModel extends Model
{
    protected $table         = 'wims_permissions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['code', 'module', 'resource', 'action', 'description', 'created_at'];
}

