<?php

declare(strict_types=1);

namespace App\Services\Wims;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class AuthService
{
    private BaseConnection $db;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->audit = new AuditService($db);
    }

    public function attemptLogin(string $identity, string $password, string $ipAddress, string $requestId): array
    {
        $user = $this->db->table('wims_users')
            ->groupStart()
            ->where('email', $identity)
            ->orWhere('username', $identity)
            ->groupEnd()
            ->where('status', WimsStatus::ACTIVE)
            ->get()
            ->getRowArray();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            throw new DomainException('INVALID_CREDENTIALS');
        }

        $company = $this->db->table('wims_companies')
            ->where('id', (int) $user['company_id'])
            ->where('status', WimsStatus::ACTIVE)
            ->get()
            ->getRowArray();

        if (!$company && (int) $user['is_super_admin'] !== 1) {
            throw new DomainException('COMPANY_INACTIVE');
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash  = hash('sha256', $plainToken);
        $now        = gmdate('Y-m-d H:i:s');

        $this->db->table('wims_users')->where('id', (int) $user['id'])->update([
            'api_token_hash' => $tokenHash,
            'last_login_at'  => $now,
            'updated_at'     => $now,
        ]);

        $this->audit->record(
            (int) $user['company_id'],
            (int) $user['id'],
            WimsStatus::AUDIT_LOGIN,
            'user',
            (string) $user['id'],
            null,
            ['username' => $user['username']],
            $ipAddress,
            $requestId
        );

        unset($user['password_hash'], $user['api_token_hash']);

        return [
            'user'  => $user,
            'token' => $plainToken,
        ];
    }

    public function findByBearerToken(string $plainToken): ?array
    {
        if ($plainToken === '') {
            return null;
        }
        $hash = hash('sha256', $plainToken);
        $user = $this->db->table('wims_users')
            ->where('api_token_hash', $hash)
            ->where('status', WimsStatus::ACTIVE)
            ->get()
            ->getRowArray();

        if (!$user) {
            return null;
        }
        unset($user['password_hash'], $user['api_token_hash']);
        return $user;
    }

    public function logout(int $companyId, int $userId, string $ipAddress, string $requestId): void
    {
        $this->db->table('wims_users')->where('id', $userId)->update([
            'api_token_hash' => null,
            'updated_at'     => gmdate('Y-m-d H:i:s'),
        ]);

        $this->audit->record(
            $companyId,
            $userId,
            WimsStatus::AUDIT_LOGOUT,
            'user',
            (string) $userId,
            null,
            null,
            $ipAddress,
            $requestId
        );
    }
}

