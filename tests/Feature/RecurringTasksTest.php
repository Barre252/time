<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\PlanSeries;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringTasksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Sunday 29 November 2026.
        CarbonImmutable::setTestNow('2026-11-29 10:00:00');
        config(['hourtrack.week_start' => 1]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function series(User $user, array $attributes = []): PlanSeries
    {
        return PlanSeries::factory()->for($user)->create($attributes + ['title' => 'Fajr', 'hour' => 5, 'starts_on' => '2026-11-29']);
    }

    public function test_adding_a_repeating_task_from_the_planner_creates_a_series(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();

        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-29', 'hour' => 5, 'title' => 'Fajr', 'category_id' => $category->id, 'repeat' => 'daily',
        ])->assertRedirect('/plan?date=2026-11-29#h05');

        $series = $user->planSeries()->sole();
        $this->assertSame(['Fajr', 5, 'weekly', PlanSeries::EVERY_DAY, 1, '2026-11-29', $category->id],
            [$series->title, $series->hour, $series->frequency, $series->weekdays, $series->interval_weeks, $series->starts_on, $series->category_id]);
        $this->assertSame(1, $user->planTasks()->where('series_id', $series->id)->where('date', '2026-11-29')->count());
    }

    public function test_daily_series_appears_on_every_day_from_its_start(): void
    {
        $user = User::factory()->create();
        $this->series($user);

        $this->actingAs($user)->get('/plan?date=2026-11-28')->assertDontSee('Fajr');
        $this->actingAs($user)->get('/plan?date=2026-11-29')->assertSee('Fajr')->assertSee('↻ Every day');
        $this->actingAs($user)->get('/plan?date=2026-12-15')->assertSee('Fajr');

        // Viewing a day twice does not duplicate its occurrence.
        $this->actingAs($user)->get('/plan?date=2026-12-15');
        $this->assertSame(1, PlanTask::where('date', '2026-12-15')->count());
    }

    public function test_weekly_series_only_on_chosen_weekdays(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-30', 'hour' => 18, 'title' => 'Gym', 'repeat' => 'weekly', 'weekdays' => [1, 3, 5],
        ]);

        $series = $user->planSeries()->sole();
        $this->assertSame('Mon, Wed, Fri', $series->describe());

        foreach (['2026-11-30' => true, '2026-12-01' => false, '2026-12-02' => true, '2026-12-04' => true, '2026-12-06' => false] as $date => $expected) {
            $this->assertSame($expected, $series->occursOn(CarbonImmutable::parse($date)), $date);
        }

        $this->actingAs($user)->get('/calendar?date=2026-12-01');
        $this->assertSame(
            ['2026-11-30', '2026-12-02', '2026-12-04', '2026-12-07'],
            $user->planTasks()->where('date', '<=', '2026-12-07')->orderBy('date')->pluck('date')->all()
        );
    }

    public function test_every_two_weeks_and_monthly(): void
    {
        $user = User::factory()->create();
        $biweekly = $this->series($user, ['weekdays' => 1 << 6, 'interval_weeks' => 2, 'starts_on' => '2026-11-28']); // Saturdays
        $monthly = $this->series($user, ['frequency' => 'monthly', 'weekdays' => 0, 'starts_on' => '2026-01-31']);

        $this->assertTrue($biweekly->occursOn(CarbonImmutable::parse('2026-11-28')));
        $this->assertFalse($biweekly->occursOn(CarbonImmutable::parse('2026-12-05')));
        $this->assertTrue($biweekly->occursOn(CarbonImmutable::parse('2026-12-12')));
        $this->assertSame('Every 2 weeks · Sat', $biweekly->describe());

        // The 31st falls back to the last day of shorter months.
        $this->assertTrue($monthly->occursOn(CarbonImmutable::parse('2026-02-28')));
        $this->assertFalse($monthly->occursOn(CarbonImmutable::parse('2026-02-27')));
        $this->assertTrue($monthly->occursOn(CarbonImmutable::parse('2026-04-30')));
        $this->assertTrue($monthly->occursOn(CarbonImmutable::parse('2026-05-31')));
        $this->assertSame('Monthly on the 31st', $monthly->describe());
    }

    public function test_each_occurrence_has_its_own_status(): void
    {
        $user = User::factory()->create();
        $this->series($user);
        $this->actingAs($user)->get('/calendar?date=2026-11-30');

        $sunday = PlanTask::where('date', '2026-11-29')->sole();
        $monday = PlanTask::where('date', '2026-11-30')->sole();

        $this->actingAs($user)->patch("/plan/tasks/{$sunday->id}/status", ['status' => 'done']);
        $this->actingAs($user)->patch("/plan/tasks/{$monday->id}/status", ['status' => 'skipped']);

        $this->assertSame(TaskStatus::Done, $sunday->fresh()->status);
        $this->assertSame(TaskStatus::Skipped, $monday->fresh()->status);
        $this->assertSame(TaskStatus::Todo, PlanTask::where('date', '2026-12-01')->sole()->status);
    }

    public function test_removing_one_occurrence_keeps_the_series(): void
    {
        $user = User::factory()->create();
        $this->series($user);
        $this->actingAs($user)->get('/plan?date=2026-12-01');
        $task = PlanTask::where('date', '2026-12-01')->sole();

        $this->actingAs($user)->delete("/plan/tasks/{$task->id}")->assertSessionHas('status');

        // Removed from that day for good, still on the others.
        $this->actingAs($user)->get('/plan?date=2026-12-01')->assertDontSee('Fajr');
        $this->actingAs($user)->get('/plan?date=2026-12-02')->assertSee('Fajr');
        $this->assertSoftDeleted($task);
    }

    public function test_editing_a_series_updates_upcoming_unmarked_days_only(): void
    {
        $user = User::factory()->create();
        $series = $this->series($user, ['starts_on' => '2026-11-27']);
        $this->actingAs($user)->get('/calendar?date=2026-11-29'); // materializes 27 Nov .. 6 Dec

        $past = PlanTask::where('date', '2026-11-28')->sole();
        $marked = PlanTask::where('date', '2026-12-01')->sole();
        $marked->update(['status' => 'skipped']);

        $this->actingAs($user)->put("/plan/repeating/{$series->id}", [
            'title' => 'Fajr prayer', 'hour' => 6, 'repeat' => 'weekly', 'weekdays' => [0, 1, 2, 3, 4, 5],
        ])->assertRedirect('/plan/repeating#series-'.$series->id);

        $series->refresh();
        $this->assertSame(['Fajr prayer', 6, 0b0111111], [$series->title, $series->hour, $series->weekdays]);

        // Past day and already-marked day are untouched.
        $this->assertSame(['Fajr', 5], [$past->fresh()->title, $past->fresh()->hour]);
        $this->assertSame(['Fajr', 'skipped'], [$marked->fresh()->title, $marked->fresh()->status->value]);

        // Upcoming days follow the new settings; Saturday 5 Dec no longer repeats.
        $this->actingAs($user)->get('/calendar?date=2026-11-29');
        $this->assertSame(['Fajr prayer', 6], [PlanTask::where('date', '2026-12-02')->sole()->title, PlanTask::where('date', '2026-12-02')->sole()->hour]);
        $this->assertSame(0, PlanTask::where('date', '2026-12-05')->count());
    }

    public function test_stopping_a_series_keeps_history_and_ends_after_today(): void
    {
        $user = User::factory()->create();
        $series = $this->series($user, ['starts_on' => '2026-11-27']);
        $this->actingAs($user)->get('/calendar?date=2026-11-29');
        PlanTask::where('date', '2026-11-28')->update(['status' => 'done']);

        $this->actingAs($user)->post("/plan/repeating/{$series->id}/stop")->assertRedirect('/plan/repeating');

        $this->assertSame('2026-11-29', $series->fresh()->ends_on);
        $this->assertSame(['2026-11-27', '2026-11-28', '2026-11-29'], PlanTask::orderBy('date')->pluck('date')->all());
        $this->assertSame('done', PlanTask::where('date', '2026-11-28')->sole()->status->value);

        $this->actingAs($user)->get('/plan?date=2026-12-03');
        $this->assertSame(0, PlanTask::where('date', '>', '2026-11-29')->count());
        $this->actingAs($user)->get('/plan/repeating')->assertSee('until 29 Nov 2026');

        CarbonImmutable::setTestNow('2026-11-30 08:00:00');
        $this->actingAs($user)->get('/plan/repeating')->assertSee('Stopped (1)')->assertSee('stopped 29 Nov 2026');
    }

    public function test_deleting_a_series_removes_all_its_days(): void
    {
        $user = User::factory()->create();
        $series = $this->series($user);
        $oneOff = PlanTask::factory()->for($user)->create(['date' => '2026-11-29', 'title' => 'One-off']);
        $this->actingAs($user)->get('/calendar?date=2026-11-29');

        $this->actingAs($user)->delete("/plan/repeating/{$series->id}")->assertRedirect('/plan/repeating');

        $this->assertModelMissing($series);
        $this->assertSame([$oneOff->id], PlanTask::withTrashed()->pluck('id')->all());
    }

    public function test_series_can_be_created_on_the_repeating_page_with_an_end_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plan/repeating', [
            'title' => 'Math class', 'hour' => 8, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-11',
            'repeat' => 'weekly', 'weekdays' => [2, 4],
        ])->assertRedirect();

        $this->actingAs($user)->get('/calendar?date=2026-12-01');
        $this->assertSame(['2026-12-01', '2026-12-03', '2026-12-08', '2026-12-10'], PlanTask::orderBy('date')->pluck('date')->all());
        $this->actingAs($user)->get('/plan/repeating')->assertSee('Math class')->assertSee('Tue, Thu')->assertSee('until 11 Dec 2026');
    }

    public function test_repeat_input_is_validated(): void
    {
        $user = User::factory()->create();
        $base = ['date' => '2026-11-29', 'hour' => 9, 'title' => 'Ok'];

        $this->actingAs($user)->post('/plan/tasks', ['repeat' => 'hourly'] + $base)->assertSessionHasErrors('repeat');
        $this->actingAs($user)->post('/plan/tasks', ['repeat' => 'weekly'] + $base)->assertSessionHasErrors('weekdays');
        $this->actingAs($user)->post('/plan/tasks', ['repeat' => 'weekly', 'weekdays' => [7]] + $base)->assertSessionHasErrors('weekdays.0');
        $this->actingAs($user)->post('/plan/tasks', ['repeat' => 'daily', 'ends_on' => '2026-11-01'] + $base)->assertSessionHasErrors('ends_on');

        $this->assertSame(0, PlanSeries::count());
        $this->assertSame(0, PlanTask::count());

        // "Doesn't repeat" is a plain one-off task.
        $this->actingAs($user)->post('/plan/tasks', ['repeat' => 'none'] + $base);
        $this->assertSame([0, 1], [PlanSeries::count(), PlanTask::count()]);
    }

    public function test_users_cannot_see_or_change_each_others_series(): void
    {
        $owner = User::factory()->create();
        $series = $this->series($owner, ['title' => 'Private habit']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get('/plan?date=2026-11-29')->assertDontSee('Private habit');
        $this->actingAs($intruder)->get('/plan/repeating')->assertDontSee('Private habit');
        $this->actingAs($intruder)->put("/plan/repeating/{$series->id}", ['title' => 'x', 'hour' => 1, 'repeat' => 'daily'])->assertNotFound();
        $this->actingAs($intruder)->post("/plan/repeating/{$series->id}/stop")->assertNotFound();
        $this->actingAs($intruder)->delete("/plan/repeating/{$series->id}")->assertNotFound();

        $this->assertSame(['Private habit', null], [$series->fresh()->title, $series->fresh()->ends_on]);
        $this->assertSame(0, PlanTask::where('user_id', $intruder->id)->count());
    }
}
