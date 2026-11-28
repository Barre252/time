<?php

namespace App\Services;

use App\Models\User;

class DefaultCategories
{
    public function seedFor(User $user): void
    {
        foreach (config('hourtrack.default_categories') as $category) {
            $user->categories()->firstOrCreate(
                ['name' => $category['name']],
                ['color' => $category['color']],
            );
        }
    }
}
