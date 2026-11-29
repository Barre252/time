<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\PlanTask;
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
        ]);

        $task = $request->user()->planTasks()->create([
            'date' => $data['date'],
            'hour' => (int) $data['hour'],
            'title' => $data['title'],
            'category_id' => $data['category_id'] ?? null,
            'status' => TaskStatus::Todo,
        ]);

        return $this->back($request, $task, 'Task added.');
    }

    public function update(Request $request, int $task): RedirectResponse
    {
        $model = $this->find($request, $task);
        $data = $request->validate($this->rules($request));

        $model->update([
            'hour' => (int) $data['hour'],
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
        $model->delete();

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
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
        ];
    }

    /** Return to the page the form was on: the calendar, or the planner scrolled to the task's hour. */
    private function back(Request $request, PlanTask $task, ?string $status = null): RedirectResponse
    {
        $url = $request->input('return') === 'calendar'
            ? route('calendar', ['date' => $task->date]).'#day'
            : route('plan', ['date' => $task->date]).'#h'.sprintf('%02d', $task->hour);

        $redirect = redirect()->to($url);

        return $status ? $redirect->with('status', $status) : $redirect;
    }
}
