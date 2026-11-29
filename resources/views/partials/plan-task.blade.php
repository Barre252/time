{{-- One planned task: status picker, title, edit and delete. Needs $task, $categories, $return ('plan', 'calendar' or 'day'). --}}
@php($color = $task->category->color ?? null)
@php($isNow = isset($nowHour) && $nowHour !== null && in_array($nowHour, $task->coveredHours(), true))
<li class="ptask s-{{ $task->status->value }}{{ $isNow ? ' is-now' : '' }}" id="task-{{ $task->id }}" x-data="{ edit: false, start: {{ $task->hour }} }">
    <div class="ptask-row" x-show="!edit">
        <div class="ptask-title">@if ($return !== 'plan')<span class="task-when">{{ $task->timeLabel() }}</span>@endif{{ $task->title }}@if ($task->end_hour !== null && $return === 'plan') <span class="task-time small">{{ $task->timeLabel() }}</span>@endif
            @if ($task->series_id && $task->series)
            <a href="{{ route('plan-series.index') }}#series-{{ $task->series_id }}" class="repeat-tag small" title="Repeats. Tap to edit or stop the series.">↻ {{ $task->series->describe() }}</a>@endif</div>
        <form method="POST" action="{{ route('plan-tasks.status', $task->id) }}" class="ptask-status" x-data>
            @csrf
            @method('PATCH')
            <input type="hidden" name="return" value="{{ $return }}">
            <select name="status" class="status-select s-{{ $task->status->value }}" aria-label="Status of {{ $task->title }}" @change="$el.form.requestSubmit ? $el.form.requestSubmit() : $el.form.submit()">
                @foreach (\App\Enums\TaskStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn small">Set</button></noscript>
        </form>
        <div class="ptask-meta muted small">
            @if ($isNow)<span class="now-badge">now</span> @endif
            @if ($color)<span class="dot tiny" style="background: {{ $color }}"></span> {{ $task->category->name }}@else Uncategorized @endif
        </div>
        @if ($return === 'day')
            <form method="POST" action="{{ route('timer.start') }}">
                @csrf
                <input type="hidden" name="task" value="{{ $task->title }}">
                <input type="hidden" name="category_id" value="{{ $task->category_id }}">
                <button type="submit" class="btn icon ghost plain" aria-label="Start timer for {{ $task->title }}" title="Start timer">▶</button>
            </form>
        @endif
        <button type="button" class="btn icon ghost plain" @click="edit = true" aria-label="Edit {{ $task->title }}">✎</button>
        <form method="POST" action="{{ route('plan-tasks.destroy', $task->id) }}" x-data @submit="if (!confirm(@js($task->series_id ? 'Remove this task from this day only? It keeps repeating on other days.' : 'Delete this task?'))) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <input type="hidden" name="return" value="{{ $return }}">
            <button type="submit" class="btn icon ghost" aria-label="Delete {{ $task->title }}">✕</button>
        </form>
    </div>

    <form method="POST" action="{{ route('plan-tasks.update', $task->id) }}" class="ptask-edit" x-show="edit" x-cloak @keydown.escape="edit = false">
        @csrf
        @method('PUT')
        <input type="hidden" name="return" value="{{ $return }}">
        <input type="text" name="title" value="{{ $task->title }}" maxlength="120" required aria-label="Task title">
        <select name="hour" aria-label="Start hour" x-model.number="start">
            @for ($h = 0; $h < 24; $h++)
                <option value="{{ $h }}" @selected($task->hour === $h)>{{ sprintf('%02d:00', $h) }}</option>
            @endfor
        </select>
        @include('partials.end-hour-select', ['selected' => $task->end_hour, 'startModel' => 'start', 'label' => false])
        <select name="category_id" aria-label="Category">
            <option value="">Uncategorized</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($task->category_id === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <div class="ptask-edit-actions">
            <button type="button" class="btn small" @click="edit = false">Cancel</button>
            <button type="submit" class="btn small primary">Save</button>
        </div>
    </form>
</li>
