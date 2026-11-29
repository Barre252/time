@php
    use App\Support\Duration;
    $r = $review;
    $rate = $r->completionRate();
    $tracked = $r->tracked->totalSeconds;
    $trackedDelta = $tracked - $r->previousTrackedSeconds;
    $doneDelta = $r->counts['done'] - $r->previousDone;
    $sameYear = $r->start->year === $r->end->year;
    $range = $r->start->format($sameYear ? 'j M' : 'j M Y').' – '.$r->end->format('j M Y');
    $maxDay = max(1, ...array_map(fn ($d) => $d['counts']['total'], $r->days));
    $delta = fn (int $v, string $text) => $v === 0 ? 'same as last week' : ($v > 0 ? '+' : '−').$text.' vs last week';
@endphp
@extends('layouts.app', ['title' => 'Weekly review · '.$range])

@section('content')

<nav class="daynav" aria-label="Week navigation">
    <a class="btn icon" href="{{ route('review', ['week' => $prev]) }}" aria-label="Previous week">‹</a>
    <div class="daynav-date review-range">
        <strong>{{ $range }}</strong>
        <span class="daynav-label">{{ $isThisWeek ? 'This week' : ($isFuture ? 'Upcoming week' : 'Week '.$r->start->isoWeek) }}</span>
    </div>
    @unless ($isThisWeek)
        <a class="btn" href="{{ route('review') }}">This week</a>
    @endunless
    <a class="btn icon" href="{{ route('review', ['week' => $next]) }}" aria-label="Next week">›</a>
</nav>

<section class="card">
    <div class="report-head">
        <h1>Weekly review</h1>
        <a class="small" href="{{ route('reports') }}">Reports</a>
    </div>

    <div class="stats review-stats">
        <div>
            <span class="big">{{ $r->counts['done'] }}<span class="muted small">/{{ $r->counts['total'] }}</span></span>
            <span class="muted small">tasks done</span>
        </div>
        <div>
            <span class="big">{{ $r->counts['skipped'] }}</span>
            <span class="muted small">skipped</span>
        </div>
        <div>
            <span class="big">{{ Duration::hours($tracked) }}h</span>
            <span class="muted small">tracked</span>
        </div>
    </div>
    <p class="muted small review-deltas">
        @if ($rate !== null){{ $rate }}% of planned tasks done · @endif
        Done: {{ $delta($doneDelta, (string) abs($doneDelta)) }} · Tracked: {{ $delta($trackedDelta, Duration::format(abs($trackedDelta))) }}
    </p>
</section>

<section class="card">
    <h2>Planned tasks</h2>
    @if ($r->counts['total'])
        @include('partials.plan-progress', ['counts' => $r->counts])

        <ol class="week-days" aria-label="Tasks per day">
            @foreach ($r->days as $day)
                @php($c = $day['counts'])
                <li @class(['today' => $day['date']->isSameDay($now)])>
                    <a href="{{ route('plan', ['date' => $day['date']->format('Y-m-d')]) }}" aria-label="{{ $day['date']->format('l j F') }}: {{ $c['done'] }} of {{ $c['total'] }} done, {{ $c['skipped'] }} skipped">
                        <span class="wd">{{ $day['date']->format('D') }}</span>
                        <span class="wd-bar" style="height: {{ round(max($c['total'], 0) / $maxDay * 100, 2) }}%">
                            @foreach (['done', 'doing', 'todo', 'skipped'] as $s)
                                @if ($c[$s])<span class="s-{{ $s }}" style="height: {{ round($c[$s] / $c['total'] * 100, 2) }}%"></span>@endif
                            @endforeach
                        </span>
                        <span class="wd-count">{{ $c['total'] ? $c['done'].'/'.$c['total'] : '–' }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    @else
        <p class="muted">Nothing was planned this week. <a href="{{ route('plan') }}">Open the planner</a>.</p>
    @endif
</section>

@if ($r->recurring)
    <section class="card">
        <div class="plan-head">
            <h2>Repeating tasks</h2>
            <a class="small" href="{{ route('plan-series.index') }}">Manage</a>
        </div>
        <ul class="habit-list">
            @foreach ($r->recurring as $row)
                @php($pct = $row['total'] ? round($row['done'] / $row['total'] * 100) : 0)
                <li>
                    <div class="habit-name">
                        <span>{{ $row['series']->title }}</span>
                        <span class="muted small">{{ sprintf('%02d:00', $row['series']->hour) }} · {{ $row['series']->describe() }}</span>
                    </div>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $pct }}%; background: var(--s-done)"></span></span>
                    <span class="bar-val">{{ $row['done'] }}/{{ $row['total'] }}@if ($row['skipped']) <span class="muted small">· {{ $row['skipped'] }} skipped</span>@endif</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($r->skipped->isNotEmpty() || $r->open->isNotEmpty())
    <section class="card">
        @if ($r->skipped->isNotEmpty())
            <h2>Skipped ({{ $r->skipped->count() }})</h2>
            <ul class="review-tasks">
                @foreach ($r->skipped as $task)
                    @include('partials.review-task', ['task' => $task])
                @endforeach
            </ul>
        @endif
        @if ($r->open->isNotEmpty())
            <h2 @class(['mt' => $r->skipped->isNotEmpty()])>Not marked ({{ $r->open->count() }})</h2>
            <p class="muted small">Past days' tasks still “To do” or “In progress”. Tap one to update it.</p>
            <ul class="review-tasks">
                @foreach ($r->open as $task)
                    @include('partials.review-task', ['task' => $task])
                @endforeach
            </ul>
        @endif
    </section>
@endif

<section class="card">
    <h2>Tracked hours by category</h2>
    @if ($r->tracked->totals)
        <div class="top-cats">
            @foreach ($r->topCategories(3) as $i => $cat)
                <div class="top-cat" style="--c: {{ $cat['color'] }}">
                    <span class="muted small">#{{ $i + 1 }}</span>
                    <strong class="top-cat-name"><span class="dot" style="background: {{ $cat['color'] }}"></span>{{ $cat['name'] }}</strong>
                    <span class="big">{{ Duration::hours($cat['seconds']) }}h</span>
                    <span class="muted small">{{ number_format($cat['share'], 0) }}% of tracked</span>
                </div>
            @endforeach
        </div>

        <table class="share-table">
            <thead>
                <tr><th>Category</th><th class="num">Hours</th><th class="num">Per day</th><th class="num">Share</th></tr>
            </thead>
            <tbody>
                @foreach ($r->tracked->totals as $total)
                    <tr>
                        <td><span class="name"><span class="dot" style="background: {{ $total['color'] }}"></span>{{ $total['name'] }}</span></td>
                        <td class="num">{{ Duration::hours($total['seconds']) }}</td>
                        <td class="num">{{ Duration::format(intdiv($total['seconds'], 7)) }}</td>
                        <td class="num">{{ number_format($total['share'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Nothing tracked this week.</p>
    @endif
</section>
@endsection
