<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DefaultCategories;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Optional local demo account (test@example.com / password).
     * Not needed in production: the first person to register becomes the owner.
     */
    public function run(DefaultCategories $defaults): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $defaults->seedFor($user);
    }
}
