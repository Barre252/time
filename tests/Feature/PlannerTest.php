<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_planner_lists_all_24_hours_with_tasks_in_their_hour(): void
    {
        $user = User::factory()->create();
        PlanTask::factory()->for($user)->create(['date' => '2026-11-29', 'hour' => 9, 'title' => 'Write report']);
        PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 9, 'title' => 'Tomorrow thing']);

        $response = $this->actingAs($user)->get('/plan?date=2026-11-29')->assertOk();

        foreach (range(0, 23) as $h) {
            $response->assertSee('id="h'.sprintf('%02d', $h).'"', false);
        }
        $response->assertSee('Write report')->assertDontSee('Tomorrow thing');
    }

    public function test_user_can_add_a_task_to_an_hour(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();

        $this->actingAs($user)->post('/plan/tasks', [
            'date' => '2026-11-29', 'hour' => 14, 'title' => 'Gym', 'category_id' => $category->id,
        ])->assertRedirect('/plan?date=2026-11-29#h14');

        $task = $user->planTasks()->sole();
        $this->assertSame(['2026-11-29', 14, 'Gym', TaskStatus::Todo, $category->id],
            [$task->date, $task->hour, $task->title, $task->status, $task->category_id]);
    }

    public function test_an_hour_can_hold_several_tasks(): void
    {
        $user = User::factory()->create();
        foreach (['A', 'B', 'C'] as $title) {
            $this->actingAs($user)->post('/plan/tasks', ['date' => '2026-11-29', 'hour' => 8, 'title' => $title]);
        }

        $this->assertSame(3, $user->planTasks()->where('hour', 8)->count());
        $this->actingAs($user)->get('/plan?date=2026-11-29')->assertSeeInOrder(['A', 'B', 'C']);
    }

    public function test_task_input_is_validated(): void
    {
        $user = User::factory()->create();
        $other = Category::factory()->for(User::factory()->create())->create();
        $base = ['date' => '2026-11-29', 'hour' => 9, 'title' => 'Ok'];

        $this->actingAs($user)->post('/plan/tasks', ['hour' => 24] + $base)->assertSessionHasErrors('hour');
        $this->actingAs($user)->post('/plan/tasks', ['hour' => -1] + $base)->assertSessionHasErrors('hour');
        $this->actingAs($user)->post('/plan/tasks', ['title' => ''] + $base)->assertSessionHasErrors('title');
        $this->actingAs($user)->post('/plan/tasks', ['title' => str_repeat('a', 121)] + $base)->assertSessionHasErrors('title');
        $this->actingAs($user)->post('/plan/tasks', ['date' => '29/11/2026'] + $base)->assertSessionHasErrors('date');
        $this->actingAs($user)->post('/plan/tasks', ['category_id' => $other->id] + $base)->assertSessionHasErrors('category_id');

        $this->assertSame(0, PlanTask::count());
    }

    public function test_status_is_changed_manually(): void
    {
        $user = User::factory()->create();
        $task = PlanTask::factory()->for($user)->create(['date' => '2026-11-29', 'hour' => 7]);

        foreach (['doing', 'done', 'skipped', 'todo'] as $status) {
            $this->actingAs($user)->patch("/plan/tasks/{$task->id}/status", ['status' => $status])
                ->assertRedirect('/plan?date=2026-11-29#h07');
            $this->assertSame($status, $task->fresh()->status->value);
        }

        $this->actingAs($user)->patch("/plan/tasks/{$task->id}/status", ['status' => 'finished'])->assertSessionHasErrors('status');
        $this->assertSame('todo', $task->fresh()->status->value);
    }

    public function test_task_can_be_edited_and_moved_to_another_hour(): void
    {
        $user = User::factory()->create();
        $task = PlanTask::factory()->for($user)->create(['date' => '2026-11-29', 'hour' => 7, 'status' => 'doing']);

        $this->actingAs($user)->put("/plan/tasks/{$task->id}", ['title' => 'Renamed', 'hour' => 20])
            ->assertRedirect('/plan?date=2026-11-29#h20');

        $task->refresh();
        $this->assertSame(['Renamed', 20, 'doing'], [$task->title, $task->hour, $task->status->value]);
    }

    public function test_task_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $task = PlanTask::factory()->for($user)->create();

        $this->actingAs($user)->delete("/plan/tasks/{$task->id}")->assertRedirect();
        $this->assertModelMissing($task);
    }

    public function test_users_cannot_see_or_touch_each_others_tasks(): void
    {
        $owner = User::factory()->create();
        $task = PlanTask::factory()->for($owner)->create(['date' => '2026-11-29', 'title' => 'Private plan']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get('/plan?date=2026-11-29')->assertDontSee('Private plan');
        $this->actingAs($intruder)->get('/calendar?date=2026-11-29')->assertDontSee('Private plan');
        $this->actingAs($intruder)->patch("/plan/tasks/{$task->id}/status", ['status' => 'done'])->assertNotFound();
        $this->actingAs($intruder)->put("/plan/tasks/{$task->id}", ['title' => 'x', 'hour' => 1])->assertNotFound();
        $this->actingAs($intruder)->delete("/plan/tasks/{$task->id}")->assertNotFound();

        $this->assertSame(['Private plan', 'todo'], [$task->fresh()->title, $task->fresh()->status->value]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/plan')->assertRedirect('/login');
        $this->get('/calendar')->assertRedirect('/login');
        $this->post('/plan/tasks', [])->assertRedirect('/login');
    }

    public function test_today_highlights_the_current_hour(): void
    {
        CarbonImmutable::setTestNow('2026-11-29 15:20:00');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/plan')->assertOk()->assertSee('now-badge', false)->assertSee('planner(15)', false);
        $this->actingAs($user)->get('/plan?date=2026-11-28')->assertDontSee('now-badge', false);
    }

    public function test_invalid_plan_date_falls_back_to_today(): void
    {
        CarbonImmutable::setTestNow('2026-11-29 10:00:00');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/plan?date=2026-02-31')->assertOk()->assertSee('value="2026-11-29"', false);
    }

    public function test_deleting_a_category_keeps_planned_tasks(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        $task = PlanTask::factory()->for($user)->for($category)->create();

        $this->actingAs($user)->delete("/categories/{$category->id}");

        $this->assertModelExists($task);
        $this->assertNull($task->fresh()->category_id);
    }
}
