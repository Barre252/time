<?php

namespace App\Http\Controllers;

use App\Services\DayTimeline;
use App\Support\DateParam;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DayController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $date = DateParam::parse($request->query('date')) ?? $now->startOfDay();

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
}
