{{-- Status summary for a list of planned tasks. Needs $counts. --}}
@php($total = $counts['total'])
<div class="plan-progress">
    <div class="plan-progress-head">
        <strong>{{ $counts['done'] }} of {{ $total }} done</strong>
        @if ($total)<span class="muted small">{{ round($counts['done'] / $total * 100) }}%</span>@endif
    </div>
    <div class="status-bar" role="img" aria-label="{{ $counts['done'] }} done, {{ $counts['doing'] }} in progress, {{ $counts['todo'] }} to do, {{ $counts['skipped'] }} skipped">
        @if ($total)
            @foreach (['done', 'doing', 'todo', 'skipped'] as $s)
                @if ($counts[$s])<span class="s-{{ $s }}" style="width: {{ round($counts[$s] / $total * 100, 2) }}%"></span>@endif
            @endforeach
        @endif
    </div>
    <ul class="status-legend">
        @foreach (\App\Enums\TaskStatus::cases() as $status)
            <li><span class="sdot s-{{ $status->value }}"></span>{{ $status->label() }} <b>{{ $counts[$status->value] }}</b></li>
        @endforeach
    </ul>
</div>
