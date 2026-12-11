<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

final class Clock
{
    private const TZ = 'Asia/Kuala_Lumpur';

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(self::TZ));
    }

    public static function ifaTimestamp(): string
    {
        return self::now()->format('Y-m-d H:i:s');
    }
}
