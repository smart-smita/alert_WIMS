<?php

namespace App\Services\Wims;

class WimsRoleService
{
    public static function normalizedRole(): string
    {
        if (($_SESSION['admin_flag'] ?? 0) == 1) {
            return 'admin';
        }
        $raw = strtolower(trim((string) ($_SESSION['role'] ?? '')));
        return str_replace(' ', '_', $raw);
    }

    public static function roleLabel(): string
    {
        if (($_SESSION['admin_flag'] ?? 0) == 1) {
            return 'Administrator';
        }
        $raw = trim((string) ($_SESSION['role'] ?? 'Guest'));
        return ucwords(str_replace('_', ' ', $raw));
    }

    public static function canViewWims(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'higher_authority',
            'highter_authority',
            'cluster_manager',
            'wh_manager',
            'auditor',
            'wims_admin',
            'wims_manager',
            'wims_supervisor',
            'wims_operator',
            'wims_auditor',
        ], true);
    }

    public static function canManageStructure(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'wh_manager',
            'wims_admin',
            'wims_manager',
        ], true);
    }

    public static function canManageProducts(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'wh_manager',
            'wims_admin',
            'wims_manager',
            'wims_supervisor',
        ], true);
    }

    public static function canTransactInventory(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'wh_manager',
            'wims_admin',
            'wims_manager',
            'wims_supervisor',
            'wims_operator',
        ], true);
    }

    public static function canReportSafety(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'wh_manager',
            'auditor',
            'wims_admin',
            'wims_manager',
            'wims_supervisor',
            'wims_operator',
            'wims_auditor',
        ], true);
    }

    public static function canClearSafety(): bool
    {
        return in_array(self::normalizedRole(), [
            'admin',
            'super_admin',
            'wh_manager',
            'wims_admin',
            'wims_manager',
        ], true);
    }

    /**
     * Standalone WIMS-only roles stay inside WIMS without ALERT links.
     */
    public static function isStandaloneWimsUser(): bool
    {
        return in_array(self::normalizedRole(), [
            'wh_manager',
            'wims_admin',
            'wims_manager',
            'wims_supervisor',
            'wims_operator',
            'wims_auditor',
        ], true);
    }
}

