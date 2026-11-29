@php
    $currentHour = $isToday ? (int) $now->format('G') : null;
@endphp
@extends('layouts.app', ['title' => 'Plan · '.($isToday ? 'Today' : $date->format('D j M Y'))])

@section('content')

<nav class="daynav" aria-label="Day navigation">
    <a class="btn icon" href="{{ route('plan', ['date' => $prev]) }}" aria-label="Previous day">‹</a>
    <form method="GET" action="{{ route('plan') }}" class="daynav-date" x-data>
        <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" aria-label="Pick a date" @change="$el.form.submit()">
        <span class="daynav-label">{{ $isToday ? 'Today' : $date->format('l') }}</span>
    </form>
    @unless ($isToday)
        <a class="btn" href="{{ route('plan') }}">Today</a>
    @endunless
    <a class="btn icon" href="{{ route('plan', ['date' => $next]) }}" aria-label="Next day">›</a>
</nav>

<section class="card">
    <div class="plan-head">
        <h1>Daily plan</h1>
        <div class="plan-links small">
            <a href="{{ route('calendar', ['date' => $date->format('Y-m-d')]) }}">Calendar</a>
            <a href="{{ route('plan-series.index') }}">Repeating</a>
            <a href="{{ route('day', ['date' => $date->format('Y-m-d')]) }}">Tracked time</a>
        </div>
    </div>
    @include('partials.plan-progress', ['counts' => $counts])
</section>

<section class="card hours-card" x-data="planner({{ $currentHour ?? 'null' }})">
    <div class="hours-head">
        <h2>Hours</h2>
        <div class="tabs" role="group" aria-label="Which hours to show">
            <a href="#" :class="{ active: !onlyPlanned }" @click.prevent="setOnlyPlanned(false)" aria-label="Show all 24 hours">All hours</a>
            <a href="#" :class="{ active: onlyPlanned }" @click.prevent="setOnlyPlanned(true)" aria-label="Show only hours with tasks">Planned</a>
        </div>
    </div>
    @if ($counts['total'] === 0)
        <p class="muted small" x-show="onlyPlanned" x-cloak>Nothing planned for this day yet. Switch to “All hours” to add tasks.</p>
    @endif

    <ol class="hours">
        @for ($h = 0; $h < 24; $h++)
            @php($tasks = $byHour->get($h, collect()))
            @php($cont = $continuing[$h] ?? [])
            <li id="h{{ sprintf('%02d', $h) }}"
                @class(['hour', 'now' => $h === $currentHour, 'past' => $currentHour !== null && $h < $currentHour, 'empty' => $tasks->isEmpty() && ! $cont])
                x-data="{ adding: false }"
                @if ($tasks->isEmpty() && ! $cont) x-show="!onlyPlanned" @endif>
                <div class="hour-label">
                    <span>{{ sprintf('%02d:00', $h) }}</span>
                    @if ($h === $currentHour)<span class="now-badge">now</span>@endif
                </div>
                <div class="hour-body">
                    @if ($cont)
                        <ul class="ptasks">
                            @foreach ($cont as $task)
                                <li class="ptask-cont s-{{ $task->status->value }}">
                                    <a href="#task-{{ $task->id }}" aria-label="{{ $task->title }} continues, {{ $task->timeLabel() }}">
                                        <span class="ptask-cont-title">↳ {{ $task->title }}</span>
                                        <span class="muted small">{{ $task->timeLabel() }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($tasks->isNotEmpty())
                        <ul class="ptasks">
                            @foreach ($tasks as $task)
                                @include('partials.plan-task', ['task' => $task, 'return' => 'plan'])
                            @endforeach
                        </ul>
                    @endif

                    <button type="button" class="add-slot" x-show="!adding" @click="adding = true; $nextTick(() => $refs.title.focus())" aria-label="Add a task at {{ sprintf('%02d:00', $h) }}">
                        + Add task
                    </button>
                    <form method="POST" action="{{ route('plan-tasks.store') }}" class="ptask-add" x-show="adding" x-cloak @keydown.escape="adding = false">
                        @csrf
                        <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                        <input type="hidden" name="hour" value="{{ $h }}">
                        <input type="text" name="title" maxlength="120" required placeholder="Task for {{ sprintf('%02d:00', $h) }}" aria-label="Task title" x-ref="title">
                        <select name="category_id" aria-label="Category">
                            <option value="">Uncategorized</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @include('partials.end-hour-select', ['after' => $h, 'label' => false])
                        <template x-if="adding">
                            @include('partials.repeat-fields', ['date' => $date])
                        </template>
                        <div class="ptask-edit-actions">
                            <button type="button" class="btn small" @click="adding = false">Cancel</button>
                            <button type="submit" class="btn small primary">Add</button>
                        </div>
                    </form>
                </div>
            </li>
        @endfor
    </ol>
</section>
@endsection
