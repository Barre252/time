@extends('layouts.app', ['title' => 'Repeating tasks'])

@section('content')

<section class="card">
    <div class="plan-head">
        <h1>Repeating tasks</h1>
        <div class="plan-links small">
            <a href="{{ route('plan') }}">Plan</a>
            <a href="{{ route('calendar') }}">Calendar</a>
        </div>
    </div>
    <p class="muted small">Prayers, workouts, classes: tasks that repeat show up on the Plan and Calendar by themselves. Each day has its own status. Editing a repeating task changes the upcoming days you haven't started; days already marked keep their status.</p>

    <details class="cal-add" @if ($errors->any() && old('starts_on')) open @endif>
        <summary><h2>Add a repeating task</h2></summary>
        @php($defaultHour = (int) old('hour', 9))
        <form method="POST" action="{{ route('plan-series.store') }}" class="manual-form" x-data="{ start: {{ $defaultHour }} }">
            @csrf
            <label class="wide">Task <input type="text" name="title" maxlength="120" required value="{{ old('title') }}" placeholder="e.g. Fajr, Gym, Math class"></label>
            <label>Start
                <select name="hour" x-model.number="start">
                    @for ($h = 0; $h < 24; $h++)
                        <option value="{{ $h }}" @selected($defaultHour === $h)>{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </label>
            @include('partials.end-hour-select', ['selected' => old('end_hour') !== null && ! old('series_id') ? (int) old('end_hour') : null, 'startModel' => 'start'])
            <label>Category @include('partials.category-select')</label>
            <label>Starts <input type="date" name="starts_on" required value="{{ old('starts_on', $today->format('Y-m-d')) }}"></label>
            <div class="wide">@include('partials.repeat-fields', ['date' => $today, 'allowNone' => false, 'useOld' => ! old('series_id')])</div>
            <button type="submit" class="btn primary wide">Add repeating task</button>
        </form>
    </details>
</section>

<section class="card">
    <h2>Active</h2>
    @forelse ($active as $series)
        @include('partials.series-row', ['series' => $series])
    @empty
        <p class="muted">No repeating tasks yet. Add one above, or pick “Repeat” when you add a task on the Plan or Calendar.</p>
    @endforelse
</section>

@if ($ended->isNotEmpty())
    <section class="card">
        <details>
            <summary><h2>Stopped ({{ $ended->count() }})</h2></summary>
            <div class="series-list">
                @foreach ($ended as $series)
                    @include('partials.series-row', ['series' => $series, 'stopped' => true])
                @endforeach
            </div>
        </details>
    </section>
@endif
@endsection
