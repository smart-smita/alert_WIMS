<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'wims_roles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'is_system', 'is_read_only', 'status', 'created_at', 'updated_at'];

    public function listAvailableForCompany(int $companyId): array
    {
        return $this->groupStart()
            ->where('company_id', 0)
            ->orWhere('company_id', $companyId)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}

