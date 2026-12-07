<?php

declare(strict_types=1);

namespace App\Libraries\Wims;

use DomainException;

final class UnitConverter
{
    /**
     * Conversion factors to SI base units (m, sq m, cu m).
     */
    private const TO_BASE = [
        'm'     => '1.000000',
        'ft'    => '0.304800',
        'sq m'  => '1.000000',
        'sq ft' => '0.092903',
        'cu m'  => '1.000000',
        'cu ft' => '0.028317',
    ];

    public static function toBase(string $value, string $unit): string
    {
        $norm = strtolower(trim($unit));
        if (!isset(self::TO_BASE[$norm])) {
            throw new DomainException('UNSUPPORTED_UNIT: ' . $unit);
        }
        return self::mul($value, self::TO_BASE[$norm], 4);
    }

    public static function fromBase(string $baseValue, string $targetUnit): string
    {
        $norm = strtolower(trim($targetUnit));
        if (!isset(self::TO_BASE[$norm])) {
            throw new DomainException('UNSUPPORTED_UNIT: ' . $targetUnit);
        }
        return self::div($baseValue, self::TO_BASE[$norm], 4);
    }

    public static function convert(string $value, string $fromUnit, string $toUnit): string
    {
        if (strtolower(trim($fromUnit)) === strtolower(trim($toUnit))) {
            return self::format($value, 4);
        }
        $base = self::toBase($value, $fromUnit);
        return self::fromBase($base, $toUnit);
    }

    private static function mul(string $a, string $b, int $scale): string
    {
        if (function_exists('bcmul')) {
            return bcmul($a, $b, $scale);
        }
        return number_format((float) $a * (float) $b, $scale, '.', '');
    }

    private static function div(string $a, string $b, int $scale): string
    {
        if (function_exists('bcdiv')) {
            return bcdiv($a, $b, $scale);
        }
        return number_format((float) $a / (float) $b, $scale, '.', '');
    }

    private static function format(string $a, int $scale): string
    {
        return number_format((float) $a, $scale, '.', '');
    }
}

