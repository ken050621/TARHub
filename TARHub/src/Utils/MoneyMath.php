<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Exact decimal arithmetic helpers using BCMath (scale 2) for Module 5 Treasury.
 */
final class MoneyMath
{
    public static function normalize(string|int|float $value): string
    {
        return bcadd((string) $value, '0', 2);
    }

    public static function add(string $a, string $b): string
    {
        return bcadd($a, $b, 2);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, 2);
    }

    public static function cmp(string $a, string $b): int
    {
        return bccomp($a, $b, 2);
    }

    public static function toMinorUnits(string $amount): int
    {
        return (int) bcmul(self::normalize($amount), '100', 0);
    }

    public static function formatRm(string $amount): string
    {
        return 'RM ' . number_format((float) $amount, 2);
    }
}
