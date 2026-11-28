<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait ValidatesEntries
{
    /** Rules shared by the timer and manual entry forms. Categories must belong to the user. */
    protected function entryRules(Request $request): array
    {
        return [
            'task' => ['required', 'string', 'max:120'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
        ];
    }
}
