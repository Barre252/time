<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\PlanTask;
use App\Support\DateParam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Create, edit, re-status and delete planned tasks. Every action is scoped to the signed-in user. */
class PlanTaskController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request) + [
            'date' => ['required', 'date_format:Y-m-d'],
        ] + PlanSeriesController::repeatRules(false, 'date'), PlanSeriesController::MESSAGES);

        if (($data['repeat'] ?? 'none') !== 'none') {
            $series = PlanSeriesController::createSeries($request, $data, DateParam::parse($data['date']));
            $task = $series->tasks()->where('date', $data['date'])->first()
                // The start day itself may not match (e.g. "every Monday" added on a Sunday).
                ?? new PlanTask(['date' => $data['date'], 'hour' => $series->hour]);

            return $this->back($request, $task, 'Repeating task added ('.$series->describe().').');
        }

        $task = $request->user()->planTasks()->create([
            'date' => $data['date'],
            'hour' => (int) $data['hour'],
            'end_hour' => isset($data['end_hour']) ? (int) $data['end_hour'] : null,
            'title' => $data['title'],
            'category_id' => $data['category_id'] ?? null,
            'status' => TaskStatus::Todo,
        ]);

        return $this->back($request, $task, 'Task added.');
    }

    public function update(Request $request, int $task): RedirectResponse
    {
        $model = $this->find($request, $task);
        $data = $request->validate($this->rules($request), PlanSeriesController::MESSAGES);

        $model->update([
            'hour' => (int) $data['hour'],
            'end_hour' => isset($data['end_hour']) ? (int) $data['end_hour'] : null,
            'title' => $data['title'],
            'category_id' => $data['category_id'] ?? null,
        ]);

        return $this->back($request, $model, 'Task updated.');
    }

    public function status(Request $request, int $task): RedirectResponse
    {
        $model = $this->find($request, $task);
        $data = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ]);

        $model->update(['status' => $data['status']]);

        return $this->back($request, $model);
    }

    public function destroy(Request $request, int $task): RedirectResponse
    {
        $model = $this->find($request, $task);

        if ($model->series_id) {
            // Soft-delete so this day's occurrence is not created again.
            $model->delete();

            return $this->back($request, $model, 'Removed from this day. The task still repeats on other days.');
        }

        $model->forceDelete();

        return $this->back($request, $model, 'Task deleted.');
    }

    private function find(Request $request, int $id): PlanTask
    {
        // Another user's id is a 404.
        return $request->user()->planTasks()->findOrFail($id);
    }

    private function rules(Request $request): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'hour' => ['required', 'integer', 'between:0,23'],
            'end_hour' => ['nullable', 'integer', 'between:1,24', 'gt:hour'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
        ];
    }

    /** The home (Day) page for a date; today's is plain "/". */
    private static function dayUrl(string $date): string
    {
        return $date === now()->format('Y-m-d') ? rtrim(url('/'), '/').'/' : route('day', ['date' => $date]);
    }

    /** Return to the page the form was on: the calendar, or the planner scrolled to the task's hour. */
    private function back(Request $request, PlanTask $task, ?string $status = null): RedirectResponse
    {
        $url = match ($request->input('return')) {
            'calendar' => route('calendar', ['date' => $task->date]).'#day',
            'day' => self::dayUrl($task->date).'#plan',
            default => route('plan', ['date' => $task->date]).'#h'.sprintf('%02d', $task->hour),
        };

        $redirect = redirect()->to($url);

        return $status ? $redirect->with('status', $status) : $redirect;
    }
}
