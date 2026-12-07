<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;

final class AuditService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    public function record(
        int $companyId,
        ?int $userId,
        string $action,
        string $entityType,
        ?string $entityId,
        ?array $before,
        ?array $after,
        string $ipAddress = '0.0.0.0',
        string $requestId = ''
    ): int {
        $this->db->table('wims_audit_logs')->insert([
            'company_id'  => $companyId,
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'before_json' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_json'  => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'  => $ipAddress,
            'request_id'  => $requestId !== '' ? $requestId : bin2hex(random_bytes(8)),
            'created_at'  => gmdate('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    public function logDenied(int $companyId, ?int $userId, string $permissionCode, string $path, string $ipAddress, string $requestId): int
    {
        return $this->record(
            $companyId,
            $userId,
            WimsStatus::AUDIT_DENIED,
            'permission',
            $permissionCode,
            null,
            ['permission' => $permissionCode, 'path' => $path],
            $ipAddress,
            $requestId
        );
    }
}

