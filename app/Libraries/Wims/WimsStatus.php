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

    public const INSPECTION_VALID    = 'valid';
    public const INSPECTION_DUE_SOON = 'due_soon';
    public const INSPECTION_OVERDUE  = 'overdue';
    public const INSPECTION_BLOCKED  = 'blocked';

    public const INV_AVAILABLE   = 'available';
    public const INV_QUARANTINED = 'quarantined';
    public const INV_DAMAGED     = 'damaged';
    public const INV_BLOCKED     = 'blocked';
    public const INV_RETURNED    = 'returned';

    public const PKG_NOT_SHIPPED = 'not_shipped';
    public const PKG_SHIPPED     = 'shipped';
    public const PKG_DELIVERED   = 'delivered';

    public const HU_CREATED     = 'created';
    public const HU_RECEIVED    = 'received';
    public const HU_INSPECTED   = 'inspected';
    public const HU_STORED      = 'stored';
    public const HU_RESERVED    = 'reserved';
    public const HU_AT_STAGING  = 'at_staging';
    public const HU_LOADED      = 'loaded';
    public const HU_IN_TRANSIT  = 'in_transit';
    public const HU_DISPATCHED  = 'dispatched';
    public const HU_DELIVERED   = 'delivered';
    public const HU_RETURNED    = 'returned';
    public const HU_DAMAGED     = 'damaged';
    public const HU_MISSING     = 'missing';
    public const HU_QUARANTINED = 'quarantined';
}

