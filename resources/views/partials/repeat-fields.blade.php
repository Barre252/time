{{--
    Repeat options for a planned task or series.
    Needs $date (the first day; sets the default weekday and day of month).
    Optional: $series (PlanSeries being edited), $allowNone (offer "Doesn't repeat", default true),
    $showEnd (default true), $useOld (prefill from the last failed submit, default true).
--}}
@php
    $series = $series ?? null;
    $allowNone = $allowNone ?? true;
    $showEnd = $showEnd ?? true;
    $old = fn (string $key, mixed $default) => ($useOld ?? true) ? old($key, $default) : $default;
    $current = $old('repeat', $series?->repeatOption() ?? ($allowNone ? 'none' : 'daily'));
    $checked = array_map('intval', (array) $old('weekdays', $series && $series->frequency === 'weekly' ? $series->weekdayList() : [$date->dayOfWeek]));
    $dayOfMonth = $series ? $series->startDate()->day : $date->day;
@endphp
<div class="repeat-fields" x-data="{ repeat: @js($current) }">
    <label>Repeat
        <select name="repeat" x-model="repeat">
            @if ($allowNone)<option value="none">Doesn’t repeat</option>@endif
            @foreach (\App\Services\Recurrence::OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected($current === $value)>{{ $value === 'monthly' ? 'Every month on the '.$dayOfMonth.date('S', mktime(0, 0, 0, 1, $dayOfMonth)) : $label }}</option>
            @endforeach
        </select>
    </label>
    <fieldset class="day-picks" x-show="repeat === 'weekly' || repeat === 'biweekly'" @unless (in_array($current, ['weekly', 'biweekly'], true)) x-cloak @endunless>
        <legend class="sr-only">Repeat on</legend>
        @foreach (\App\Models\PlanSeries::orderWeekdays(range(0, 6)) as $d)
            <label class="day-pick">
                <input type="checkbox" name="weekdays[]" value="{{ $d }}" @checked(in_array($d, $checked, true))>
                <span>{{ mb_substr(\App\Models\PlanSeries::dayName($d), 0, 2) }}</span>
            </label>
        @endforeach
    </fieldset>
    @if ($showEnd)
        <label x-show="repeat !== 'none'" @if ($current === 'none') x-cloak @endif>Until <span class="muted small">(optional)</span>
            <input type="date" name="ends_on" value="{{ $old('ends_on', $series?->ends_on ? substr((string) $series->ends_on, 0, 10) : '') }}">
        </label>
    @endif
</div>
