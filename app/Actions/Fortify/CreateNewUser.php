<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\ActivityEvent;
use App\Models\ActivityLog;
use App\Models\User;
use Closure;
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
     * ÇOMÜ student numbers have 9 digits and start with the two-digit
     * entry year (251205021 → 2025). Teachers are created with a command.
     */
    public const STUDENT_NO_DIGITS = 9;

    /**
     * How many years after entering a student may still be studying
     * (two-year programmes plus the extra terms the regulations allow).
     */
    public const MAX_YEARS_SINCE_ENTRY = 6;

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

        $rules = $this->profileRules();
        $rules['student_no'] = ['bail', ...$rules['student_no'], $this->comuStudentNumber(...)];

        Validator::make($input, [
            ...$rules,
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'student_no' => $input['student_no'],
            'name_surname' => $input['name_surname'],
            'department' => $input['department'],
            'password' => $input['password'],
        ]);

        RateLimiter::hit($accountKey, self::ACCOUNT_WINDOW_SECONDS);

        ActivityLog::record(
            ActivityEvent::AccountRegistered,
            "{$user->name_surname} ({$user->student_no}) kayıt oldu".($user->department ? " · {$user->department->value}" : '').'.',
            $user,
            actor: $user,
        );

        return $user;
    }

    /**
     * Only accept numbers shaped like a ÇOMÜ student number: 9 digits
     * whose first two are a recent entry year.
     *
     * @param  Closure(string): void  $fail
     */
    protected function comuStudentNumber(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/^\d{'.self::STUDENT_NO_DIGITS.'}$/', (string) $value)) {
            $fail('Öğrenci numarası '.self::STUDENT_NO_DIGITS.' haneli olmalı (ör. 251205001).');

            return;
        }

        $entryYear = 2000 + (int) substr((string) $value, 0, 2);
        $currentYear = now()->year;

        if ($entryYear > $currentYear || $entryYear < $currentYear - self::MAX_YEARS_SINCE_ENTRY) {
            $fail('Bu bir ÇOMÜ öğrenci numarası gibi görünmüyor: ilk iki hane giriş yılın olmalı (2025 girişliysen 25 ile başlar).');
        }
    }
}
