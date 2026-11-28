<?php

namespace App\Http\Controllers;

use App\Services\Report;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public const RANGES = [7, 30];

    public function index(Request $request): View
    {
        $days = (int) $request->query('days', 7);
        if (! in_array($days, self::RANGES, true)) {
            $days = 7;
        }

        $report = Report::forUser($request->user(), $days, CarbonImmutable::now());

        return view('reports', ['report' => $report, 'days' => $days, 'ranges' => self::RANGES]);
    }
}
