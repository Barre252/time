{{-- One task on the home page timeline. Needs $task, $plan (TodayPlan), $categories. --}}
@php
    use App\Enums\TaskStatus;
    $status = $task->status;
    $color = $task->category->color ?? \App\Models\Category::UNCATEGORIZED_COLOR;
    $isNow = $plan->nowHour !== null && in_array($plan->nowHour, $task->coveredHours(), true);
    $isPast = $plan->nowHour !== null && $task->lastHour() < $plan->nowHour;
    // Buttons offered for each status: finished tasks only need an undo.
    $actions = match ($status) {
        TaskStatus::Todo => ['done' => ['✓', 'Done'], 'doing' => ['', 'Doing'], 'skipped' => ['⤼', 'Skip']],
        TaskStatus::Doing => ['done' => ['✓', 'Done'], 'skipped' => ['⤼', 'Skip']],
        default => ['todo' => ['↺', 'Undo']],
    };
@endphp
<li id="task-{{ $task->id }}"
    @class(['htask', 's-'.$status->value, 'is-now' => $isNow, 'is-past' => $isPast])
    style="--cat: {{ $color }}"
    x-data="{ edit: false, start: {{ $task->hour }} }"
    x-show="show('{{ $status->value }}')">
    <div class="htask-time" aria-hidden="true">
        <b>{{ sprintf('%02d:00', $task->hour) }}</b>
        @if ($task->end_hour !== null)<span>{{ sprintf('%02d:00', $task->end_hour) }}</span>@endif
    </div>

    <div class="htask-card">
        <div x-show="!edit">
            <div class="htask-head">
                <span class="htask-title">{{ $task->title }}</span>
                <span class="status-pill s-{{ $status->value }}">{{ $status->label() }}</span>
            </div>
            <div class="htask-meta">
                @if ($isNow)<span class="now-badge">now</span>@endif
                <span class="sr-only">{{ $task->timeLabel() }}</span>
                <span class="htask-cat"><span class="dot tiny" style="background: {{ $color }}"></span>{{ $task->category->name ?? 'Uncategorized' }}</span>
                @if ($task->series_id && $task->series)
                    <a href="{{ route('plan-series.index') }}#series-{{ $task->series_id }}" class="repeat-tag" title="Edit or stop the series">↻ {{ $task->series->describe() }}</a>
                @endif
            </div>
            <div class="htask-actions">
                <form method="POST" action="{{ route('plan-tasks.status', $task->id) }}" class="status-buttons">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="return" value="day">
                    @foreach ($actions as $value => [$icon, $label])
                        <button type="submit" name="status" value="{{ $value }}" class="sbtn s-{{ $value }}" aria-label="{{ $value === 'todo' ? 'Set '.$task->title.' back to to do' : 'Mark '.$task->title.' '.strtolower($label) }}">
                            @if ($icon)<span aria-hidden="true">{{ $icon }}</span>@endif {{ $label }}
                        </button>
                    @endforeach
                </form>
                <div class="htask-tools">
                    <form method="POST" action="{{ route('timer.start') }}">
                        @csrf
                        <input type="hidden" name="task" value="{{ $task->title }}">
                        <input type="hidden" name="category_id" value="{{ $task->category_id }}">
                        <button type="submit" class="btn icon ghost plain" aria-label="Start timer for {{ $task->title }}" title="Start timer">▶</button>
                    </form>
                    <button type="button" class="btn icon ghost plain" @click="edit = true" aria-label="Edit {{ $task->title }}" title="Edit or move">✎</button>
                    <form method="POST" action="{{ route('plan-tasks.destroy', $task->id) }}" x-data @submit="if (!confirm(@js($task->series_id ? 'Remove this task from this day only? It keeps repeating on other days.' : 'Delete this task?'))) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="return" value="day">
                        <button type="submit" class="btn icon ghost" aria-label="Delete {{ $task->title }}" title="Delete">✕</button>
                    </form>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('plan-tasks.update', $task->id) }}" class="ptask-edit" x-show="edit" x-cloak @keydown.escape="edit = false">
            @csrf
            @method('PUT')
            <input type="hidden" name="return" value="day">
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
    </div>
</li>
