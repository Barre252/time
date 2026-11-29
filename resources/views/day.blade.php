@php
    use App\Support\Duration;
    use App\Support\Ring;
    $hours = $timeline->hourDetails();
    $nowAngle = Ring::angle($now->getTimestamp() - $now->startOfDay()->getTimestamp());
@endphp
@extends('layouts.app', ['title' => $isToday ? 'Today' : $date->format('D j M Y')])

@section('content')

{{-- Date navigation --}}
<nav class="daynav" aria-label="Day navigation">
    <a class="btn icon" href="{{ route('day', ['date' => $prev]) }}" aria-label="Previous day">‹</a>
    <form method="GET" action="{{ route('day') }}" class="daynav-date" x-data>
        <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" aria-label="Pick a date" @change="$el.form.submit()">
        <span class="daynav-label">{{ $isToday ? 'Today' : $date->format('l') }}</span>
    </form>
    @unless ($isToday)
        <a class="btn" href="{{ route('day') }}">Today</a>
    @endunless
    <a class="btn icon" href="{{ route('day', ['date' => $next]) }}" aria-label="Next day">›</a>
</nav>

{{-- The day's plan comes first: see and update what you planned. --}}
@include('partials.day-plan')

{{-- Timer --}}
<section class="card timer compact" aria-label="Timer">
    <h2>Timer</h2>
    @if ($running)
        <div class="running" x-data="elapsed({{ max(0, $now->getTimestamp() - $running->started_at->getTimestamp()) }})">
            <div class="running-info">
                <span class="dot" style="background: {{ $running->category->color ?? \App\Models\Category::UNCATEGORIZED_COLOR }}"></span>
                <div>
                    <div class="running-task">{{ $running->task }}</div>
                    <div class="muted small">{{ $running->category->name ?? 'Uncategorized' }} · since {{ $running->started_at->format('H:i') }}@unless ($running->started_at->isSameDay($now)) ({{ $running->started_at->format('j M') }})@endunless</div>
                </div>
            </div>
            <div class="counter" x-text="display" aria-live="off">{{ gmdate('H:i:s', max(0, $now->getTimestamp() - $running->started_at->getTimestamp()) % 86400) }}</div>
            <form method="POST" action="{{ route('timer.stop') }}">
                @csrf
                <button type="submit" class="btn danger">Stop</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('timer.start') }}" class="timer-form">
        @csrf
        <input type="text" name="task" placeholder="What are you doing?" maxlength="120" required value="{{ old('task') }}" aria-label="Task">
        @include('partials.category-select')
        <button type="submit" class="btn primary">{{ $running ? 'Switch' : 'Start' }}</button>
    </form>
</section>

{{-- Tracked time: ring, totals and entries, folded away so the plan stays in front --}}
<details class="tracked-more" @if ($errors->hasAny(['date', 'start', 'end'])) open @endif>
<summary class="card tracked-summary">
    <h2>Tracked time</h2>
    <span class="muted small">{{ Duration::format($timeline->trackedSeconds) }} tracked · ring, totals, entries</span>
</summary>
<div class="tracked-body">

{{-- 24-hour ring --}}
<section class="card ring-card" x-data="ring(@js($hours))" @keydown.escape="selected = null">
    <div class="ring-wrap">
        <svg viewBox="-122 -122 244 244" class="ring" role="img" aria-label="24-hour activity ring for {{ $date->format('j F Y') }}">
            <circle r="{{ Ring::OUTER + 1 }}" class="ring-bg"></circle>
            @foreach ($hours as $hour)
                <path d="{{ Ring::wedge($hour['hour']) }}"
                      class="wedge"
                      :class="{ selected: selected === {{ $hour['hour'] }} }"
                      @if ($hour['color'])
                          style="fill: {{ $hour['color'] }}; fill-opacity: {{ 0.3 + 0.7 * $hour['coverage'] }}"
                      @endif
                      tabindex="0"
                      @mouseenter="hover({{ $hour['hour'] }})"
                      @mouseleave="unhover()"
                      @focus="select({{ $hour['hour'] }})"
                      @click="select({{ $hour['hour'] }})">
                    <title>{{ $hour['label'] }}: {{ $hour['items'] ? collect($hour['items'])->map(fn ($i) => $i['name'].' '.$i['minutes'].'m')->join(', ') : 'nothing logged' }}</title>
                </path>
            @endforeach

            @foreach ([0, 3, 6, 9, 12, 15, 18, 21] as $h)
                @php([$lx, $ly] = Ring::point($h * 15, Ring::OUTER + 12))
                <text x="{{ $lx }}" y="{{ $ly }}" class="ring-label" text-anchor="middle" dominant-baseline="central">{{ sprintf('%02d', $h) }}</text>
            @endforeach

            @if ($isToday)
                <g class="now-hand" x-data="nowHand({{ $nowAngle }})" :transform="`rotate(${angle})`" transform="rotate({{ $nowAngle }})" aria-label="Now">
                    <line x1="0" y1="{{ -(Ring::INNER - 8) }}" x2="0" y2="{{ -(Ring::OUTER + 5) }}"></line>
                    <circle cy="{{ -(Ring::INNER - 8) }}" r="3.5"></circle>
                </g>
            @endif

            <text y="-8" class="ring-total" text-anchor="middle">{{ Duration::format($timeline->trackedSeconds) }}</text>
            <text y="14" class="ring-sub" text-anchor="middle">tracked</text>
        </svg>
    </div>

    <div class="ring-tip" aria-live="polite">
        <template x-if="current">
            <div>
                <div class="tip-head">
                    <strong x-text="current.label"></strong>
                    <span class="muted small" x-text="current.tracked + 'm tracked · ' + current.unlogged + 'm unlogged'"></span>
                </div>
                <ul class="tip-list">
                    <template x-for="item in current.items" :key="item.name">
                        <li><span class="dot" :style="{ background: item.color }"></span><span x-text="item.name"></span><span class="muted" x-text="item.minutes + 'm'"></span></li>
                    </template>
                    <li x-show="current.items.length === 0" class="muted">Nothing logged in this hour.</li>
                </ul>
            </div>
        </template>
        <p x-show="!current" class="muted small">Tap or hover an hour for its minute breakdown.</p>
    </div>
