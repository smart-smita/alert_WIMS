<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class UserService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function listForCompany(int $companyId): array
    {
        return $this->db->table('wims_users u')
            ->select('u.id, u.company_id, u.username, u.email, u.full_name, u.is_super_admin, u.status, u.last_login_at, u.created_at')
            ->where('u.company_id', $companyId)
            ->orderBy('u.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function findForCompany(int $companyId, int $userId): ?array
    {
        $user = $this->db->table('wims_users')
            ->select('id, company_id, username, email, full_name, is_super_admin, status, last_login_at, created_at')
            ->where('company_id', $companyId)
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        return $user ?: null;
    }

    public function create(array $input, TenantContext $ctx): int
    {
        $companyId = $ctx->companyId;
        $username  = trim((string) ($input['username'] ?? ''));
        $email     = trim((string) ($input['email'] ?? ''));
        $fullName  = trim((string) ($input['full_name'] ?? ''));
        $password  = (string) ($input['password'] ?? '');
        $roleId    = (int) ($input['role_id'] ?? 0);

        if ($companyId <= 0 || $username === '' || $email === '' || $fullName === '' || $password === '' || $roleId <= 0) {
            throw new DomainException('VALIDATION_FAILED');
        }

        $now  = gmdate('Y-m-d H:i:s');
        $data = [
            'company_id'     => $companyId,
            'username'       => $username,
            'email'          => $email,
            'full_name'      => $fullName,
            'password_hash'  => password_hash($password, PASSWORD_DEFAULT),
            'is_super_admin' => 0,
            'status'         => WimsStatus::ACTIVE,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];

        $this->db->transBegin();
        $this->db->table('wims_users')->insert($data);
        $newUserId = (int) $this->db->insertID();

        $this->db->table('wims_user_scopes')->insert([
            'company_id'   => $companyId,
            'user_id'      => $newUserId,
            'role_id'      => $roleId,
            'warehouse_id' => !empty($input['warehouse_id']) ? (int) $input['warehouse_id'] : null,
            'zone_id'      => !empty($input['zone_id']) ? (int) $input['zone_id'] : null,
            'client_id'    => !empty($input['client_id']) ? (int) $input['client_id'] : null,
            'status'       => WimsStatus::ACTIVE,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $auditAfter = $data;
        unset($auditAfter['password_hash']);
        $auditAfter['role_id'] = $roleId;

        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_CREATE,
            'user',
            (string) $newUserId,
            null,
            $auditAfter,
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();

        return $newUserId;
    }

    public function update(int $userId, array $input, TenantContext $ctx): void
    {
        $companyId = $ctx->companyId;
        $before    = $this->findForCompany($companyId, $userId);
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $now   = gmdate('Y-m-d H:i:s');
        $after = [
            'full_name'  => trim((string) ($input['full_name'] ?? $before['full_name'])),
            'email'      => trim((string) ($input['email'] ?? $before['email'])),
            'updated_at' => $now,
        ];

        if (!empty($input['password'])) {
            $after['password_hash'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
        }

        $this->db->transBegin();
        $this->db->table('wims_users')->where('company_id', $companyId)->where('id', $userId)->update($after);

        if (!empty($input['role_id'])) {
            $newRoleId = (int) $input['role_id'];
            $this->assertCompanyAdminRemainsAfterRoleChange($companyId, $userId, $newRoleId);

            $this->db->table('wims_user_scopes')
                ->where('company_id', $companyId)
                ->where('user_id', $userId)
                ->update(['role_id' => $newRoleId, 'updated_at' => $now]);
        }

        $auditAfter = $after;
        unset($auditAfter['password_hash']);

        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_UPDATE,
            'user',
            (string) $userId,
            $before,
            array_merge($before, $auditAfter),
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();
    }

    public function deactivate(int $userId, TenantContext $ctx): void
    {
        $companyId = $ctx->companyId;
        $before    = $this->findForCompany($companyId, $userId);
        if (!$before) {
            throw new DomainException('NOT_FOUND');
        }

        $this->assertAtLeastOneOtherActiveCompanyAdmin($companyId, $userId);

        $now   = gmdate('Y-m-d H:i:s');
        $after = ['status' => WimsStatus::INACTIVE, 'updated_at' => $now];

        $this->db->transBegin();
        $this->db->table('wims_users')->where('company_id', $companyId)->where('id', $userId)->update($after);
        $this->db->table('wims_user_scopes')->where('company_id', $companyId)->where('user_id', $userId)->update($after);

        $this->audit->record(
            $companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_DEACTIVATE,
            'user',
            (string) $userId,
            $before,
            array_merge($before, $after),
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();
    }

    private function assertAtLeastOneOtherActiveCompanyAdmin(int $companyId, int $excludingUserId): void
    {
        $isAdmin = $this->db->table('wims_user_scopes s')
            ->join('wims_roles r', 'r.id = s.role_id', 'inner')
            ->where('s.company_id', $companyId)
            ->where('s.user_id', $excludingUserId)
            ->where('s.status', WimsStatus::ACTIVE)
            ->where('r.code', 'company_admin')
            ->countAllResults();

        if ($isAdmin === 0) {
            return;
        }

        $otherAdmins = $this->db->table('wims_user_scopes s')
            ->join('wims_roles r', 'r.id = s.role_id', 'inner')
            ->join('wims_users u', 'u.id = s.user_id', 'inner')
            ->where('s.company_id', $companyId)
            ->where('s.user_id !=', $excludingUserId)
            ->where('s.status', WimsStatus::ACTIVE)
            ->where('u.status', WimsStatus::ACTIVE)
            ->where('r.code', 'company_admin')
            ->countAllResults();

        if ($otherAdmins === 0) {
            throw new DomainException('LAST_COMPANY_ADMIN_REQUIRED');
        }
    }

    private function assertCompanyAdminRemainsAfterRoleChange(int $companyId, int $userId, int $newRoleId): void
    {
        $newRole = $this->db->table('wims_roles')->where('id', $newRoleId)->get()->getRowArray();
        if ($newRole && $newRole['code'] === 'company_admin') {
            return;
        }
        $this->assertAtLeastOneOtherActiveCompanyAdmin($companyId, $userId);
    }
}

