@php
    $selectedKey = $selected->format('Y-m-d');
@endphp
@extends('layouts.app', ['title' => 'Calendar · '.$month->format('F Y')])

@section('content')

<section class="card cal-card">
    <nav class="cal-head" aria-label="Month navigation">
        <a class="btn icon" href="{{ route('calendar', ['date' => $prevMonth]) }}" aria-label="Previous month">‹</a>
        <h1>{{ $month->format('F Y') }}</h1>
        <a class="btn icon" href="{{ route('calendar', ['date' => $nextMonth]) }}" aria-label="Next month">›</a>
    </nav>
    @unless ($month->isSameMonth($now))
        <div class="center"><a class="btn small" href="{{ route('calendar') }}">This month</a></div>
    @endunless

    <div class="cal-grid" role="grid" aria-label="{{ $month->format('F Y') }}">
        <div class="cal-row cal-weekdays" role="row">
            @foreach ($weekdays as $wd)
                <span role="columnheader">{{ $wd }}</span>
            @endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="cal-row" role="row">
                @foreach ($week as $day)
                    @php
                        $key = $day->format('Y-m-d');
                        $s = $stats[$key] ?? null;
                    @endphp
                    <a role="gridcell"
                       href="{{ route('calendar', ['date' => $key]) }}#day"
                       @class([
                           'cal-day',
                           'out' => ! $day->isSameMonth($month),
                           'today' => $day->isSameDay($now),
                           'selected' => $key === $selectedKey,
                           'has' => $s,
                           'all-done' => $s && $s['done'] === $s['total'],
                       ])
                       aria-label="{{ $day->format('l j F') }}{{ $s ? ': '.$s['done'].' of '.$s['total'].' tasks done' : ': no tasks' }}"
                       @if ($key === $selectedKey) aria-current="date" @endif>
                        <span class="cal-num">{{ $day->day }}</span>
                        @if ($s)
                            <span class="cal-count">{{ $s['done'] }}/{{ $s['total'] }}</span>
                            <span class="status-bar mini">
                                @foreach (['done', 'doing', 'todo', 'skipped'] as $st)
                                    @if ($s[$st])<span class="s-{{ $st }}" style="width: {{ round($s[$st] / $s['total'] * 100, 2) }}%"></span>@endif
                                @endforeach
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>
    <ul class="status-legend cal-legend">
        @foreach (\App\Enums\TaskStatus::cases() as $status)
            <li><span class="sdot s-{{ $status->value }}"></span>{{ $status->label() }}</li>
        @endforeach
    </ul>
</section>

<section class="card" id="day">
    <div class="plan-head">
        <h2>{{ $selected->isSameDay($now) ? 'Today' : $selected->format('l') }}, {{ $selected->format('j F') }}</h2>
        <a class="btn small" href="{{ route('plan', ['date' => $selectedKey]) }}">Open day planner</a>
    </div>

    @if ($counts['total'])
        @include('partials.plan-progress', ['counts' => $counts])
        <ul class="ptasks cal-tasks">
            @foreach ($tasks as $task)
                @include('partials.plan-task', ['task' => $task, 'return' => 'calendar'])
            @endforeach
        </ul>
    @else
        <p class="muted">Nothing planned for this day.</p>
    @endif

    <details class="cal-add" @if ($errors->hasAny(['title', 'hour'])) open @endif>
        <summary><h2>Add a task</h2></summary>
        @php($defaultHour = (int) old('hour', $selected->isSameDay($now) ? min(23, (int) $now->format('G') + 1) : 9))
        <form method="POST" action="{{ route('plan-tasks.store') }}" class="manual-form" x-data="{ start: {{ $defaultHour }} }">
            @csrf
            <input type="hidden" name="return" value="calendar">
            <input type="hidden" name="date" value="{{ $selectedKey }}">
            <label class="wide">Task <input type="text" name="title" maxlength="120" required value="{{ old('title') }}"></label>
            <label>Start
                <select name="hour" x-model.number="start">
                    @for ($h = 0; $h < 24; $h++)
                        <option value="{{ $h }}" @selected($defaultHour === $h)>{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </label>
            @include('partials.end-hour-select', ['selected' => old('end_hour') !== null ? (int) old('end_hour') : null, 'startModel' => 'start'])
            <label>Category @include('partials.category-select')</label>
            <div class="wide">@include('partials.repeat-fields', ['date' => $selected])</div>
            <button type="submit" class="btn primary wide">Add task</button>
        </form>
    </details>
</section>
@endsection
