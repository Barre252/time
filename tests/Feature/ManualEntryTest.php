<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualEntryTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-11-27',
            'start' => '13:00',
            'end' => '14:30',
            'task' => 'Lunch with family',
        ], $overrides);
    }

    public function test_manual_entry_is_saved(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();

        $this->actingAs($user)
            ->post('/entries', $this->valid(['category_id' => $category->id]))
            ->assertRedirect(route('day', ['date' => '2026-11-27']));

        $entry = $user->entries()->sole();
        $this->assertSame('2026-11-27 13:00:00', $entry->started_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-27 14:30:00', $entry->ended_at->format('Y-m-d H:i:s'));
        $this->assertSame($category->id, $entry->category_id);
    }

    public function test_end_must_be_after_start(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/entries', $this->valid(['start' => '14:00', 'end' => '13:00']))
            ->assertSessionHasErrors(['end' => 'The end time must be after the start time.']);
        $this->actingAs($user)->post('/entries', $this->valid(['start' => '14:00', 'end' => '14:00']))
            ->assertSessionHasErrors('end');

        $this->assertSame(0, Entry::count());
    }

    public function test_fields_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/entries', [])
            ->assertSessionHasErrors(['date', 'start', 'end', 'task']);
        $this->actingAs($user)->post('/entries', $this->valid(['date' => '2026-02-31']))
            ->assertSessionHasErrors('date');
        $this->actingAs($user)->post('/entries', $this->valid(['date' => '27/11/2026']))
            ->assertSessionHasErrors('date');
        $this->actingAs($user)->post('/entries', $this->valid(['start' => '25:00']))
            ->assertSessionHasErrors('start');
        $this->actingAs($user)->post('/entries', $this->valid(['task' => str_repeat('x', 121)]))
            ->assertSessionHasErrors('task');

        $this->assertSame(0, Entry::count());
    }

    public function test_task_output_is_escaped(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/entries', $this->valid(['task' => '<script>alert(1)</script>']));

        $this->actingAs($user)->get('/?date=2026-11-27')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_entry_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $entry = Entry::factory()->for($user)->create();

        $this->actingAs($user)->delete("/entries/{$entry->id}")->assertRedirect();
        $this->assertModelMissing($entry);
    }
}
