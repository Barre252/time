<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $other;

    private Entry $otherEntry;

    private Category $otherCategory;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-28 12:00:00');

        $this->me = User::factory()->create();
        $this->other = User::factory()->create();
        $this->otherCategory = Category::factory()->for($this->other)->create(['name' => 'SecretCategory']);
        $this->otherEntry = Entry::factory()->for($this->other)->for($this->otherCategory)->create([
            'task' => 'Secret task',
            'started_at' => '2026-11-28 08:00:00',
            'ended_at' => '2026-11-28 09:00:00',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_cannot_see_other_users_entries_or_categories(): void
    {
        $this->actingAs($this->me)->get('/?date=2026-11-28')
            ->assertOk()->assertDontSee('Secret task')->assertDontSee('SecretCategory');
        $this->actingAs($this->me)->get('/reports?days=7')
            ->assertOk()->assertDontSee('SecretCategory');
        $this->actingAs($this->me)->get('/categories')
            ->assertOk()->assertDontSee('SecretCategory');
    }

    public function test_cannot_delete_other_users_entry(): void
    {
        $this->actingAs($this->me)->delete("/entries/{$this->otherEntry->id}")->assertNotFound();
        $this->assertModelExists($this->otherEntry);
    }

    public function test_cannot_update_or_delete_other_users_category(): void
    {
        $this->actingAs($this->me)
            ->put("/categories/{$this->otherCategory->id}", ['name' => 'Hacked', 'color' => '#000000'])
            ->assertNotFound();
        $this->actingAs($this->me)->delete("/categories/{$this->otherCategory->id}")->assertNotFound();

        $this->assertSame('SecretCategory', $this->otherCategory->fresh()->name);
        $this->assertSame($this->otherCategory->id, $this->otherEntry->fresh()->category_id);
    }

    public function test_cannot_use_other_users_category_for_entries(): void
    {
        $this->actingAs($this->me)
            ->post('/timer/start', ['task' => 'Sneaky', 'category_id' => $this->otherCategory->id])
            ->assertSessionHasErrors('category_id');
        $this->actingAs($this->me)
            ->post('/entries', ['date' => '2026-11-28', 'start' => '10:00', 'end' => '11:00', 'task' => 'Sneaky', 'category_id' => $this->otherCategory->id])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, $this->me->entries()->count());
    }

    public function test_stopping_my_timer_does_not_touch_other_users_timer(): void
    {
        $running = Entry::factory()->for($this->other)->running()->create(['started_at' => '2026-11-28 11:00:00']);

        $this->actingAs($this->me)->post('/timer/start', ['task' => 'Mine']);
        $this->actingAs($this->me)->post('/timer/stop');

        $this->assertNull($running->fresh()->ended_at);
    }

    public function test_other_users_running_timer_is_not_shown(): void
    {
        Entry::factory()->for($this->other)->running()->create(['task' => 'Their timer', 'started_at' => '2026-11-28 11:00:00']);

        $this->actingAs($this->me)->get('/')->assertOk()->assertDontSee('Their timer')->assertDontSee('elapsed(', false);
    }
}
