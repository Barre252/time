<?php

namespace App\Http\Controllers;

use App\Models\PlanSeries;
use App\Services\WeeklyReview;
use App\Support\DateParam;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Weekly review: planned tasks done vs skipped, and tracked hours by category, for one week. */
class ReviewController extends Controller
{
    public function show(Request $request): View
    {
        $now = CarbonImmutable::now();
        $day = DateParam::parse($request->query('week')) ?? $now->startOfDay();
        $review = new WeeklyReview($request->user(), $day, $now);
        $thisWeek = $now->startOfDay()->startOfWeek(PlanSeries::weekStart());

        return view('review', [
            'review' => $review,
            'now' => $now,
            'isThisWeek' => $review->start->isSameDay($thisWeek),
            'isFuture' => $review->start->gt($thisWeek),
            'prev' => $review->start->subWeek()->format('Y-m-d'),
            'next' => $review->start->addWeek()->format('Y-m-d'),
        ]);
    }
}
