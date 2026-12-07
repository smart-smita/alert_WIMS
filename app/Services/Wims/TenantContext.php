<?php

declare(strict_types=1);

namespace App\Services\Wims;

final class TenantContext
{
    public int $companyId = 0;
    public int $userId = 0;
    public bool $isSuperAdmin = false;
    public string $ipAddress = '0.0.0.0';
    public string $requestId = '';

    private static ?self $instance = null;

    public static function current(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function set(int $companyId, int $userId, bool $isSuperAdmin, string $ipAddress, string $requestId): self
    {
        $ctx               = self::current();
        $ctx->companyId    = $companyId;
        $ctx->userId       = $userId;
        $ctx->isSuperAdmin = $isSuperAdmin;
        $ctx->ipAddress    = $ipAddress;
        $ctx->requestId    = $requestId;
        return $ctx;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}

