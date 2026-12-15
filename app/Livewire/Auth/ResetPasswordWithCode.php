<?php

namespace App\Livewire\Auth;

use App\Concerns\PasswordValidationRules;
use App\Enums\ActivityEvent;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::auth')]
#[Title('Yeni Şifre')]
class ResetPasswordWithCode extends Component
{
    use PasswordValidationRules;

    public const MAX_ATTEMPTS = 5;

    public string $studentNo = '';

    public string $code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->studentNo = (string) request()->query('student_no', '');
    }

    public function resetPassword(): void
    {
        $this->code = preg_replace('/\D/', '', $this->code);

        $this->validate([
            'studentNo' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
            'password' => $this->passwordRules(),
        ], attributes: ['studentNo' => 'öğrenci numarası', 'code' => 'kod', 'password' => 'şifre']);

        $throttleKey = 'password-code:'.mb_strtolower(trim($this->studentNo)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->addError('code', 'Çok fazla deneme yaptın. Lütfen '.ceil(RateLimiter::availableIn($throttleKey) / 60).' dakika sonra tekrar dene.');

            return;
        }

        $user = User::firstWhere('student_no', trim($this->studentNo));
        $resetCode = $user?->passwordResetCodes()->usable()->latest('id')->first();

        if (! $resetCode?->matches($this->code)) {
            RateLimiter::hit($throttleKey, 600);
            $resetCode?->increment('failed_attempts');
            $this->addError('code', 'Kod hatalı ya da süresi dolmuş. Öğretmeninden yeni bir kod isteyebilirsin.');

            return;
        }

        DB::transaction(function () use ($user, $resetCode): void {
            $user->forceFill(['password' => $this->password])->save();
            $resetCode->update(['used_at' => now()]);
            ActivityLog::record(ActivityEvent::PasswordResetWithCode, "{$user->name_surname} ({$user->student_no}) şifresini kodla yeniledi.", $user, actor: $user);
        });

        RateLimiter::clear($throttleKey);

        session()->flash('status', 'Şifren yenilendi! Yeni şifrenle giriş yapabilirsin.');

        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password-with-code');
    }
}
