<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Breaks one calendar day into per-hour and per-category time.
 *
 * Entries that cross midnight are clipped to the day, and a running entry
 * counts up to "now". All maths is done on Unix timestamps.
 */
class DayTimeline
{
    public const UNCATEGORIZED = 'none';

    /** @var array<int, array{seconds:int, coverage:float, dominant:?string, byCategory:array<string,int>}> */
    public array $hours = [];

    /** @var array<string, array{key:string, name:string, color:string, seconds:int}> */
    public array $totals = [];

    /** @var Collection<int, array{entry:Entry, start:CarbonImmutable, end:CarbonImmutable, seconds:int}> */
    public Collection $segments;

    public int $trackedSeconds = 0;

    public int $unloggedSeconds = 0;

    public readonly CarbonImmutable $dayStart;

    public readonly CarbonImmutable $dayEnd;

    /**
     * @param  iterable<Entry>  $entries  entries that may overlap the day (others are ignored)
     */
    public function __construct(CarbonInterface $date, iterable $entries, ?CarbonInterface $now = null)
    {
        $now = CarbonImmutable::instance($now ?? now());
        $this->dayStart = CarbonImmutable::instance($date)->startOfDay();
        $this->dayEnd = $this->dayStart->addDay();

        $dayStartTs = $this->dayStart->getTimestamp();
        $dayEndTs = $this->dayEnd->getTimestamp();
        $nowTs = $now->getTimestamp();

        for ($h = 0; $h < 24; $h++) {
            $this->hours[$h] = ['seconds' => 0, 'coverage' => 0.0, 'dominant' => null, 'byCategory' => []];
        }

        $segments = [];
        $intervals = [];

        foreach ($entries as $entry) {
            $startTs = max($entry->started_at->getTimestamp(), $dayStartTs);
            $endTs = min($entry->ended_at?->getTimestamp() ?? $nowTs, $dayEndTs);

            // Skip entries outside the day; keep a timer that was started this very second.
            if ($endTs < $startTs || ($endTs === $startTs && ! $entry->isRunning())) {
                continue;
            }

            $key = $entry->category ? (string) $entry->category_id : self::UNCATEGORIZED;
            $this->addTotal($key, $entry->category, $endTs - $startTs);

            // Split the clipped segment into hour buckets.
            for ($h = intdiv($startTs - $dayStartTs, 3600); $h < 24; $h++) {
                $hourStart = $dayStartTs + $h * 3600;
                $hourEnd = $hourStart + 3600;
                if ($hourStart >= $endTs) {
                    break;
                }
                $overlap = min($endTs, $hourEnd) - max($startTs, $hourStart);
                if ($overlap > 0) {
                    $this->hours[$h]['seconds'] += $overlap;
                    $this->hours[$h]['byCategory'][$key] = ($this->hours[$h]['byCategory'][$key] ?? 0) + $overlap;
                }
            }

            $segments[] = [
                'entry' => $entry,
                'start' => CarbonImmutable::createFromTimestamp($startTs, $this->dayStart->getTimezone()),
                'end' => CarbonImmutable::createFromTimestamp($endTs, $this->dayStart->getTimezone()),
                'seconds' => $endTs - $startTs,
            ];
            $intervals[] = [$startTs, $endTs];
        }

        foreach ($this->hours as $h => $hour) {
            if ($hour['byCategory']) {
                arsort($this->hours[$h]['byCategory']);
                $this->hours[$h]['dominant'] = array_key_first($this->hours[$h]['byCategory']);
                $this->hours[$h]['coverage'] = min(1.0, $hour['seconds'] / 3600);
            }
        }

        uasort($this->totals, fn ($a, $b) => $b['seconds'] <=> $a['seconds']);

        // Tracked time is the union of intervals, so overlapping entries are not counted twice.
        $this->trackedSeconds = self::unionSeconds($intervals);
        $elapsed = max(0, min($nowTs, $dayEndTs) - $dayStartTs);
        $this->unloggedSeconds = max(0, $elapsed - $this->trackedSeconds);

        $this->segments = collect($segments)->sortBy(fn ($s) => $s['start']->getTimestamp())->values();
    }

    public static function forUser(User $user, CarbonInterface $date, ?CarbonInterface $now = null): self
    {
        $start = CarbonImmutable::instance($date)->startOfDay();

        $entries = $user->entries()
            ->with('category')
            ->overlapping($start, $start->addDay())
            ->orderBy('started_at')
            ->get();

        return new self($start, $entries, $now);
    }

    /**
     * Per-hour data for the ring tooltip: dominant color plus a minute
     * breakdown by category.
     *
     * @return array<int, array{hour:int, label:string, color:?string, coverage:float, tracked:int, unlogged:int, items:array<int, array{name:string, color:string, minutes:int}>}>
     */
    public function hourDetails(): array
    {
        $details = [];

        foreach ($this->hours as $h => $hour) {
            $items = [];
            foreach ($hour['byCategory'] as $key => $seconds) {
                $cat = $this->category((string) $key);
                $items[] = ['name' => $cat['name'], 'color' => $cat['color'], 'minutes' => (int) round($seconds / 60)];
            }

            $tracked = (int) round(min(3600, $hour['seconds']) / 60);
            $details[] = [
                'hour' => $h,
                'label' => sprintf('%02d:00–%02d:00', $h, ($h + 1) % 24),
                'color' => $hour['dominant'] !== null ? $this->category((string) $hour['dominant'])['color'] : null,
                'coverage' => round($hour['coverage'], 3),
                'tracked' => $tracked,
                'unlogged' => max(0, 60 - $tracked),
                'items' => $items,
            ];
        }

        return $details;
    }

    /** Look up name/color for a category key (from totals). */
    public function category(string $key): array
    {
        return $this->totals[$key] ?? ['key' => $key, 'name' => 'Uncategorized', 'color' => Category::UNCATEGORIZED_COLOR, 'seconds' => 0];
    }

    private function addTotal(string $key, ?Category $category, int $seconds): void
    {
        if (! isset($this->totals[$key])) {
            $this->totals[$key] = [
                'key' => $key,
                'name' => $category?->name ?? 'Uncategorized',
                'color' => $category?->color ?? Category::UNCATEGORIZED_COLOR,
                'seconds' => 0,
            ];
        }
        $this->totals[$key]['seconds'] += $seconds;
    }

    /** @param  array<int, array{0:int, 1:int}>  $intervals */
    public static function unionSeconds(array $intervals): int
    {
        usort($intervals, fn ($a, $b) => $a[0] <=> $b[0]);
        $total = 0;
        $curStart = $curEnd = null;

        foreach ($intervals as [$s, $e]) {
            if ($curEnd === null || $s > $curEnd) {
                if ($curEnd !== null) {
                    $total += $curEnd - $curStart;
                }
                [$curStart, $curEnd] = [$s, $e];
            } else {
                $curEnd = max($curEnd, $e);
            }
        }

        return $total + ($curEnd !== null ? $curEnd - $curStart : 0);
    }
}
