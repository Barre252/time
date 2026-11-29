<?php

namespace App\Models;

use App\Models\Concerns\HasHourRange;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PlanSeriesFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A recurring planned task. Weekly series repeat on the weekdays in the
 * `weekdays` bitmask (bit 0 = Sunday), every `interval_weeks` weeks counted
 * from the week of `starts_on`. Monthly series repeat on the day of month of
 * `starts_on` (the last day in shorter months).
 */
class PlanSeries extends Model
{
    /** @use HasFactory<PlanSeriesFactory> */
    use HasFactory, HasHourRange;

    public const WEEKLY = 'weekly';

    public const MONTHLY = 'monthly';

    public const EVERY_DAY = 0b1111111;

    protected $table = 'plan_series';

    protected $fillable = ['category_id', 'title', 'hour', 'end_hour', 'frequency', 'weekdays', 'interval_weeks', 'starts_on', 'ends_on'];

    protected $attributes = ['frequency' => self::WEEKLY, 'weekdays' => self::EVERY_DAY, 'interval_weeks' => 1];

    // starts_on / ends_on are plain Y-m-d strings, like plan_tasks.date.

    protected function casts(): array
    {
        return [
            'hour' => 'integer',
            'end_hour' => 'integer',
            'weekdays' => 'integer',
            'interval_weeks' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(PlanTask::class, 'series_id');
    }

    public function startDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', substr((string) $this->starts_on, 0, 10));
    }

    public function endDate(): ?CarbonImmutable
    {
        return $this->ends_on ? CarbonImmutable::createFromFormat('!Y-m-d', substr((string) $this->ends_on, 0, 10)) : null;
    }

    public function isActiveOn(CarbonInterface $date): bool
    {
        $key = $date->format('Y-m-d');

        return $key >= $this->startDate()->format('Y-m-d')
            && ($this->ends_on === null || $key <= $this->endDate()->format('Y-m-d'));
    }

    /** Does the series have an occurrence on this calendar day? */
    public function occursOn(CarbonInterface $date): bool
    {
        if (! $this->isActiveOn($date)) {
            return false;
        }

        $date = CarbonImmutable::instance($date)->startOfDay();
        $start = $this->startDate();

        if ($this->frequency === self::MONTHLY) {
            return $date->day === min($start->day, $date->daysInMonth);
        }

        if (! ($this->weekdays & (1 << $date->dayOfWeek))) {
            return false;
        }

        $interval = max(1, $this->interval_weeks);
        if ($interval === 1) {
            return true;
        }

        $weekStart = self::weekStart();
        $weeks = intdiv((int) round($start->startOfWeek($weekStart)->diffInDays($date->startOfWeek($weekStart))), 7);

        return $weeks % $interval === 0;
    }

    public function hasEnded(CarbonInterface $today): bool
    {
        return $this->ends_on !== null && $this->endDate()->format('Y-m-d') < $today->format('Y-m-d');
    }

    /** The repeat option the forms use for this series. */
    public function repeatOption(): string
    {
        return match (true) {
            $this->frequency === self::MONTHLY => 'monthly',
            $this->weekdays === self::EVERY_DAY && $this->interval_weeks === 1 => 'daily',
            $this->interval_weeks === 2 => 'biweekly',
            default => 'weekly',
        };
    }

    /** @return list<int> weekday numbers (0 = Sunday) in the bitmask */
    public function weekdayList(): array
    {
        return array_values(array_filter(range(0, 6), fn ($d) => (bool) ($this->weekdays & (1 << $d))));
    }

    /** Human description, e.g. "Every day", "Mon, Wed, Fri", "Every 2 weeks on Sat", "Monthly on the 5th". */
    public function describe(): string
    {
        if ($this->frequency === self::MONTHLY) {
            $day = $this->startDate()->day;

            return 'Monthly on the '.$day.self::ordinalSuffix($day);
        }

        $days = $this->weekdayList();
        $names = array_map(fn ($d) => self::dayName($d), self::orderWeekdays($days));

        $text = match (true) {
            count($days) === 7 => 'Every day',
            $days === [1, 2, 3, 4, 5] => 'Weekdays',
            $days === [0, 6] => 'Weekends',
            default => implode(', ', $names),
        };

        if ($this->interval_weeks > 1) {
            return 'Every '.$this->interval_weeks.' weeks · '.$text;
        }

        return count($days) === 1 ? 'Every '.$names[0] : $text;
    }

    public static function weekStart(): int
    {
        return ((int) config('hourtrack.week_start', 1)) % 7;
    }

    /** @param list<int> $days  sorted so the configured first day of the week comes first */
    public static function orderWeekdays(array $days): array
    {
        $start = self::weekStart();
        usort($days, fn ($a, $b) => (($a - $start + 7) % 7) <=> (($b - $start + 7) % 7));

        return $days;
    }

    public static function dayName(int $day): string
    {
        return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][$day];
    }

    private static function ordinalSuffix(int $n): string
    {
        if (in_array($n % 100, [11, 12, 13], true)) {
            return 'th';
        }

        return match ($n % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }
}
