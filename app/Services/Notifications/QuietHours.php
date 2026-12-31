<?php

namespace App\Services\Notifications;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use InvalidArgumentException;

class QuietHours
{
    /**
     * Periksa apakah waktu yang diberikan berada di dalam rentang jam tenang [start, end).
     * Mendukung rentang di hari yang sama (mis. 13:00-15:00) maupun melewati tengah malam (mis. 22:00-06:00).
     * Tepat pada jam mulai = tenang (true); tepat pada jam selesai = tidak tenang (false).
     */
    public static function isQuiet(
        CarbonInterface|DateTimeInterface|string $time,
        string $start,
        string $end,
        string $timezone = 'Asia/Jakarta',
        bool $enabled = true,
    ): bool {
        if (! $enabled) {
            return false;
        }

        $startSec = self::parseTimeToSeconds($start);
        $endSec = self::parseTimeToSeconds($end);

        if ($startSec === $endSec) {
            return false;
        }

        $dt = $time instanceof CarbonInterface
            ? CarbonImmutable::instance($time)->setTimezone($timezone)
            : ($time instanceof DateTimeInterface
                ? CarbonImmutable::instance($time)->setTimezone($timezone)
                : CarbonImmutable::parse($time, $timezone)->setTimezone($timezone));

        $nowSec = ($dt->hour * 3600) + ($dt->minute * 60) + $dt->second;

        if ($startSec < $endSec) {
            return $nowSec >= $startSec && $nowSec < $endSec;
        }

        // Melewati tengah malam (contoh 22:00 sampai 06:00)
        return $nowSec >= $startSec || $nowSec < $endSec;
    }

    public static function isValidTimeString(string $hhmm): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', trim($hhmm)) === 1;
    }

    private static function parseTimeToSeconds(string $hhmm): int
    {
        $trimmed = trim($hhmm);
        if (! self::isValidTimeString($trimmed)) {
            throw new InvalidArgumentException("Format jam tenang tidak valid: {$hhmm}");
        }

        [$hour, $minute] = explode(':', $trimmed, 2);

        return ((int) $hour * 3600) + ((int) $minute * 60);
    }
}
