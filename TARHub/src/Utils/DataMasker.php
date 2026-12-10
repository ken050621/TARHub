<?php

declare(strict_types=1);

namespace App\Utils;

final class DataMasker
{
    public static function maskBankAccount(string $account): string
    {
        $clean = preg_replace('/\s+/', '', $account) ?? $account;
        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - 4) . substr($clean, -4);
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $prefix = strlen($local) > 2 ? substr($local, 0, 2) : substr($local, 0, 1);
        return $prefix . '***@' . $parts[1];
    }

    /**
     * Neutralizes spreadsheet formula injection (=, +, -, @, tab, CR) for CSV exports.
     */
    public static function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
