<?php

namespace App\Support;

/**
 * Geometry for the 24-hour ring. Midnight is at the top and time runs
 * clockwise; each hour is a 15 degree wedge.
 */
class Ring
{
    public const OUTER = 100;

    public const INNER = 58;

    public static function point(float $degrees, float $radius): array
    {
        $rad = deg2rad($degrees - 90);

        return [round($radius * cos($rad), 3), round($radius * sin($rad), 3)];
    }

    /** SVG path for the annular wedge of one hour (0-23). */
    public static function wedge(int $hour, float $inner = self::INNER, float $outer = self::OUTER, float $gap = 0.6): string
    {
        $a0 = $hour * 15 + $gap;
        $a1 = ($hour + 1) * 15 - $gap;
        [$x0, $y0] = self::point($a0, $outer);
        [$x1, $y1] = self::point($a1, $outer);
        [$x2, $y2] = self::point($a1, $inner);
        [$x3, $y3] = self::point($a0, $inner);

        return "M{$x0} {$y0} A{$outer} {$outer} 0 0 1 {$x1} {$y1} L{$x2} {$y2} A{$inner} {$inner} 0 0 0 {$x3} {$y3} Z";
    }

    /** Angle in degrees for a time of day given as seconds since midnight. */
    public static function angle(int $secondsSinceMidnight): float
    {
        return $secondsSinceMidnight / 86400 * 360;
    }
}
