<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Services\Recurrence;
use App\Support\DateParam;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Month calendar of planned tasks, with the selected day's tasks managed below it. */
class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $selected = DateParam::parse($request->query('date')) ?? $now->startOfDay();

        $monthStart = $selected->startOfMonth();
        $weekStart = ((int) config('hourtrack.week_start', 1)) % 7;
        $gridStart = $monthStart->startOfWeek($weekStart);
        $gridEnd = $selected->endOfMonth()->startOfDay()->endOfWeek(($weekStart + 6) % 7)->startOfDay();

        Recurrence::materialize($user, $gridStart, $gridEnd);

        // Per-day status counts for every day visible in the grid.
        $rows = $user->planTasks()
            ->whereBetween('date', [$gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d')])
            ->selectRaw('date, status, count(*) as n')
            ->groupBy('date', 'status')
            ->toBase()
            ->get();

        $stats = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->date, 0, 10);
            $stats[$key] ??= array_fill_keys(TaskStatus::values(), 0) + ['total' => 0];
            if (isset($stats[$key][$row->status])) {
                $stats[$key][$row->status] += (int) $row->n;
            }
            $stats[$key]['total'] += (int) $row->n;
        }

        $days = [];
        for ($day = $gridStart; $day <= $gridEnd; $day = $day->addDay()) {
            $days[] = $day;
        }
        $weeks = array_chunk($days, 7);

        $tasks = $user->planTasks()
            ->with('category', 'series')
            ->where('date', $selected->format('Y-m-d'))
            ->orderBy('hour')
            ->orderBy('id')
            ->get();

        $weekdays = [];
        for ($i = 0; $i < 7; $i++) {
            $weekdays[] = $gridStart->addDays($i)->format('D');
        }

        return view('calendar', [
            'now' => $now,
            'selected' => $selected,
            'month' => $monthStart,
            'prevMonth' => $selected->subMonthNoOverflow()->format('Y-m-d'),
            'nextMonth' => $selected->addMonthNoOverflow()->format('Y-m-d'),
            'weeks' => $weeks,
            'weekdays' => $weekdays,
            'stats' => $stats,
            'tasks' => $tasks,
            'counts' => PlanController::counts($tasks),
            'categories' => $user->categories()->get(),
        ]);
    }
}
