<?php
/**
 * Decimal-Safe Monetary Helper
 *
 * Avoids IEEE-754 floating-point rounding drift in financial calculations
 * by using BCMath at fixed 2-decimal precision for MYR (RM) amounts.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class Money
{
    public const SCALE = 2;

    /**
     * Normalize a numeric string or integer into a 2-decimal string.
     */
    public static function normalize(string|int $amount): string
    {
        $raw = trim((string) $amount);
        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException('Invalid monetary decimal value.');
        }

        return bcadd($raw, '0', self::SCALE);
    }

    public static function add(string $a, string $b): string
    {
        return bcadd(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function compare(string $a, string $b): int
    {
        return bccomp(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function formatMyr(string $amount): string
    {
        $norm = self::normalize($amount);
        $negative = str_starts_with($norm, '-');
        $abs = $negative ? substr($norm, 1) : $norm;
        [$whole, $frac] = explode('.', $abs);
        $formatted = number_format((int) $whole, 0, '.', ',') . '.' . $frac;
        return ($negative ? '-RM ' : 'RM ') . $formatted;
    }
}
