{{-- A task line in the weekly review, linking to its day in the planner. Needs $task. --}}
@php($date = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', substr((string) $task->date, 0, 10)))
<li class="s-{{ $task->status->value }}">
    <a href="{{ route('plan', ['date' => $date->format('Y-m-d')]) }}#h{{ sprintf('%02d', $task->hour) }}">
        <span class="sdot"></span>
        <span class="review-task-title">{{ $task->title }}@if ($task->series_id) <span class="muted">↻</span>@endif</span>
        <span class="muted small">{{ $date->format('D') }} {{ sprintf('%02d:00', $task->hour) }}</span>
    </a>
</li>
