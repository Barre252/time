{{-- The home page's plan for the day. Needs $date, $now, $isToday, $plan (TodayPlan), $timeline, $categories. --}}
@php
    use App\Support\Duration;
    $c = $plan->counts;
    $dateKey = $date->format('Y-m-d');
    $defaultHour = (int) old('hour', $isToday ? min(23, $plan->nowHour + 1) : 9);
    $spot = $plan->now->first(fn ($t) => in_array($t->status->value, ['todo', 'doing'], true)) ?? $plan->now->first();
    $maxCat = max(1, ...array_map(fn ($r) => max($r['planned'], $r['tracked']), $plan->byCategory ?: [['planned' => 1, 'tracked' => 1]]));
@endphp

{{-- Hero: the day at a glance --}}
<section class="hero" id="plan" aria-label="Day summary">
    <div class="hero-text">
        <span class="hero-kicker">{{ $isToday ? 'Today' : ($date->isSameDay($now->addDay()) ? 'Tomorrow' : ($date->isSameDay($now->subDay()) ? 'Yesterday' : $date->format('Y'))) }} · {{ $date->format('l') }}</span>
        <h1>{{ $date->format('j F') }}</h1>
        <p class="hero-sub">
            @if ($c['total'] === 0)
                Nothing planned yet. Add your first task below.
            @elseif ($plan->remaining() === 0)
                All planned tasks are handled. Well done!
            @else
                {{ $plan->remaining() }} {{ $plan->remaining() === 1 ? 'task' : 'tasks' }} left @if ($plan->next)· next <b>{{ $plan->next->title }}</b> at {{ $plan->next->timeLabel() }}@endif
            @endif
        </p>
        <div class="hero-chips">
            <span class="chip s-done"><b>{{ $c['done'] }}</b> done</span>
            <span class="chip s-doing"><b>{{ $c['doing'] }}</b> doing</span>
            <span class="chip s-todo"><b>{{ $c['todo'] }}</b> to do</span>
            <span class="chip s-skipped"><b>{{ $c['skipped'] }}</b> skipped</span>
        </div>
        <div class="hero-time">
            <span>Planned <b>{{ Duration::format($plan->plannedSeconds) }}</b></span>
            <span>Tracked <b>{{ Duration::format($timeline->trackedSeconds) }}</b></span>
        </div>
    </div>
    <div class="hero-ring" style="background: {{ $plan->ringGradient() }}" role="img" aria-label="{{ $c['done'] }} of {{ $c['total'] }} tasks done">
        <div><b>{{ $plan->percentDone() }}%</b><span>{{ $c['done'] }}/{{ $c['total'] }} done</span></div>
    </div>
</section>

{{-- Now / next spotlight --}}
@if ($spot)
    <section class="spotlight s-{{ $spot->status->value }}" style="--cat: {{ $spot->category->color ?? \App\Models\Category::UNCATEGORIZED_COLOR }}" aria-label="Happening now">
        <div class="spot-kicker"><span class="now-badge">now</span> {{ $spot->timeLabel() }} · {{ $spot->category->name ?? 'Uncategorized' }}</div>
        <div class="spot-title">{{ $spot->title }}</div>
        <form method="POST" action="{{ route('plan-tasks.status', $spot->id) }}" class="spot-actions">
            @csrf
            @method('PATCH')
            <input type="hidden" name="return" value="day">
            @if ($spot->status->value !== 'done')<button type="submit" name="status" value="done" class="sbtn big s-done">✓ Done</button>@endif
            @if ($spot->status->value === 'todo')<button type="submit" name="status" value="doing" class="sbtn big s-doing">Doing</button>@endif
            @if ($spot->status->value !== 'skipped')<button type="submit" name="status" value="skipped" class="sbtn big s-skipped">⤼ Skip</button>@endif
            @if (in_array($spot->status->value, ['done', 'skipped'], true))<button type="submit" name="status" value="todo" class="sbtn big s-todo">↺ Undo</button>@endif
        </form>
        @if ($plan->now->count() > 1)
            <p class="spot-more">+ {{ $plan->now->count() - 1 }} more this hour</p>
        @endif
    </section>
@elseif ($isToday && $plan->next)
    <section class="spotlight free" style="--cat: {{ $plan->next->category->color ?? \App\Models\Category::UNCATEGORIZED_COLOR }}" aria-label="Up next">
        <div class="spot-kicker">Free right now · up next at {{ $plan->next->timeLabel() }}</div>
        <div class="spot-title">{{ $plan->next->title }}</div>
    </section>
@endif

{{-- Timeline of the day --}}
<section class="card day-plan"
         x-data="{ filter: 'all', show(s) { return this.filter === 'all' || (this.filter === 'left' ? (s === 'todo' || s === 'doing') : this.filter === s) } }">
    <div class="plan-head">
        <h2>{{ $isToday ? "Today's timeline" : 'Timeline' }}</h2>
        <a class="small" href="{{ route('plan', ['date' => $dateKey]) }}">Hour by hour</a>
    </div>

    @if ($c['total'])
        <div class="tabs filter-tabs" role="group" aria-label="Show tasks">
            <a href="#" :class="{ active: filter === 'all' }" @click.prevent="filter = 'all'">All {{ $c['total'] }}</a>
            <a href="#" :class="{ active: filter === 'left' }" @click.prevent="filter = 'left'">Left {{ $plan->remaining() }}</a>
            <a href="#" :class="{ active: filter === 'done' }" @click.prevent="filter = 'done'">Done {{ $c['done'] }}</a>
            <a href="#" :class="{ active: filter === 'skipped' }" @click.prevent="filter = 'skipped'">Skipped {{ $c['skipped'] }}</a>
        </div>
        <ol class="htasks">
            @foreach ($plan->tasks as $task)
                @include('partials.home-task', ['task' => $task])
            @endforeach
        </ol>
    @endif

    {{-- Quick add --}}
    <form method="POST" action="{{ route('plan-tasks.store') }}" class="quick-add" x-data="{ start: {{ $defaultHour }}, more: @js($errors->hasAny(['end_hour', 'repeat', 'weekdays', 'ends_on'])) }">
        @csrf
        <input type="hidden" name="return" value="day">
        <input type="hidden" name="date" value="{{ $dateKey }}">
        <div class="quick-row">
            <input type="text" name="title" maxlength="120" required value="{{ old('title') }}" placeholder="New task…" aria-label="New task">
            <select name="hour" x-model.number="start" aria-label="Start time">
                @for ($h = 0; $h < 24; $h++)
                    <option value="{{ $h }}" @selected($defaultHour === $h)>{{ sprintf('%02d:00', $h) }}</option>
                @endfor
            </select>
            <button type="submit" class="btn primary" aria-label="Add task">Add</button>
        </div>
        <button type="button" class="link small more-toggle" @click="more = !more" x-text="more ? 'Fewer options' : 'Finish time, category, repeat…'">Finish time, category, repeat…</button>
        <div class="quick-more" x-show="more" x-cloak>
            @include('partials.end-hour-select', ['selected' => old('end_hour') !== null ? (int) old('end_hour') : null, 'startModel' => 'start'])
            <label>Category @include('partials.category-select')</label>
            <div class="wide">@include('partials.repeat-fields', ['date' => $date])</div>
        </div>
    </form>
</section>

{{-- Planned vs tracked --}}
@if ($plan->byCategory)
    <section class="card">
        <h2>Planned vs tracked</h2>
        <ul class="pvt">
            @foreach ($plan->byCategory as $row)
                <li>
                    <span class="pvt-name"><span class="dot tiny" style="background: {{ $row['color'] }}"></span>{{ $row['name'] }}</span>
                    <span class="pvt-vals muted small">{{ Duration::format($row['tracked']) }} / {{ Duration::format($row['planned']) }}</span>
                    <span class="pvt-bars" style="--c: {{ $row['color'] }}">
                        <span class="pvt-planned" style="width: {{ round($row['planned'] / $maxCat * 100, 1) }}%"></span>
                        <span class="pvt-tracked" style="width: {{ round($row['tracked'] / $maxCat * 100, 1) }}%"></span>
                    </span>
                </li>
            @endforeach
        </ul>
        <p class="muted small pvt-legend"><span class="pvt-key planned"></span> planned <span class="pvt-key tracked"></span> tracked</p>
    </section>
@endif
