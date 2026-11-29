<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class DateParam
{
    /** Parse a strict Y-m-d string, or null for anything else (including rollovers such as 2026-02-31). */
    public static function parse(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
