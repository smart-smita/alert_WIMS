<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class ClientScopeResolver
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Returns null when user is unrestricted within the company, or int[] of allowed client IDs.
     */
    public function allowedClientIds(TenantContext $ctx): ?array
    {
        if ($ctx->isSuperAdmin || $ctx->userId <= 0) {
            return null;
        }

        $rows = $this->db->table('wims_user_scopes')
            ->select('client_id')
            ->where('company_id', $ctx->companyId)
            ->where('user_id', $ctx->userId)
            ->where('status', WimsStatus::ACTIVE)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return null;
        }

        $clientIds = [];
        foreach ($rows as $r) {
            if ($r['client_id'] === null) {
                return null; // Has an unrestricted company/warehouse scope
            }
            $clientIds[] = (int) $r['client_id'];
        }

        return array_values(array_unique($clientIds));
    }

    public function assertClientAllowed(TenantContext $ctx, int $clientId): void
    {
        $allowed = $this->allowedClientIds($ctx);
        if ($allowed !== null && !in_array($clientId, $allowed, true)) {
            throw new DomainException('FORBIDDEN_CLIENT_SCOPE');
        }
    }
}

