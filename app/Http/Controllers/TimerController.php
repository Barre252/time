<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesEntries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimerController extends Controller
{
    use ValidatesEntries;

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate($this->entryRules($request));
        $user = $request->user();
        $now = now()->startOfSecond();

        DB::transaction(function () use ($user, $data, $now) {
            // Starting a new timer always stops whatever was running.
            $user->entries()->running()->update(['ended_at' => $now]);

            $user->entries()->create([
                'task' => $data['task'],
                'category_id' => $data['category_id'] ?? null,
                'started_at' => $now,
            ]);
        });

        return redirect()->route('day')->with('status', 'Timer started.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $stopped = $request->user()->entries()->running()->update(['ended_at' => now()->startOfSecond()]);

        return redirect()->back(fallback: route('day'))
            ->with('status', $stopped ? 'Timer stopped.' : 'No timer was running.');
    }
}
