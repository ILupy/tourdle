<?php

return [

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

];
