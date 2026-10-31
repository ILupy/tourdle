<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * A whole class registers from the school's single IP address, so the
     * limits are generous for people but stop scripted account floods.
     */
    public const MAX_ATTEMPTS_PER_IP = 60;

    public const ATTEMPT_WINDOW_SECONDS = 600;

    public const MAX_ACCOUNTS_PER_IP = 40;

    public const ACCOUNT_WINDOW_SECONDS = 3600;

    /**
     * Hidden form field people never see; bots that fill every input do.
     */
    public const HONEYPOT_FIELD = 'website';

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $ip = (string) request()->ip();
        $attemptKey = 'register-attempt:'.$ip;
        $accountKey = 'register-account:'.$ip;

        foreach ([$attemptKey => self::MAX_ATTEMPTS_PER_IP, $accountKey => self::MAX_ACCOUNTS_PER_IP] as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'student_no' => 'Bu ağdan çok fazla kayıt yapıldı. Lütfen '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' dakika sonra tekrar dene.',
                ]);
            }
        }

        RateLimiter::hit($attemptKey, self::ATTEMPT_WINDOW_SECONDS);

        if (filled($input[self::HONEYPOT_FIELD] ?? null)) {
            throw ValidationException::withMessages(['student_no' => 'Kayıt tamamlanamadı, lütfen sayfayı yenileyip tekrar dene.']);
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'student_no' => $input['student_no'],
            'name_surname' => $input['name_surname'],
            'department' => $input['department'],
            'password' => $input['password'],
        ]);

        RateLimiter::hit($accountKey, self::ACCOUNT_WINDOW_SECONDS);

        return $user;
    }
}
