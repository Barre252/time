<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Http\Controllers\PlanController;
use App\Models\Category;
use App\Models\PlanTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Everything the home page shows about one day's plan: progress, now/next, and planned vs tracked time. */
class TodayPlan
{
    /** @var array<string, int> status => count, plus 'total' */
    public array $counts;

    /** Current hour on today's page, null on other days. */
    public ?int $nowHour;

    /** @var Collection<int, PlanTask> tasks covering the current hour */
    public Collection $now;

    public ?PlanTask $next;

    public int $plannedSeconds = 0;

    /** @var list<array{name:string, color:string, planned:int, tracked:int}> */
    public array $byCategory = [];

    /**
     * @param  Collection<int, PlanTask>  $tasks  the day's tasks, ordered by hour
     */
    public function __construct(public readonly Collection $tasks, DayTimeline $timeline, CarbonImmutable $date, CarbonImmutable $now)
    {
        $this->counts = PlanController::counts($tasks);
        $this->nowHour = $date->isSameDay($now) ? (int) $now->format('G') : null;

        $open = fn (PlanTask $t) => in_array($t->status, [TaskStatus::Todo, TaskStatus::Doing], true);

        $this->now = $this->nowHour === null ? collect() : $tasks
            ->filter(fn (PlanTask $t) => in_array($this->nowHour, $t->coveredHours(), true))
            ->values();

        $this->next = $this->nowHour === null
            ? $tasks->first($open)
            : $tasks->first(fn (PlanTask $t) => $t->hour > $this->nowHour && $open($t));

        // Planned time per category (a task without a finish time counts as one hour).
        $rows = [];
        foreach ($tasks as $task) {
            if ($task->status === TaskStatus::Skipped) {
                continue;
            }
            $seconds = count($task->coveredHours()) * 3600;
            $this->plannedSeconds += $seconds;
            $key = $task->category_id ? (string) $task->category_id : DayTimeline::UNCATEGORIZED;
            $rows[$key] ??= [
                'name' => $task->category->name ?? 'Uncategorized',
                'color' => $task->category->color ?? Category::UNCATEGORIZED_COLOR,
                'planned' => 0,
                'tracked' => 0,
            ];
            $rows[$key]['planned'] += $seconds;
        }

        foreach ($timeline->totals as $key => $total) {
            $rows[$key] ??= ['name' => $total['name'], 'color' => $total['color'], 'planned' => 0, 'tracked' => 0];
            $rows[$key]['tracked'] += $total['seconds'];
        }

        uasort($rows, fn ($a, $b) => max($b['planned'], $b['tracked']) <=> max($a['planned'], $a['tracked']));
        $this->byCategory = array_values($rows);
    }

    public function remaining(): int
    {
        return $this->counts['todo'] + $this->counts['doing'];
    }

    public function percentDone(): int
    {
        return $this->counts['total'] ? (int) round($this->counts['done'] / $this->counts['total'] * 100) : 0;
    }

    /** CSS conic-gradient stops for the progress ring: done, in progress, skipped, then the rest. */
    public function ringGradient(): string
    {
        $total = max(1, $this->counts['total']);
        $stops = [];
        $at = 0.0;
        foreach (['done' => 'var(--s-done)', 'doing' => 'var(--s-doing)', 'skipped' => 'var(--s-skipped)'] as $status => $color) {
            $end = $at + $this->counts[$status] / $total * 100;
            if ($end > $at) {
                $stops[] = sprintf('%s %.2f%% %.2f%%', $color, $at, $end);
            }
            $at = $end;
        }
        $stops[] = sprintf('var(--ring-empty) %.2f%% 100%%', $at);

        return 'conic-gradient('.implode(', ', $stops).')';
    }
}
