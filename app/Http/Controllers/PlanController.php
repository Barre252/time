<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Services\Recurrence;
use App\Support\DateParam;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The 24-hour daily planner. */
class PlanController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $date = DateParam::parse($request->query('date')) ?? $now->startOfDay();

        Recurrence::materialize($user, $date, $date);

        $tasks = $user->planTasks()
            ->with('category', 'series')
            ->where('date', $date->format('Y-m-d'))
            ->orderBy('hour')
            ->orderBy('id')
            ->get();

        return view('plan', [
            'date' => $date,
            'now' => $now,
            'isToday' => $date->isSameDay($now),
            'prev' => $date->subDay()->format('Y-m-d'),
            'next' => $date->addDay()->format('Y-m-d'),
            'byHour' => $tasks->groupBy('hour'),
            'counts' => self::counts($tasks),
            'categories' => $user->categories()->get(),
        ]);
    }

    /** @return array<string, int> status value => count, plus 'total' */
    public static function counts(iterable $tasks): array
    {
        $counts = array_fill_keys(TaskStatus::values(), 0);
        $total = 0;
        foreach ($tasks as $task) {
            $counts[$task->status->value]++;
            $total++;
        }

        return $counts + ['total' => $total];
    }
}
