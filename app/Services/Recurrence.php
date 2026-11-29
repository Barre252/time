<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\PlanSeries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Turns recurring series into per-day plan_tasks rows.
 *
 * Occurrences are created lazily, the first time a day is shown (planner,
 * calendar, weekly review), so each day's occurrence has its own status.
 * The unique (series_id, date) index makes this idempotent, and a removed
 * occurrence stays soft-deleted so it is not created again.
 */
class Recurrence
{
    /** Longest range materialized in one call; the calendar grid is at most 42 days. */
    public const MAX_DAYS = 62;

    /** Repeat options offered by the forms (besides "Doesn't repeat"). */
    public const OPTIONS = [
        'daily' => 'Every day',
        'weekly' => 'Every week on…',
        'biweekly' => 'Every 2 weeks on…',
        'monthly' => 'Every month',
    ];

    /** Create the missing occurrences of the user's series for the days from $from to $to (inclusive). */
    public static function materialize(User $user, CarbonInterface $from, CarbonInterface $to): void
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = CarbonImmutable::instance($to)->startOfDay();
        if ($to->lt($from)) {
            return;
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            $to = $from->addDays(self::MAX_DAYS);
        }

        $series = $user->planSeries()
            ->where('starts_on', '<=', $to->format('Y-m-d'))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $from->format('Y-m-d')))
            ->get();

        if ($series->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];
        foreach ($series as $s) {
            for ($day = $from; $day->lte($to); $day = $day->addDay()) {
                if ($s->occursOn($day)) {
                    $rows[] = [
                        'user_id' => $user->id,
                        'series_id' => $s->id,
                        'category_id' => $s->category_id,
                        'date' => $day->format('Y-m-d'),
                        'hour' => $s->hour,
                        'end_hour' => $s->end_hour,
                        'title' => $s->title,
                        'status' => TaskStatus::Todo->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('plan_tasks')->insertOrIgnore($chunk);
        }
    }

    /**
     * Series attributes for a repeat option from the forms.
     *
     * @param  list<int|string>  $weekdays  0 = Sunday ... 6 = Saturday
     * @return array{frequency:string, weekdays:int, interval_weeks:int}
     */
    public static function attributes(string $repeat, array $weekdays, CarbonInterface $start): array
    {
        $mask = 0;
        foreach ($weekdays as $d) {
            $mask |= 1 << ((int) $d);
        }

        return match ($repeat) {
            'daily' => ['frequency' => PlanSeries::WEEKLY, 'weekdays' => PlanSeries::EVERY_DAY, 'interval_weeks' => 1],
            'weekly' => ['frequency' => PlanSeries::WEEKLY, 'weekdays' => $mask ?: 1 << $start->dayOfWeek, 'interval_weeks' => 1],
            'biweekly' => ['frequency' => PlanSeries::WEEKLY, 'weekdays' => $mask ?: 1 << $start->dayOfWeek, 'interval_weeks' => 2],
            'monthly' => ['frequency' => PlanSeries::MONTHLY, 'weekdays' => 0, 'interval_weeks' => 1],
        };
    }

    /**
     * Remove the not-yet-started occurrences on or after $from, so they are
     * recreated from the series as it is now. Occurrences whose status was
     * already set (done, skipped, in progress) are kept as they are, and so
     * are occurrences the user removed (soft-deleted), so they stay removed.
     */
    public static function resetUpcoming(PlanSeries $series, CarbonInterface $from): void
    {
        $series->tasks()
            ->where('date', '>=', $from->format('Y-m-d'))
            ->where('status', TaskStatus::Todo->value)
            ->forceDelete();
    }
}
