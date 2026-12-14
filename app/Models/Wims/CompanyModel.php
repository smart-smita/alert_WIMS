<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class CompanyModel extends Model
{
    protected $table         = 'wims_companies';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['code', 'name', 'gs1_company_prefix', 'status', 'created_at', 'updated_at'];
}

