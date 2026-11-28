<?php

namespace App\Support;

class Duration
{
    /** 5400 => "1h 30m", 300 => "5m", 0 => "0m". */
    public static function format(int $seconds): string
    {
        $minutes = intdiv(max(0, $seconds), 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        if ($h === 0) {
            return "{$m}m";
        }

        return $m === 0 ? "{$h}h" : "{$h}h {$m}m";
    }

    public static function hours(int $seconds, int $precision = 1): string
    {
        return number_format($seconds / 3600, $precision);
    }
}
