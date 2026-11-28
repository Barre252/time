<?php

namespace App\Support;

use App\Models\User;

class Registration
{
    /**
     * The first account can always register. After that, registration is
     * closed unless ALLOW_REGISTRATION=true.
     */
    public static function isOpen(): bool
    {
        return config('hourtrack.allow_registration') || ! User::query()->exists();
    }
}
