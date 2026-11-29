<?php

return [
    /*
    | After the first account exists, registration is closed unless this is true.
    */
    'allow_registration' => (bool) env('ALLOW_REGISTRATION', false),

    /*
    | Categories created for every new account.
    */
    'default_categories' => [
        ['name' => 'Sleep', 'color' => '#5b6ee1'],
        ['name' => 'Work/Study', 'color' => '#2fb5a3'],
        ['name' => 'Prayer', 'color' => '#e6b450'],
        ['name' => 'Meals', 'color' => '#e07a3f'],
        ['name' => 'Exercise', 'color' => '#4caf50'],
        ['name' => 'Family & Social', 'color' => '#d95ca8'],
        ['name' => 'Rest/Leisure', 'color' => '#8e6cd8'],
        ['name' => 'Commute/Errands', 'color' => '#8a9199'],
    ],

    /*
    | First day of the week in the calendar: 0 = Sunday, 1 = Monday, 6 = Saturday.
    */
    'week_start' => (int) env('WEEK_START', 1),
];
