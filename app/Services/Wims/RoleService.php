<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class RoleService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function listRoles(int $companyId): array
    {
        return $this->db->table('wims_roles')
            ->groupStart()
            ->where('company_id', 0)
            ->orWhere('company_id', $companyId)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listPermissions(): array
    {
        return $this->db->table('wims_permissions')->orderBy('code', 'ASC')->get()->getResultArray();
    }

    public function getRolePermissionIds(int $roleId): array
    {
        $rows = $this->db->table('wims_role_permissions')
            ->select('permission_id')
            ->where('role_id', $roleId)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['permission_id'], $rows);
    }

    public function syncPermissions(int $roleId, array $permissionIds, TenantContext $ctx): void
    {
        $role = $this->db->table('wims_roles')->where('id', $roleId)->get()->getRowArray();
        if (!$role) {
            throw new DomainException('NOT_FOUND');
        }

        if ((int) $role['is_read_only'] === 1 || $role['code'] === 'auditor') {
            throw new DomainException('AUDITOR_READ_ONLY');
        }

        $before = $this->getRolePermissionIds($roleId);
        $clean  = array_values(array_unique(array_filter(array_map('intval', $permissionIds), static fn (int $id): bool => $id > 0)));
        $now    = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();
        $this->db->table('wims_role_permissions')->where('role_id', $roleId)->delete();
        foreach ($clean as $pid) {
            $this->db->table('wims_role_permissions')->insert([
                'role_id'       => $roleId,
                'permission_id' => $pid,
                'created_at'    => $now,
            ]);
        }

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId ?: null,
            WimsStatus::AUDIT_UPDATE,
            'role_permissions',
            (string) $roleId,
            ['permission_ids' => $before],
            ['permission_ids' => $clean],
            $ctx->ipAddress,
            $ctx->requestId
        );
        $this->db->transCommit();
    }
}

