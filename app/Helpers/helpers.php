<?php

use Carbon\Carbon;

if (! function_exists('jkt')) {
    /**
     * Convert a date/time value (assumed UTC if timezone-less) to Asia/Jakarta.
     */
    function jkt(DateTimeInterface|string|int|null $date = null): ?Carbon
    {
        if (func_num_args() === 0) {
            return Carbon::now('Asia/Jakarta');
        }

        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date)->setTimezone('Asia/Jakarta');
        }

        if (is_int($date)) {
            return Carbon::createFromTimestamp($date, 'UTC')->setTimezone('Asia/Jakarta');
        }

        return Carbon::parse($date, 'UTC')->setTimezone('Asia/Jakarta');
    }
}

if (! function_exists('jkt_today')) {
    /**
     * Get the start of today in Asia/Jakarta.
     */
    function jkt_today(): Carbon
    {
        return Carbon::today('Asia/Jakarta');
    }
}
