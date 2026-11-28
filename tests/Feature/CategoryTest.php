<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_and_update_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/categories', ['name' => 'Reading', 'color' => '#AABBCC'])->assertRedirect();
        $category = $user->categories()->sole();

        $this->actingAs($user)->put("/categories/{$category->id}", ['name' => 'Books', 'color' => '#112233'])->assertRedirect();
        $this->assertSame(['Books', '#112233'], [$category->fresh()->name, $category->fresh()->color]);
    }

    public function test_category_input_is_validated(): void
    {
        $user = User::factory()->create();
        Category::factory()->for($user)->create(['name' => 'Sleep']);

        $this->actingAs($user)->post('/categories', ['name' => 'Sleep', 'color' => '#000000'])->assertSessionHasErrors('name');
        $this->actingAs($user)->post('/categories', ['name' => 'Ok', 'color' => 'red'])->assertSessionHasErrors('color');
        $this->actingAs($user)->post('/categories', ['name' => 'Ok', 'color' => '#12345'])->assertSessionHasErrors('color');
        $this->actingAs($user)->post('/categories', ['name' => str_repeat('a', 51), 'color' => '#123456'])->assertSessionHasErrors('name');
    }

    public function test_same_name_is_allowed_for_different_users(): void
    {
        Category::factory()->for(User::factory()->create())->create(['name' => 'Sleep']);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/categories', ['name' => 'Sleep', 'color' => '#000000'])->assertSessionHasNoErrors();
    }

    public function test_deleting_a_category_keeps_entries_uncategorized(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        $entry = Entry::factory()->for($user)->for($category)->create();

        $this->actingAs($user)->delete("/categories/{$category->id}")->assertRedirect();

        $this->assertModelMissing($category);
        $this->assertModelExists($entry);
        $this->assertNull($entry->fresh()->category_id);
    }
}
