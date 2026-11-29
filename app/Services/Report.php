<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Hours per category over the last N days (including today), with a
 * per-day breakdown for stacked bars.
 */
class Report
{
    /** @var array<int, array{date:CarbonImmutable, seconds:int, byCategory:array<string,int>}> */
    public array $daily = [];

    /** @var array<string, array{key:string, name:string, color:string, seconds:int, share:float}> */
    public array $totals = [];

    public int $totalSeconds = 0;

    public int $maxDaySeconds = 0;

    public function __construct(public readonly int $days, public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function forUser(User $user, int $days, CarbonInterface $now): self
    {
        $now = CarbonImmutable::instance($now);

        return self::forRange($user, $now->startOfDay()->subDays($days - 1), $days, $now);
    }

    /** $days calendar days starting at $from. A running timer counts up to $now; later days are empty. */
    public static function forRange(User $user, CarbonInterface $from, int $days, CarbonInterface $now): self
    {
        $now = CarbonImmutable::instance($now);
        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = $from->addDays($days);
        $report = new self($days, $from, $to);

        // One query for the whole range; each day clips its own slice.
        $entries = $user->entries()->with('category')->overlapping($from, $to)->orderBy('started_at')->get();

        for ($day = $from; $day < $to; $day = $day->addDay()) {
            $timeline = new DayTimeline($day, $entries, $now);
            $byCategory = [];

            foreach ($timeline->totals as $key => $total) {
                $byCategory[$key] = $total['seconds'];
                $report->totals[$key] ??= ['key' => $key, 'name' => $total['name'], 'color' => $total['color'], 'seconds' => 0, 'share' => 0.0];
                $report->totals[$key]['seconds'] += $total['seconds'];
            }

            $daySeconds = array_sum($byCategory);
            $report->maxDaySeconds = max($report->maxDaySeconds, $daySeconds);
            $report->daily[] = ['date' => $day, 'seconds' => $daySeconds, 'byCategory' => $byCategory];
        }

        uasort($report->totals, fn ($a, $b) => $b['seconds'] <=> $a['seconds']);
        $report->totalSeconds = array_sum(array_column($report->totals, 'seconds'));

        foreach ($report->totals as $key => $total) {
            $report->totals[$key]['share'] = $report->totalSeconds > 0 ? $total['seconds'] / $report->totalSeconds * 100 : 0.0;
        }

        return $report;
    }

    public function dailyAverageSeconds(): int
    {
        return intdiv($this->totalSeconds, max(1, $this->days));
    }
}
