<?php

namespace App\Http\Controllers;

use App\Services\DayTimeline;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DayController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $date = $this->parseDate($request->query('date')) ?? $now->startOfDay();

        $timeline = DayTimeline::forUser($user, $date, $now);
        $running = $user->entries()->running()->with('category')->latest('started_at')->first();

        return view('day', [
            'date' => $date,
            'now' => $now,
            'isToday' => $date->isSameDay($now),
            'prev' => $date->subDay()->format('Y-m-d'),
            'next' => $date->addDay()->format('Y-m-d'),
            'timeline' => $timeline,
            'running' => $running,
            'categories' => $user->categories()->get(),
        ]);
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        // Reject rollovers such as 2026-02-31.
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
