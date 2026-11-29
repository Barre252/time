<?php

namespace Tests\Feature;

use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_month_grid_shows_per_day_done_counts(): void
    {
        $user = User::factory()->create();
        PlanTask::factory()->for($user)->create(['date' => '2026-11-10', 'status' => 'done']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-10', 'status' => 'todo']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-10', 'status' => 'doing']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-12', 'status' => 'done']);

        $this->actingAs($user)->get('/calendar?date=2026-11-01')->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Tuesday 10 November: 1 of 3 tasks done')
            ->assertSee('Thursday 12 November: 1 of 1 tasks done')
            ->assertSee('Wednesday 11 November: no tasks');
    }

    public function test_grid_starts_on_the_configured_week_day(): void
    {
        $user = User::factory()->create();

        // November 2026 starts on a Sunday; a Monday-first grid starts on 26 October.
        config(['hourtrack.week_start' => 1]);
        $this->actingAs($user)->get('/calendar?date=2026-11-15')
            ->assertSee('date=2026-10-26', false)->assertDontSee('date=2026-10-25', false)
            ->assertSee('date=2026-12-06', false)->assertDontSee('date=2026-12-07', false);

        config(['hourtrack.week_start' => 6]);
        $this->actingAs($user)->get('/calendar?date=2026-11-15')
            ->assertSee('date=2026-10-31', false)->assertDontSee('date=2026-10-30', false)
            ->assertSee('date=2026-12-04', false)->assertDontSee('date=2026-12-05', false);
    }

    public function test_selected_day_tasks_can_be_managed_from_the_calendar(): void
    {
        $user = User::factory()->create();
        PlanTask::factory()->for($user)->create(['date' => '2026-11-20', 'hour' => 9, 'title' => 'Selected day task']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-21', 'hour' => 9, 'title' => 'Other day task']);

        $this->actingAs($user)->get('/calendar?date=2026-11-20')
            ->assertSee('Selected day task')->assertDontSee('Other day task');

        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-20', 'hour' => 11, 'title' => 'From calendar', 'return' => 'calendar',
        ])->assertRedirect('/calendar?date=2026-11-20#day');

        $task = $user->planTasks()->where('title', 'From calendar')->sole();
        $this->actingAs($user)->patch("/plan/tasks/{$task->id}/status", ['status' => 'done', 'return' => 'calendar'])
            ->assertRedirect('/calendar?date=2026-11-20#day');
        $this->assertSame('done', $task->fresh()->status->value);
    }

    public function test_month_navigation_keeps_day_and_clamps_short_months(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/calendar?date=2026-01-31')
            ->assertSee('date=2026-02-28', false)   // next month, clamped
            ->assertSee('date=2025-12-31', false);  // previous month
    }

    public function test_defaults_to_current_month(): void
    {
        CarbonImmutable::setTestNow('2026-11-29 08:00:00');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/calendar')->assertOk()->assertSee('November 2026')->assertDontSee('This month');
        $this->actingAs($user)->get('/calendar?date=2027-03-04')->assertSee('March 2027')->assertSee('This month');
    }
}
