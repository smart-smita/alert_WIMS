<?php

declare(strict_types=1);

namespace App\Libraries\Wims;

final class WimsStatus
{
    public const ACTIVE   = 'active';
    public const INACTIVE = 'inactive';

    public const AUDIT_CREATE     = 'create';
    public const AUDIT_UPDATE     = 'update';
    public const AUDIT_DEACTIVATE = 'deactivate';
    public const AUDIT_APPROVE    = 'approve';
    public const AUDIT_DENIED     = 'denied';
    public const AUDIT_LOGIN      = 'login';
    public const AUDIT_LOGOUT     = 'logout';
}

