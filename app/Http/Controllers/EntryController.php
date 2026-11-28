<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesEntries;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;

class EntryController extends Controller
{
    use ValidatesEntries;

    /** Manual entry: a date plus start and end times on that date. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->entryRules($request) + [
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
        ], [
            'end.after' => 'The end time must be after the start time.',
        ]);

        $startedAt = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['start']}");
        $endedAt = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$data['date']} {$data['end']}");

        $request->user()->entries()->create([
            'task' => $data['task'],
            'category_id' => $data['category_id'] ?? null,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ]);

        return redirect()->route('day', ['date' => $data['date']])->with('status', 'Entry added.');
    }

    public function destroy(Request $request, int $entry): RedirectResponse
    {
        // Scoped to the current user: another user's id is a 404.
        $model = $request->user()->entries()->findOrFail($entry);
        $date = $model->started_at->format('Y-m-d');
        $model->delete();

        $back = $request->input('date');
        if (! is_string($back) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $back)) {
            $back = $date;
        }

        return redirect()->route('day', ['date' => $back])->with('status', 'Entry deleted.');
    }
}
