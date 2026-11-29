<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\PlanSeries;
use App\Models\PlanTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Wednesday 2 December 2026; with Monday-first weeks this week is 30 Nov - 6 Dec.
        CarbonImmutable::setTestNow('2026-12-02 12:00:00');
        config(['hourtrack.week_start' => 1]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function entry(User $user, ?Category $category, string $start, string $end): Entry
    {
        return Entry::factory()->for($user)->create([
            'category_id' => $category?->id,
            'started_at' => CarbonImmutable::parse($start),
            'ended_at' => CarbonImmutable::parse($end),
        ]);
    }

    public function test_review_counts_planned_tasks_done_and_skipped_for_the_week(): void
    {
        $user = User::factory()->create();
        foreach (['done', 'done', 'skipped', 'todo'] as $i => $status) {
            PlanTask::factory()->for($user)->create(['date' => '2026-11-30', 'hour' => 8 + $i, 'status' => $status, 'title' => "Task $status $i"]);
        }
        PlanTask::factory()->for($user)->create(['date' => '2026-11-29', 'status' => 'done', 'title' => 'Last week']);
        PlanTask::factory()->for($user)->create(['date' => '2026-12-07', 'status' => 'done', 'title' => 'Following week task']);

        $this->actingAs($user)->get('/review')->assertOk()
            ->assertSee('30 Nov – 6 Dec 2026')
            ->assertSee('This week')
            ->assertSee('2 of 4 done')
            ->assertSee('Skipped (1)')
            ->assertSee('Task skipped 2')
            ->assertSee('Not marked (1)')
            ->assertSee('Task todo 3')
            ->assertSee('Done: +1 vs last week')
            ->assertSee('Monday 30 November: 2 of 4 done, 1 skipped')
            ->assertDontSee('Following week task');
    }

    public function test_review_includes_repeating_tasks_even_on_days_not_opened(): void
    {
        $user = User::factory()->create();
        PlanSeries::factory()->for($user)->create(['title' => 'Fajr', 'hour' => 5, 'starts_on' => '2026-11-01']);
        $this->actingAs($user)->get('/plan?date=2026-11-30');
        PlanTask::where('date', '2026-11-30')->update(['status' => 'done']);

        $this->actingAs($user)->get('/review')
            ->assertSee('Repeating tasks')
            ->assertSee('1/7')
            ->assertSee('1 of 7 done');
    }

    public function test_review_shows_tracked_hours_by_category_with_top_categories(): void
    {
        $user = User::factory()->create();
        $work = Category::factory()->for($user)->create(['name' => 'Deep work', 'color' => '#2fb5a3']);
        $gym = Category::factory()->for($user)->create(['name' => 'Gym', 'color' => '#4caf50']);

        $this->entry($user, $work, '2026-11-30 09:00', '2026-11-30 12:00');
        $this->entry($user, $work, '2026-12-01 09:00', '2026-12-01 11:00');
        $this->entry($user, $gym, '2026-12-01 18:00', '2026-12-01 19:00');
        // Crosses into the week at midnight: only 1h counts.
        $this->entry($user, $gym, '2026-11-29 23:00', '2026-11-30 01:00');
        // Last week only.
        $this->entry($user, $work, '2026-11-25 09:00', '2026-11-25 10:00');

        $this->actingAs($user)->get('/review')
            ->assertSeeInOrder(['Tracked hours by category', '#1', 'Deep work', '5', '#2', 'Gym', '2'])
            ->assertSee('Tracked: +5h vs last week');
    }

    public function test_week_navigation_and_any_day_maps_to_its_week(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/review?week=2026-11-26')
            ->assertSee('23 Nov – 29 Nov 2026')
            ->assertSee('week=2026-11-16', false)
            ->assertSee('week=2026-11-30', false)
            ->assertDontSee('daynav-label">This week', false);

        config(['hourtrack.week_start' => 6]);
        $this->actingAs($user)->get('/review?week=2026-11-26')->assertSee('21 Nov – 27 Nov 2026');

        $this->actingAs($user)->get('/review?week=nonsense')->assertOk()->assertSee('28 Nov – 4 Dec 2026');
    }

    public function test_review_is_private_and_needs_login(): void
    {
        $this->get('/review')->assertRedirect('/login');

        $owner = User::factory()->create();
        PlanTask::factory()->for($owner)->create(['date' => '2026-12-01', 'status' => 'skipped', 'title' => 'Secret task']);

        $this->actingAs(User::factory()->create())->get('/review')->assertOk()->assertDontSee('Secret task');
    }
}
