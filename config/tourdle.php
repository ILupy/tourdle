<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Test Tools
    |--------------------------------------------------------------------------
    |
    | During the test phase, the listed student numbers see a small panel on
    | the game screen to reset their game or switch today's word. Set
    | TOURDLE_TEST_TOOLS=false (or remove the testers) to hide it.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    |
    | Students write to this address for password resets and questions.
    |
    */

    'contact_email' => env('TOURDLE_CONTACT_EMAIL', 'sametkahramanbusiness@gmail.com'),

    /*
    |--------------------------------------------------------------------------
    | Guess Cooldown
    |--------------------------------------------------------------------------
    |
    | Seconds a player waits between two guesses of the same word. Keeps
    | scripts from hammering the server; people never notice it. 0 = off.
    |
    */

    'guess_cooldown_seconds' => (int) env('TOURDLE_GUESS_COOLDOWN', 3),

    'test_tools' => [
        'enabled' => (bool) env('TOURDLE_TEST_TOOLS', false),
        'testers' => array_values(array_filter(array_map('trim', explode(',', (string) env('TOURDLE_TESTERS', ''))))),
    ],

];
