<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Students have no email address: a forgotten password is reported to the
 * teachers, who hand out a one-time code.
 */
#[Layout('layouts::auth')]
#[Title('Şifremi Unuttum')]
class ForgotPassword extends Component
{
    public const MAX_REQUESTS = 3;

    public const MAX_REQUESTS_PER_IP = 60;

    public string $studentNo = '';

    public string $nameSurname = '';

    public bool $submitted = false;

    public function submit(): void
    {
        $this->validate([
            'studentNo' => ['required', 'string', 'max:20'],
            'nameSurname' => ['required', 'string', 'max:255'],
        ], attributes: ['studentNo' => 'öğrenci numarası', 'nameSurname' => 'ad soyad']);

        // A whole class shares one school IP, so the limit is per student
        // number, with a much higher safety net for the IP address.
        $throttleKeys = [
            'password-help:'.trim($this->studentNo) => self::MAX_REQUESTS,
            'password-help-ip:'.request()->ip() => self::MAX_REQUESTS_PER_IP,
        ];

        foreach ($throttleKeys as $throttleKey => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
                $this->addError('studentNo', 'Çok fazla talep gönderildi. Lütfen '.ceil(RateLimiter::availableIn($throttleKey) / 60).' dakika sonra tekrar dene.');

                return;
            }
        }

        foreach (array_keys($throttleKeys) as $throttleKey) {
            RateLimiter::hit($throttleKey, 600);
        }

        $user = User::firstWhere('student_no', trim($this->studentNo));

        // The same message is shown either way, so nobody can find out which numbers exist.
        if ($user && $this->sameName($user->name_surname, $this->nameSurname) && ! $user->passwordResetCodes()->pending()->exists()) {
            $user->passwordResetCodes()->create();
        }

        $this->submitted = true;
    }

    /**
     * Compare names ignoring case, extra spaces and the Turkish dotted /
     * dotless i, so "YILMAZ", "yılmaz" and "yilmaz" all match "Yılmaz".
     */
    protected function sameName(string $expected, string $given): bool
    {
        $normalize = fn (string $name): string => str_replace(
            'ı',
            'i',
            mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], preg_replace('/\s+/u', ' ', trim($name))), 'UTF-8'),
        );

        return $normalize($expected) === $normalize($given);
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
