<?php

declare(strict_types=1);

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

final class SsccService
{
    public function calculateCheckDigit(string $base17): int
    {
        if (!preg_match('/^\d{17}$/', $base17)) {
            throw new DomainException('SSCC base must be exactly 17 numeric digits.');
        }

        $sum = 0;
        // GS1 Mod-10: from right to left, odd positions x3, even positions x1
        for ($i = 16; $i >= 0; $i--) {
            $posFromRight = 17 - $i;
            $digit        = (int) $base17[$i];
            $sum += ($posFromRight % 2 === 1) ? ($digit * 3) : $digit;
        }

        return (10 - ($sum % 10)) % 10;
    }

    public function isValidSscc(string $sscc): bool
    {
        if (!preg_match('/^\d{18}$/', $sscc)) {
            return false;
        }

        $expected = $this->calculateCheckDigit(substr($sscc, 0, 17));
        return $expected === (int) $sscc[17];
    }

    public function generateSscc(string $gs1CompanyPrefix, int $serialNumber, int $extensionDigit = 0): string
    {
        $prefix = trim($gs1CompanyPrefix);
        if (!preg_match('/^\d{6,10}$/', $prefix)) {
            throw new DomainException('GS1 company prefix must be 6 to 10 digits.');
        }
        if ($extensionDigit < 0 || $extensionDigit > 9) {
            throw new DomainException('SSCC extension digit must be between 0 and 9.');
        }
        if ($serialNumber < 0) {
            throw new DomainException('SSCC serial number cannot be negative.');
        }

        $serialLen = 17 - 1 - strlen($prefix);
        $serialStr = str_pad((string) $serialNumber, $serialLen, '0', STR_PAD_LEFT);
        if (strlen($serialStr) > $serialLen) {
            $serialStr = substr($serialStr, -$serialLen);
        }

        $base17     = (string) $extensionDigit . $prefix . $serialStr;
        $checkDigit = $this->calculateCheckDigit($base17);

        return $base17 . (string) $checkDigit;
    }

    public function resolveCompanyPrefix(BaseConnection $db, int $companyId): ?string
    {
        $company = $db->table('wims_companies')
            ->select('gs1_company_prefix')
            ->where('id', $companyId)
            ->get()
            ->getRowArray();

        $prefix = trim((string) ($company['gs1_company_prefix'] ?? ''));
        if ($prefix !== '') {
            return $prefix;
        }

        if ($db->tableExists('wims_settings')) {
            $setting = $db->table('wims_settings')
                ->select('setting_value')
                ->where('company_id', $companyId)
                ->where('setting_key', 'gs1_company_prefix')
                ->get()
                ->getRowArray();
            $val = trim((string) ($setting['setting_value'] ?? ''));
            if ($val !== '') {
                return $val;
            }
        }

        return null;
    }
}
