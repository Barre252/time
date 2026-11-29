{{-- One repeating task with its edit form. Needs $series, $week, $today, $categories; optional $stopped. --}}
@php
    $stopped = $stopped ?? false;
    $color = $series->category->color ?? null;
    $stat = $week->get($series->id);
    $editing = (string) old('series_id') === (string) $series->id;
@endphp
<div class="series" id="series-{{ $series->id }}" x-data="{ edit: @js($editing) }">
    <div class="series-row" x-show="!edit" @if ($editing) x-cloak @endif>
        <div class="series-time">{{ sprintf('%02d:00', $series->hour) }}@if ($series->end_hour !== null)<span class="series-end">–{{ sprintf('%02d:00', $series->end_hour) }}</span>@endif</div>
        <div class="series-main">
            <div class="series-title">{{ $series->title }}</div>
            <div class="muted small">
                ↻ {{ $series->describe() }}
                · @if ($color)<span class="dot tiny" style="background: {{ $color }}"></span> {{ $series->category->name }}@else Uncategorized @endif
            </div>
            <div class="muted small">
                Since {{ $series->startDate()->format('j M Y') }}@if ($series->ends_on) · {{ $stopped ? 'stopped' : 'until' }} {{ $series->endDate()->format('j M Y') }}@endif
                @if (! $stopped && $stat) · this week <b class="series-week">{{ $stat['done'] }}/{{ $stat['total'] }} done</b>@endif
            </div>
        </div>
        <button type="button" class="btn icon ghost plain" @click="edit = true" aria-label="Edit {{ $series->title }}">✎</button>
    </div>

    <div x-show="edit" @unless ($editing) x-cloak @endunless @keydown.escape="edit = false">
        <form method="POST" action="{{ route('plan-series.update', $series->id) }}" class="manual-form series-edit" x-data="{ start: {{ $series->hour }} }">
            @csrf
            @method('PUT')
            <input type="hidden" name="series_id" value="{{ $series->id }}">
            <label class="wide">Task <input type="text" name="title" maxlength="120" required value="{{ $editing ? old('title') : $series->title }}"></label>
            <label>Start
                <select name="hour" x-model.number="start">
                    @for ($h = 0; $h < 24; $h++)
                        <option value="{{ $h }}" @selected($series->hour === $h)>{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </label>
            @include('partials.end-hour-select', ['selected' => $series->end_hour, 'startModel' => 'start'])
            <label>Category
                <select name="category_id">
                    <option value="">Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($series->category_id === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="wide">@include('partials.repeat-fields', ['date' => $series->startDate(), 'series' => $series, 'allowNone' => false, 'useOld' => $editing])</div>
            <div class="ptask-edit-actions wide">
                <button type="button" class="btn small" @click="edit = false">Cancel</button>
                <button type="submit" class="btn small primary">Save</button>
            </div>
        </form>
        <div class="series-danger">
            @unless ($stopped)
                <form method="POST" action="{{ route('plan-series.stop', $series->id) }}" x-data @submit="if (!confirm('Stop repeating after today? Earlier days and their statuses are kept.')) $event.preventDefault()">
                    @csrf
                    <button type="submit" class="btn small">Stop repeating</button>
                </form>
            @endunless
            <form method="POST" action="{{ route('plan-series.destroy', $series->id) }}" x-data @submit="if (!confirm('Delete this repeating task and all its days, including past ones?')) $event.preventDefault()">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn small danger">Delete series</button>
            </form>
        </div>
    </div>
</div>
