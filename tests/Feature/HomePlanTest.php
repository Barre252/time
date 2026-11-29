<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PlanSeries;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-11-30 09:20:00'); // Monday
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_login_lands_on_home_with_todays_plan_in_time_order(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 14, 'title' => 'Write report']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 8, 'end_hour' => 10, 'title' => 'Math class', 'status' => 'doing']);
        PlanTask::factory()->for($user)->create(['date' => '2026-12-01', 'hour' => 9, 'title' => 'Tomorrow task']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/');

        $this->get('/')->assertOk()
            ->assertSee('30 November')
            ->assertSee('0 of 2 tasks done')
            ->assertSee('2 tasks left · next <b>Write report</b> at 14:00', false)
            ->assertSeeInOrder(["Today's timeline", '08:00', '10:00', 'Math class', '14:00', 'Write report', 'Timer', 'Tracked time'])
            ->assertDontSee('Tomorrow task');
    }

    public function test_task_happening_now_is_highlighted(): void
    {
        $user = User::factory()->create();
        PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 8, 'end_hour' => 10, 'title' => 'Math class']);

        $html = $this->actingAs($user)->get('/')->getContent();
        $this->assertMatchesRegularExpression('/class="htask s-todo is-now"/', $html);
        // The spotlight shows it with big status buttons.
        $this->assertMatchesRegularExpression('/aria-label="Happening now".*?Math class.*?value="done"/s', $html);

        // Another day has no "now".
        $this->actingAs($user)->get('/?date=2026-11-29')->assertDontSee('is-now', false);
    }

    public function test_repeating_tasks_show_on_the_home_page(): void
    {
        $user = User::factory()->create();
        PlanSeries::factory()->for($user)->create(['title' => 'Fajr', 'hour' => 5, 'starts_on' => '2026-11-01']);

        $this->actingAs($user)->get('/')->assertSee('Fajr')->assertSee('↻ Every day');
        $this->assertSame(1, PlanTask::where('date', '2026-11-30')->count());
    }

    public function test_tasks_are_added_changed_and_removed_from_the_home_page(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();

        $this->actingAs($user)->post('/plan/tasks', [
            'return' => 'day', 'date' => '2026-11-30', 'hour' => 17, 'end_hour' => 19, 'title' => 'Gym', 'category_id' => $category->id,
        ])->assertRedirect('/#plan');

        $task = $user->planTasks()->sole();
        $this->actingAs($user)->patch("/plan/tasks/{$task->id}/status", ['status' => 'done', 'return' => 'day'])->assertRedirect('/#plan');
        $this->actingAs($user)->put("/plan/tasks/{$task->id}", ['title' => 'Gym', 'hour' => 18, 'end_hour' => 20, 'return' => 'day'])->assertRedirect('/#plan');
        $this->assertSame(['done', 18, 20], [$task->fresh()->status->value, $task->fresh()->hour, $task->fresh()->end_hour]);

        $this->actingAs($user)->get('/')->assertSee('1 of 1 tasks done')->assertSee('All planned tasks are handled.');

        // Another day returns to that day's home page.
        $other = PlanTask::factory()->for($user)->create(['date' => '2026-12-02']);
        $this->actingAs($user)->delete("/plan/tasks/{$other->id}", ['return' => 'day'])->assertRedirect('/?date=2026-12-02#plan');
    }

    public function test_timer_can_be_started_from_a_planned_task(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        PlanTask::factory()->for($user)->for($category)->create(['date' => '2026-11-30', 'hour' => 9, 'title' => 'Study']);

        $this->actingAs($user)->get('/')->assertSee('Start timer for Study');
        $this->actingAs($user)->post('/timer/start', ['task' => 'Study', 'category_id' => $category->id])->assertRedirect('/');

        $entry = $user->entries()->sole();
        $this->assertSame(['Study', $category->id, null], [$entry->task, $entry->category_id, $entry->ended_at]);
    }

    public function test_planned_vs_tracked_time_per_category(): void
    {
        $user = User::factory()->create();
        $study = Category::factory()->for($user)->create(['name' => 'Study']);
        PlanTask::factory()->for($user)->for($study)->create(['date' => '2026-11-30', 'hour' => 6, 'end_hour' => 9]);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 12, 'status' => 'skipped']);
        \App\Models\Entry::factory()->for($user)->create([
            'category_id' => $study->id,
            'started_at' => CarbonImmutable::parse('2026-11-30 06:00'),
            'ended_at' => CarbonImmutable::parse('2026-11-30 07:30'),
        ]);

        $this->actingAs($user)->get('/')
            ->assertSee('Planned <b>3h</b>', false)
            ->assertSee('Tracked <b>1h 30m</b>', false)
            ->assertSeeInOrder(['Planned vs tracked', 'Study', '1h 30m / 3h']);
    }

    public function test_empty_day_invites_adding_a_task(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertSee('Nothing planned yet.')->assertSee('New task…');
    }
}