</section>

{{-- Totals --}}
<section class="card">
    <h2>Totals</h2>
    <div class="summary">
        <div><span class="big">{{ Duration::format($timeline->trackedSeconds) }}</span><span class="muted small">tracked</span></div>
        <div><span class="big">{{ Duration::format($timeline->unloggedSeconds) }}</span><span class="muted small">unlogged{{ $isToday ? ' so far' : '' }}</span></div>
    </div>
    @if ($timeline->totals)
        @php($max = max(array_column($timeline->totals, 'seconds')))
        <ul class="bars">
            @foreach ($timeline->totals as $total)
                <li>
                    <span class="dot" style="background: {{ $total['color'] }}"></span>
                    <span class="bar-name">{{ $total['name'] }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ round($total['seconds'] / $max * 100, 1) }}%; background: {{ $total['color'] }}"></span></span>
                    <span class="bar-val">{{ Duration::format($total['seconds']) }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="muted">Nothing tracked on this day yet.</p>
    @endif
</section>

{{-- Manual entry --}}
<section class="card">
    <details @if ($errors->hasAny(['date', 'start', 'end'])) open @endif>
        <summary><h2>Add entry manually</h2></summary>
        <form method="POST" action="{{ route('entries.store') }}" class="manual-form">
            @csrf
            <label>Date <input type="date" name="date" value="{{ old('date', $date->format('Y-m-d')) }}" required></label>
            <label>Start <input type="time" name="start" value="{{ old('start') }}" required></label>
            <label>End <input type="time" name="end" value="{{ old('end') }}" required></label>
            <label class="wide">Task <input type="text" name="task" maxlength="120" required value="{{ old('task') }}"></label>
            <label class="wide">Category @include('partials.category-select')</label>
            <button type="submit" class="btn primary wide">Add entry</button>
        </form>
    </details>
</section>

{{-- Entry list --}}
<section class="card">
    <h2>Entries</h2>
    @forelse ($timeline->segments as $segment)
        @php($entry = $segment['entry'])
        <article class="entry">
            <span class="dot" style="background: {{ $entry->category->color ?? \App\Models\Category::UNCATEGORIZED_COLOR }}"></span>
            <div class="entry-main">
                <div class="entry-task">{{ $entry->task }}</div>
                <div class="muted small">
                    {{ $segment['start']->format('H:i') }}@if ($entry->started_at < $timeline->dayStart)<span title="Started {{ $entry->started_at->format('j M H:i') }}">↤</span>@endif
                    –
                    @if ($entry->isRunning() && $segment['end'] < $timeline->dayEnd) now @else {{ $segment['end']->format('H:i') }}@endif
                    @if (($entry->ended_at ?? $now) > $timeline->dayEnd)<span title="Continues to the next day">↦</span>@endif
                    · {{ $entry->category->name ?? 'Uncategorized' }}
                </div>
            </div>
            <span class="entry-dur">{{ Duration::format($segment['seconds']) }}</span>
            <form method="POST" action="{{ route('entries.destroy', $entry->id) }}" x-data @submit="if (!confirm('Delete this entry?')) $event.preventDefault()">
                @csrf
                @method('DELETE')
                <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                <button type="submit" class="btn icon ghost" aria-label="Delete entry {{ $entry->task }}">✕</button>
            </form>
        </article>
    @empty
        <p class="muted">No entries for this day.</p>
    @endforelse
</section>
</div>
</details>
@endsection
