{{--
    Optional finish time select (name="end_hour").
    Optional: $selected (int|null), $after (only offer hours after this start hour), $startModel (Alpine variable
    holding the chosen start hour; earlier options are hidden), $label (wrap in a label, default true).
--}}
@php
    $selected = $selected ?? null;
    $after = $after ?? null;
    $startModel = $startModel ?? null;
    $label = $label ?? true;
@endphp
@if ($label)<label>Finish @endif
<select name="end_hour" aria-label="Finish time">
    <option value="">No finish</option>
    @for ($h = ($after ?? -1) + 1 ?: 1; $h <= 24; $h++)
        <option value="{{ $h }}" @selected($selected === $h) @if ($startModel) x-bind:hidden="{{ $h }} <= {{ $startModel }}" x-bind:disabled="{{ $h }} <= {{ $startModel }}" @endif>{{ sprintf('%02d:00', $h) }}</option>
    @endfor
</select>
@if ($label)</label>@endif
