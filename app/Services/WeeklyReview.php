<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Http\Controllers\PlanController;
use App\Models\PlanSeries;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** One week of planned tasks (done vs skipped) and tracked hours by category. */
class WeeklyReview
{
    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end; // last day of the week (inclusive)

    /** @var array<string, int> status => count, plus 'total' */
    public array $counts;

    /** @var list<array{date:CarbonImmutable, counts:array<string,int>, seconds:int}> */
    public array $days = [];

    /** @var Collection<int, PlanTask> */
    public Collection $skipped;

    /** @var Collection<int, PlanTask> past days' tasks still "to do" or "in progress" */
    public Collection $open;

    /** @var list<array{series:PlanSeries, done:int, skipped:int, total:int}> */
    public array $recurring = [];

    public Report $tracked;

    public int $previousTrackedSeconds;

    public int $previousDone;

    public function __construct(User $user, CarbonInterface $anyDay, CarbonInterface $now)
    {
        $now = CarbonImmutable::instance($now);
        $this->start = CarbonImmutable::instance($anyDay)->startOfDay()->startOfWeek(PlanSeries::weekStart());
        $this->end = $this->start->addDays(6);
        $todayKey = $now->format('Y-m-d');

        Recurrence::materialize($user, $this->start, $this->end);

        $tasks = $user->planTasks()
            ->with('category', 'series')
            ->whereBetween('date', [$this->start->format('Y-m-d'), $this->end->format('Y-m-d')])
            ->orderBy('date')
            ->orderBy('hour')
            ->orderBy('id')
            ->get();

        $this->counts = PlanController::counts($tasks);
        $this->tracked = Report::forRange($user, $this->start, 7, $now);

        $byDate = $tasks->groupBy(fn (PlanTask $t) => substr((string) $t->date, 0, 10));
        foreach ($this->tracked->daily as $i => $day) {
            $key = $day['date']->format('Y-m-d');
            $this->days[] = [
                'date' => $day['date'],
                'counts' => PlanController::counts($byDate->get($key, [])),
                'seconds' => $day['seconds'],
            ];
        }

        $this->skipped = $tasks->filter(fn (PlanTask $t) => $t->status === TaskStatus::Skipped)->values();
        $this->open = $tasks->filter(fn (PlanTask $t) => substr((string) $t->date, 0, 10) < $todayKey
            && in_array($t->status, [TaskStatus::Todo, TaskStatus::Doing], true))->values();

        foreach ($tasks->whereNotNull('series_id')->groupBy('series_id') as $occurrences) {
            $this->recurring[] = [
                'series' => $occurrences->first()->series,
                'done' => $occurrences->where('status', TaskStatus::Done)->count(),
                'skipped' => $occurrences->where('status', TaskStatus::Skipped)->count(),
                'total' => $occurrences->count(),
            ];
        }
        usort($this->recurring, fn ($a, $b) => [$a['series']->hour, $a['series']->title] <=> [$b['series']->hour, $b['series']->title]);

        // Last week, for a "vs last week" comparison.
        $prevStart = $this->start->subWeek();
        $this->previousTrackedSeconds = Report::forRange($user, $prevStart, 7, $now)->totalSeconds;
        $this->previousDone = $user->planTasks()
            ->whereBetween('date', [$prevStart->format('Y-m-d'), $prevStart->addDays(6)->format('Y-m-d')])
            ->where('status', TaskStatus::Done->value)
            ->count();
    }

    /** Done as a share of all planned tasks of the week, in percent; null if nothing was planned. */
    public function completionRate(): ?int
    {
        $total = $this->counts['total'];

        return $total ? (int) round($this->counts['done'] / $total * 100) : null;
    }

    /** @return list<array{key:string, name:string, color:string, seconds:int, share:float}> */
    public function topCategories(int $n = 3): array
    {
        return array_slice(array_values($this->tracked->totals), 0, $n);
    }
}
