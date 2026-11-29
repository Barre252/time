<?php

namespace App\Models\Concerns;

/**
 * A start hour (`hour`, 0-23) and an optional end hour (`end_hour`, 1-24,
 * exclusive), so 8 → 10 means 08:00–10:00 and covers the 08 and 09 slots.
 */
trait HasHourRange
{
    public function lastHour(): int
    {
        return $this->end_hour !== null ? max($this->hour, $this->end_hour - 1) : $this->hour;
    }

    /** @return list<int> hour slots the task covers */
    public function coveredHours(): array
    {
        return range($this->hour, $this->lastHour());
    }

    /** "08:00" or "08:00–10:00". */
    public function timeLabel(): string
    {
        $start = sprintf('%02d:00', $this->hour);

        return $this->end_hour !== null ? $start.'–'.sprintf('%02d:00', $this->end_hour) : $start;
    }
}
