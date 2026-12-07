<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WimsUserModel extends Model
{
    protected $table         = 'wims_users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'username', 'email', 'full_name',
        'password_hash', 'api_token_hash', 'is_super_admin',
        'status', 'last_login_at', 'created_at', 'updated_at',
    ];

    public function findByCompany(int $companyId): array
    {
        return $this->where('company_id', $companyId)->orderBy('id', 'DESC')->findAll();
    }

    public function findOneForCompany(int $companyId, int $userId): ?array
    {
        $row = $this->where('company_id', $companyId)->where('id', $userId)->first();
        return is_array($row) ? $row : null;
    }
}

