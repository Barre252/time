<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TimerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_start_creates_a_running_entry(): void
    {
        Carbon::setTestNow('2026-11-28 09:15:00');
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();

        $this->actingAs($user)
            ->post('/timer/start', ['task' => 'Write report', 'category_id' => $category->id])
            ->assertRedirect(route('day'));

        $entry = $user->entries()->sole();
        $this->assertSame('Write report', $entry->task);
        $this->assertSame($category->id, $entry->category_id);
        $this->assertSame('2026-11-28 09:15:00', $entry->started_at->format('Y-m-d H:i:s'));
        $this->assertNull($entry->ended_at);
    }

    public function test_starting_a_timer_stops_the_running_one(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow('2026-11-28 09:00:00');
        $this->actingAs($user)->post('/timer/start', ['task' => 'First']);

        Carbon::setTestNow('2026-11-28 10:30:00');
        $this->actingAs($user)->post('/timer/start', ['task' => 'Second']);

        $first = $user->entries()->where('task', 'First')->sole();
        $this->assertSame('2026-11-28 10:30:00', $first->ended_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $user->entries()->running()->count());
        $this->assertSame('Second', $user->entries()->running()->sole()->task);
    }

    public function test_stop_ends_the_running_entry(): void
    {
        $user = User::factory()->create();
        Carbon::setTestNow('2026-11-28 09:00:00');
        $this->actingAs($user)->post('/timer/start', ['task' => 'Focus']);

        Carbon::setTestNow('2026-11-28 09:45:00');
        $this->actingAs($user)->post('/timer/stop')->assertSessionHas('status', 'Timer stopped.');

        $entry = $user->entries()->sole();
        $this->assertSame('2026-11-28 09:45:00', $entry->ended_at->format('Y-m-d H:i:s'));
    }

    public function test_stop_without_running_timer_is_harmless(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/timer/stop')->assertSessionHas('status', 'No timer was running.');
    }

    public function test_running_entry_shows_live_counter_on_day_view(): void
    {
        Carbon::setTestNow('2026-11-28 09:00:00');
        $user = User::factory()->create();
        Entry::factory()->for($user)->running()->create(['task' => 'Deep work', 'started_at' => '2026-11-28 08:30:00']);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Deep work')
            ->assertSee('elapsed(1800)', false)
            ->assertSee('00:30:00')
            ->assertSee('Stop');
    }

    public function test_start_validates_task_and_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/timer/start', ['task' => ''])->assertSessionHasErrors('task');
        $this->actingAs($user)->post('/timer/start', ['task' => str_repeat('a', 121)])->assertSessionHasErrors('task');
        $this->actingAs($user)->post('/timer/start', ['task' => 'x', 'category_id' => 99999])->assertSessionHasErrors('category_id');

        $this->assertSame(0, Entry::count());
    }
}
