@php
    use App\Support\Duration;
    $dense = $days > 7;
    $scale = max($report->maxDaySeconds, 3600);
@endphp
@extends('layouts.app', ['title' => 'Reports'])

@section('content')
<section class="card">
    <div class="report-head">
        <h1>Last {{ $days }} days</h1>
        <nav class="tabs" aria-label="Range">
            @foreach ($ranges as $range)
                <a href="{{ route('reports', ['days' => $range]) }}" @class(['active' => $range === $days])>{{ $range }} days</a>
            @endforeach
        </nav>
    </div>
    <p class="muted small">{{ $report->from->format('j M') }} – {{ $report->to->subDay()->format('j M Y') }}</p>

    <div class="stats">
        <div><span class="big">{{ Duration::hours($report->totalSeconds) }}h</span><span class="muted small">tracked</span></div>
        <div><span class="big">{{ Duration::format($report->dailyAverageSeconds()) }}</span><span class="muted small">daily average</span></div>
        <div><span class="big">{{ $report->totalSeconds ? round($report->totalSeconds / ($days * 86400) * 100) : 0 }}%</span><span class="muted small">of all hours</span></div>
    </div>
</section>

<section class="card">
    <h2>Per day</h2>
    <div @class(['chart', 'dense' => $dense]) role="img" aria-label="Stacked bar chart of tracked hours per day">
        @foreach ($report->daily as $day)
            <a class="col" href="{{ route('day', ['date' => $day['date']->format('Y-m-d')]) }}" title="{{ $day['date']->format('D j M') }}: {{ Duration::format($day['seconds']) }}">
                <div class="stack-bar" style="height: {{ round($day['seconds'] / $scale * 100, 2) }}%">
                    @foreach ($day['byCategory'] as $key => $seconds)
                        <span style="height: {{ $day['seconds'] ? round($seconds / $day['seconds'] * 100, 2) : 0 }}%; background: {{ $report->totals[$key]['color'] }}" title="{{ $report->totals[$key]['name'] }}: {{ Duration::format($seconds) }}"></span>
                    @endforeach
                </div>
            </a>
        @endforeach
    </div>
    <div class="chart-labels" aria-hidden="true">
        @foreach ($report->daily as $i => $day)
            <span>{{ $dense ? ($i % 5 === 0 || $loop->last ? $day['date']->format('j') : '') : $day['date']->format('D') }}</span>
        @endforeach
    </div>
    @if ($report->totals)
        <div class="legend">
            @foreach ($report->totals as $total)
                <span><i class="dot" style="background: {{ $total['color'] }}"></i>{{ $total['name'] }}</span>
            @endforeach
        </div>
    @endif
</section>

<section class="card">
    <h2>By category</h2>
    @if ($report->totals)
        <table class="share-table">
            <thead>
                <tr><th>Category</th><th class="num">Hours</th><th class="num">Per day</th><th class="num">Share</th></tr>
            </thead>
            <tbody>
                @foreach ($report->totals as $total)
                    <tr>
                        <td><span class="name"><span class="dot" style="background: {{ $total['color'] }}"></span>{{ $total['name'] }}</span></td>
                        <td class="num">{{ Duration::hours($total['seconds']) }}</td>
                        <td class="num">{{ Duration::format(intdiv($total['seconds'], $days)) }}</td>
                        <td class="num">{{ number_format($total['share'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Nothing tracked in this period.</p>
    @endif
</section>
@endsection
