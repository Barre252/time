<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\PlanSeries;
use App\Services\Recurrence;
use App\Support\DateParam;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Repeating tasks: list, create, edit, stop and delete series. Scoped to the signed-in user. */
class PlanSeriesController extends Controller
{
    /** Validation messages shared with the task forms. */
    public const MESSAGES = [
        'end_hour.gt' => 'The finish time must be after the start time.',
        'end_hour.between' => 'The finish time must be between 01:00 and 24:00.',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = CarbonImmutable::now()->startOfDay();
        $weekStart = $today->startOfWeek(PlanSeries::weekStart());

        $series = $user->planSeries()->with('category')->orderBy('hour')->orderBy('title')->get();

        // This week's done/total per series, for a quick consistency check.
        Recurrence::materialize($user, $weekStart, $weekStart->addDays(6));
        $week = $user->planTasks()
            ->whereNotNull('series_id')
            ->whereBetween('date', [$weekStart->format('Y-m-d'), $weekStart->addDays(6)->format('Y-m-d')])
            ->get(['series_id', 'status'])
            ->groupBy('series_id')
            ->map(fn ($tasks) => ['done' => $tasks->where('status', TaskStatus::Done)->count(), 'total' => $tasks->count()]);

        [$ended, $active] = $series->partition(fn (PlanSeries $s) => $s->hasEnded($today));

        return view('series', [
            'active' => $active,
            'ended' => $ended,
            'week' => $week,
            'today' => $today,
            'categories' => $user->categories()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request) + self::repeatRules(true, 'starts_on') + [
            'starts_on' => ['required', 'date_format:Y-m-d'],
        ], self::MESSAGES);

        $series = self::createSeries($request, $data, DateParam::parse($data['starts_on']));

        return redirect()->to(route('plan-series.index').'#series-'.$series->id)->with('status', 'Repeating task added.');
    }

    public function update(Request $request, int $series): RedirectResponse
    {
        $model = $this->find($request, $series);
        $data = $request->validate($this->rules($request) + self::repeatRules(true, $model->startDate()->format('Y-m-d')), self::MESSAGES);

        $model->fill([
            'title' => $data['title'],
            'hour' => (int) $data['hour'],
            'end_hour' => isset($data['end_hour']) ? (int) $data['end_hour'] : null,
            'category_id' => $data['category_id'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
        ] + Recurrence::attributes($data['repeat'], $data['weekdays'] ?? [], $model->startDate()))->save();

        // Upcoming occurrences that have not been started follow the new settings.
        Recurrence::resetUpcoming($model, CarbonImmutable::now()->startOfDay());

        return redirect()->to(route('plan-series.index').'#series-'.$model->id)->with('status', 'Repeating task updated. Upcoming days follow the new settings.');
    }

    /** Stop repeating after today. Past and today's occurrences stay, with their statuses. */
    public function stop(Request $request, int $series): RedirectResponse
    {
        $model = $this->find($request, $series);
        $today = CarbonImmutable::now()->startOfDay();
        $end = $model->startDate()->gt($today) ? $model->startDate()->subDay() : $today;

        $model->update(['ends_on' => $end->format('Y-m-d')]);
        Recurrence::resetUpcoming($model, $end->addDay());

        return redirect()->to(route('plan-series.index'))->with('status', 'Stopped repeating “'.$model->title.'”. Earlier days are kept.');
    }

    /** Delete the series and every occurrence of it, past ones included. */
    public function destroy(Request $request, int $series): RedirectResponse
    {
        $model = $this->find($request, $series);
        $model->tasks()->withTrashed()->forceDelete();
        $model->delete();

        return redirect()->to(route('plan-series.index'))->with('status', 'Repeating task and all its days deleted.');
    }

    /**
     * Create a series starting on $start and its first occurrence.
     *
     * @param  array<string, mixed>  $data  validated title/hour/category_id/repeat/weekdays/ends_on
     */
    public static function createSeries(Request $request, array $data, CarbonImmutable $start): PlanSeries
    {
        $user = $request->user();
        $series = $user->planSeries()->create([
            'title' => $data['title'],
            'hour' => (int) $data['hour'],
            'end_hour' => isset($data['end_hour']) ? (int) $data['end_hour'] : null,
            'category_id' => $data['category_id'] ?? null,
            'starts_on' => $start->format('Y-m-d'),
            'ends_on' => $data['ends_on'] ?? null,
        ] + Recurrence::attributes($data['repeat'], $data['weekdays'] ?? [], $start));

        Recurrence::materialize($user, $start, $start);

        return $series;
    }

    /**
     * Validation for the repeat fields shared by the task and series forms.
     *
     * @param  string  $after  field name or Y-m-d date that ends_on may not precede
     */
    public static function repeatRules(bool $required, string $after): array
    {
        $options = array_keys(Recurrence::OPTIONS);

        return [
            'repeat' => [$required ? 'required' : 'nullable', Rule::in($required ? $options : ['none', ...$options])],
            'weekdays' => ['array', 'required_if:repeat,weekly,biweekly'],
            'weekdays.*' => ['integer', 'between:0,6'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$after],
        ];
    }

    private function find(Request $request, int $id): PlanSeries
    {
        // Another user's id is a 404.
        return $request->user()->planSeries()->findOrFail($id);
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
}
