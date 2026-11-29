<?php

namespace Tests\Feature;

use App\Models\PlanSeries;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinishTimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-11-29 10:00:00'); // Sunday
        config(['hourtrack.week_start' => 1]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_task_can_have_a_finish_time_and_shows_in_every_hour_it_covers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-30', 'hour' => 8, 'end_hour' => 11, 'title' => 'Math class',
        ])->assertRedirect('/plan?date=2026-11-30#h08');

        $task = $user->planTasks()->sole();
        $this->assertSame([8, 11, '08:00–11:00', [8, 9, 10]], [$task->hour, $task->end_hour, $task->timeLabel(), $task->coveredHours()]);

        $html = $this->actingAs($user)->get('/plan?date=2026-11-30')->assertOk()->getContent();

        // Full task at 08:00, a "continues" link at 09:00 and 10:00, nothing at 11:00.
        $this->assertSame(2, substr_count($html, 'href="#task-'.$task->id.'"'));
        $slot = fn (int $h) => substr($html, strpos($html, 'id="h'.sprintf('%02d', $h).'"'), 1200);
        $this->assertStringContainsString('↳ Math class', $slot(9));
        $this->assertStringContainsString('↳ Math class', $slot(10));
        $this->assertStringNotContainsString('Math class', $slot(11));
        $this->assertStringContainsString('08:00–11:00', $html);
    }

    public function test_finish_time_is_optional_and_validated(): void
    {
        $user = User::factory()->create();
        $base = ['date' => '2026-11-30', 'hour' => 8, 'title' => 'Ok'];

        $this->actingAs($user)->post('/plan/tasks', ['end_hour' => 8] + $base)
            ->assertSessionHasErrors(['end_hour' => 'The finish time must be after the start time.']);
        $this->actingAs($user)->post('/plan/tasks', ['end_hour' => 6] + $base)->assertSessionHasErrors('end_hour');
        $this->actingAs($user)->post('/plan/tasks', ['end_hour' => 25] + $base)->assertSessionHasErrors('end_hour');
        $this->assertSame(0, PlanTask::count());

        // Up to midnight is allowed; empty means no finish time.
        $this->actingAs($user)->post('/plan/tasks', ['hour' => 22, 'end_hour' => 24] + $base)->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/plan/tasks', ['end_hour' => ''] + $base)->assertSessionHasNoErrors();
        $this->assertSame([24, null], PlanTask::orderBy('id')->pluck('end_hour')->all());
    }

    public function test_editing_a_task_changes_or_clears_its_finish_time(): void
    {
        $user = User::factory()->create();
        $task = PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 8, 'end_hour' => 10]);

        $this->actingAs($user)->put("/plan/tasks/{$task->id}", ['title' => 'x', 'hour' => 9, 'end_hour' => 12]);
        $this->assertSame([9, 12], [$task->fresh()->hour, $task->fresh()->end_hour]);

        $this->actingAs($user)->put("/plan/tasks/{$task->id}", ['title' => 'x', 'hour' => 9, 'end_hour' => '']);
        $this->assertNull($task->fresh()->end_hour);
    }

    public function test_repeating_task_three_days_a_week_with_start_and_finish(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plan/repeating', [
            'title' => 'Gym', 'hour' => 17, 'end_hour' => 19, 'starts_on' => '2026-11-30',
            'repeat' => 'weekly', 'weekdays' => [1, 3, 5],
        ])->assertRedirect();

        $series = $user->planSeries()->sole();
        $this->assertSame('17:00–19:00', $series->timeLabel());

        $this->actingAs($user)->get('/calendar?date=2026-12-01');
        $days = PlanTask::where('date', '<=', '2026-12-06')->orderBy('date')->get();
        $this->assertSame(['2026-11-30', '2026-12-02', '2026-12-04'], $days->pluck('date')->all());
        $this->assertSame([19, 19, 19], $days->pluck('end_hour')->all());

        $this->actingAs($user)->get('/plan/repeating')->assertSee('–19:00');
        $this->actingAs($user)->get('/review?week=2026-12-01')->assertSee('17:00–19:00 · Mon, Wed, Fri');

        // Editing the series moves the finish time on upcoming days.
        $this->actingAs($user)->put("/plan/repeating/{$series->id}", [
            'title' => 'Gym', 'hour' => 17, 'end_hour' => 18, 'repeat' => 'weekly', 'weekdays' => [1, 3, 5],
        ]);
        $this->actingAs($user)->get('/plan?date=2026-12-02');
        $this->assertSame(18, PlanTask::where('date', '2026-12-02')->sole()->end_hour);
    }

    public function test_repeating_task_added_from_planner_keeps_finish_time(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-29', 'hour' => 8, 'end_hour' => 10, 'title' => 'Class', 'repeat' => 'daily',
        ]);

        $this->assertSame(10, PlanSeries::sole()->end_hour);
        $this->assertSame(10, PlanTask::sole()->end_hour);
    }
}
