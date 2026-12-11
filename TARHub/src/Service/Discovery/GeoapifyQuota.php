<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace App\Service\Discovery;

final readonly class GeoapifyQuota
{
    public function __construct(private string $file)
    {
    }

    public function reserve(float $now): bool
    {
        $file = @fopen($this->file, 'c+b');
        if ($file === false) {
            return false;
        }

        try {
            if (!flock($file, LOCK_EX)) {
                return false;
            }
            $contents = stream_get_contents($file);
            $previous = $contents === '' ? [] : json_decode((string) $contents, true);
            if (!is_array($previous)) {
                return false;
            }
            $recent = array_values(array_filter($previous, static fn ($at): bool => is_numeric($at) && $at > $now - 86400));
            $lastSecond = array_filter(array_slice($recent, -5), static fn ($at): bool => $at > $now - 1);
            if (count($recent) >= 3000 || count($lastSecond) >= 5) {
                return false;
            }

            $recent[] = $now;
            $updated = json_encode($recent, JSON_THROW_ON_ERROR);
            rewind($file);
            return fwrite($file, $updated) === strlen($updated) && ftruncate($file, strlen($updated)) && fflush($file);
        } finally {
            fclose($file);
        }
    }
}
