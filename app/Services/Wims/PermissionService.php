<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class PermissionService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function userHasPermission(
        int $companyId,
        int $userId,
        string $permissionCode,
        bool $isSuperAdmin = false,
        string $httpMethod = 'GET'
    ): bool {
        if ($isSuperAdmin) {
            return true;
        }

        $scopes = $this->db->table('wims_user_scopes s')
            ->select('r.id AS role_id, r.code AS role_code, r.is_read_only')
            ->join('wims_roles r', 'r.id = s.role_id', 'inner')
            ->where('s.company_id', $companyId)
            ->where('s.user_id', $userId)
            ->where('s.status', WimsStatus::ACTIVE)
            ->where('r.status', WimsStatus::ACTIVE)
            ->get()
            ->getResultArray();

        if ($scopes === []) {
            return false;
        }

        $hasNonReadOnlyRole = false;
        $roleIds            = [];
        foreach ($scopes as $scope) {
            $roleIds[] = (int) $scope['role_id'];
            if ((int) $scope['is_read_only'] === 0 && $scope['role_code'] !== 'auditor') {
                $hasNonReadOnlyRole = true;
            }
        }

        // Auditor is strictly read-only: only *.view permissions and safe HTTP methods
        if (!$hasNonReadOnlyRole) {
            if (!str_ends_with($permissionCode, '.view')) {
                return false;
            }
            if (!in_array(strtoupper($httpMethod), ['GET', 'HEAD'], true)) {
                return false;
            }
        }

        $count = $this->db->table('wims_role_permissions rp')
            ->join('wims_permissions p', 'p.id = rp.permission_id', 'inner')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.code', $permissionCode)
            ->countAllResults();

        return $count > 0;
    }

    public function assertNotSelfApproval(int $requesterId, int $approverId): void
    {
        if ($requesterId > 0 && $requesterId === $approverId) {
            throw new DomainException('SELF_APPROVAL_BLOCKED');
        }
    }
}

