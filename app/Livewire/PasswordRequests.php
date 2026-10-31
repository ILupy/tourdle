<?php

namespace App\Livewire;

use App\Models\PasswordResetCode;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Teacher tool to answer forgotten password requests with a one-time code.
 */
class PasswordRequests extends Component
{
    public string $studentNo = '';

    /** @var array{code: string, name: string, studentNo: string, expiresAt: string}|null */
    #[Locked]
    public ?array $issuedCode = null;

    /** @var array<int, string> Codes the teacher chose to show, keyed by id. */
    #[Locked]
    public array $revealedCodes = [];

    public function mount(): void
    {
        Gate::authorize('manage-words');
    }

    /**
     * @return Collection<int, PasswordResetCode>
     */
    #[Computed]
    public function pendingRequests(): Collection
    {
        return PasswordResetCode::pending()->with('user')->oldest()->get();
    }

    /**
     * @return Collection<int, PasswordResetCode>
     */
    #[Computed]
    public function recentCodes(): Collection
    {
        return PasswordResetCode::recent()->with(['user', 'issuer'])->latest('issued_at')->latest('id')->get();
    }

    public function issueForRequest(int $requestId): void
    {
        Gate::authorize('manage-words');

        $this->issue(PasswordResetCode::pending()->findOrFail($requestId)->user);
    }

    public function issueForStudentNo(): void
    {
        Gate::authorize('manage-words');

        $this->validate(['studentNo' => ['required', 'string']], attributes: ['studentNo' => 'öğrenci numarası']);

        $user = User::firstWhere('student_no', trim($this->studentNo));

        if (! $user) {
            $this->addError('studentNo', 'Bu numarayla kayıtlı öğrenci yok.');

            return;
        }

        $this->issue($user);
        $this->reset('studentNo');
    }

    public function dismiss(int $requestId): void
    {
        Gate::authorize('manage-words');

        PasswordResetCode::pending()->findOrFail($requestId)->update(['used_at' => now()]);

        unset($this->pendingRequests);
    }

    /**
     * Show (or hide again) the code of a recently issued code.
     */
    public function toggleCode(int $codeId): void
    {
        Gate::authorize('manage-words');

        if (isset($this->revealedCodes[$codeId])) {
            unset($this->revealedCodes[$codeId]);

            return;
        }

        $this->revealedCodes[$codeId] = PasswordResetCode::recent()->findOrFail($codeId)->code ?? '';
    }

    /**
     * Issue a fresh code for the student of an older code.
     */
    public function reissue(int $codeId): void
    {
        Gate::authorize('manage-words');

        $this->issue(PasswordResetCode::recent()->findOrFail($codeId)->user);
    }

    public function closeIssuedCode(): void
    {
        $this->issuedCode = null;
    }

    protected function issue(User $user): void
    {
        $code = PasswordResetCode::issueFor($user, Auth::user());

        $this->issuedCode = [
            'code' => $code,
            'name' => $user->name_surname,
            'studentNo' => $user->student_no,
            'expiresAt' => now()->addHours(PasswordResetCode::VALID_FOR_HOURS)->translatedFormat('j F, H:i'),
        ];

        unset($this->pendingRequests, $this->recentCodes);

        Flux::toast(variant: 'success', text: "{$user->name_surname} için kod oluşturuldu.");
    }

    public function render(): View
    {
        return view('livewire.password-requests');
    }
}
