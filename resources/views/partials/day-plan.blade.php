{{-- The day's plan on the home page: progress, every task with quick status, edit, start timer, and an add form.
     Needs $date, $now, $isToday, $tasks, $counts, $categories. --}}
@php
    $nowHour = $isToday ? (int) $now->format('G') : null;
    $dateKey = $date->format('Y-m-d');
    $next = $isToday ? $tasks->first(fn ($t) => $t->hour > $nowHour && $t->status->value === 'todo') : null;
    $defaultHour = (int) old('hour', $isToday ? min(23, $nowHour + 1) : 9);
@endphp
<section class="card day-plan" id="plan">
    <div class="plan-head">
        <h1>{{ $isToday ? "Today's plan" : 'Plan for '.$date->format('l j M') }}</h1>
        <a class="small" href="{{ route('plan', ['date' => $dateKey]) }}">Hour by hour</a>
    </div>

    @if ($counts['total'])
        @include('partials.plan-progress', ['counts' => $counts])
        @if ($next)
            <p class="muted small day-plan-next">Next: <b>{{ $next->title }}</b> at {{ $next->timeLabel() }}</p>
        @endif
        <ul class="ptasks day-plan-list">
            @foreach ($tasks as $task)
                @include('partials.plan-task', ['task' => $task, 'return' => 'day', 'nowHour' => $nowHour])
            @endforeach
        </ul>
    @else
        <p class="muted">{{ $isToday ? 'Nothing planned for today yet.' : 'Nothing planned for this day.' }} Add your first task below.</p>
    @endif

    <details class="cal-add" @if (! $counts['total'] || $errors->hasAny(['title', 'hour', 'end_hour', 'repeat', 'weekdays', 'ends_on'])) open @endif>
        <summary><h2>Add a task</h2></summary>
        <form method="POST" action="{{ route('plan-tasks.store') }}" class="manual-form" x-data="{ start: {{ $defaultHour }} }">
            @csrf
            <input type="hidden" name="return" value="day">
            <input type="hidden" name="date" value="{{ $dateKey }}">
            <label class="wide">Task <input type="text" name="title" maxlength="120" required value="{{ old('title') }}" placeholder="e.g. Study, Gym, Dhuhr"></label>
            <label>Start
                <select name="hour" x-model.number="start">
                    @for ($h = 0; $h < 24; $h++)
                        <option value="{{ $h }}" @selected($defaultHour === $h)>{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </label>
            @include('partials.end-hour-select', ['selected' => old('end_hour') !== null ? (int) old('end_hour') : null, 'startModel' => 'start'])
            <label class="wide">Category @include('partials.category-select')</label>
            <div class="wide">@include('partials.repeat-fields', ['date' => $date])</div>
            <button type="submit" class="btn primary wide">Add to {{ $isToday ? 'today' : $date->format('D j M') }}</button>
        </form>
    </details>
</section>
