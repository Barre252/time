<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mohamed',
            'email' => 'owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_first_account_can_always_register(): void
    {
        config(['hourtrack.allow_registration' => false]);

        $this->get('/register')->assertOk();
        $this->post('/register', $this->payload())->assertRedirect(route('day'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'owner@example.com']);
    }

    public function test_registration_seeds_default_categories(): void
    {
        $this->post('/register', $this->payload());

        $names = User::first()->categories()->pluck('name')->sort()->values()->all();

        $this->assertSame([
            'Commute/Errands', 'Exercise', 'Family & Social', 'Meals',
            'Prayer', 'Rest/Leisure', 'Sleep', 'Work/Study',
        ], $names);
    }

    public function test_registration_is_closed_after_first_account(): void
    {
        config(['hourtrack.allow_registration' => false]);
        User::factory()->create();

        $this->get('/register')->assertForbidden();
        $this->post('/register', $this->payload(['email' => 'second@example.com']))->assertForbidden();
        $this->get('/login')->assertDontSee('Register');

        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
        $this->assertGuest();
    }

    public function test_registration_can_be_reopened_with_allow_registration(): void
    {
        config(['hourtrack.allow_registration' => true]);
        User::factory()->create();

        $this->post('/register', $this->payload(['email' => 'second@example.com']))->assertRedirect(route('day'));
        $this->assertDatabaseHas('users', ['email' => 'second@example.com']);
    }

    public function test_registration_validates_input(): void
    {
        $this->post('/register', $this->payload(['email' => 'not-an-email', 'password_confirmation' => 'nope']))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }
}
