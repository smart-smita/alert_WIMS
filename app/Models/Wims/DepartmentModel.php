<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class DepartmentModel extends Model
{
    protected $table         = 'wims_departments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'status', 'created_at'];
}
