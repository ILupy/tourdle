<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Livewire\Settings\Security;
use App\Livewire\Settings\TwoFactor\RecoveryCodes;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Features;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function useTwoFactor(bool $confirm): void
{
    config(['fortify.features' => [Features::twoFactorAuthentication(['confirm' => $confirm, 'confirmPassword' => true])]]);
}

function currentCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('enables two factor and waits for the code when confirmation is required', function () {
    useTwoFactor(confirm: true);

    $component = Livewire::test(Security::class)
        ->assertSet('requiresConfirmation', true)
        ->call('enable')
        ->assertSet('showModal', true)
        ->assertSet('twoFactorEnabled', false)
        ->assertSet('manualSetupKey', decrypt($this->user->fresh()->two_factor_secret));

    expect($component->get('qrCodeSvg'))->toContain('<svg')
        ->and($component->instance()->modalConfig['buttonText'])->toBe(__('Continue'))
        ->and($component->instance()->modalConfig['title'])->toBe(__('Enable two-factor authentication'));

    $component->call('showVerificationIfNecessary')
        ->assertSet('showVerificationStep', true)
        ->assertSet('showModal', true);

    expect($component->instance()->modalConfig['title'])->toBe(__('Verify authentication code'));
});

it('turns two factor on right away when no confirmation is required', function () {
    useTwoFactor(confirm: false);

    $component = Livewire::test(Security::class)
        ->assertSet('requiresConfirmation', false)
        ->call('enable')
        ->assertSet('twoFactorEnabled', true);

    expect($component->instance()->modalConfig['title'])->toBe(__('Two-factor authentication enabled'));

    // Without a confirmation step "continue" simply closes the window.
    $component->call('showVerificationIfNecessary')
        ->assertSet('showModal', false)
        ->assertSet('showVerificationStep', false)
        ->assertSet('qrCodeSvg', '')
        ->assertSet('twoFactorEnabled', true);
});

it('confirms two factor with the code from the authenticator app', function () {
    useTwoFactor(confirm: true);

    $component = Livewire::test(Security::class)->call('enable')->call('showVerificationIfNecessary');

    $component->set('code', '12345')->call('confirmTwoFactor')->assertHasErrors(['code' => 'size']);
    $component->set('code', '000000')->call('confirmTwoFactor')->assertHasErrors('code');
    expect($this->user->fresh()->two_factor_confirmed_at)->toBeNull();

    $component->set('code', currentCode($this->user))->call('confirmTwoFactor')
        ->assertHasNoErrors()
        ->assertSet('twoFactorEnabled', true)
        ->assertSet('showModal', false)
        ->assertSet('code', '');

    expect($this->user->fresh()->two_factor_confirmed_at)->not->toBeNull();
});

it('goes back from the code step and can turn two factor off again', function () {
    useTwoFactor(confirm: true);

    $component = Livewire::test(Security::class)->call('enable')->call('showVerificationIfNecessary')
        ->set('code', '123')
        ->call('resetVerification')
        ->assertSet('code', '')
        ->assertSet('showVerificationStep', false);

    $component->set('code', currentCode($this->user))->call('confirmTwoFactor')->assertSet('twoFactorEnabled', true);

    $component->call('disable')->assertSet('twoFactorEnabled', false);
    expect($this->user->fresh())->two_factor_secret->toBeNull()->two_factor_confirmed_at->toBeNull();
});

it('reports broken setup data instead of crashing', function () {
    useTwoFactor(confirm: true);

    // A secret that can not be decrypted (for example after an APP_KEY change).
    app()->instance(EnableTwoFactorAuthentication::class, new class(app(TwoFactorAuthenticationProvider::class)) extends EnableTwoFactorAuthentication
    {
        public function __invoke($user, $force = false)
        {
            $user->forceFill(['two_factor_secret' => 'not-encrypted', 'two_factor_recovery_codes' => encrypt('[]')])->save();
        }
    });

    Livewire::test(Security::class)->call('enable')
        ->assertHasErrors('setupData')
        ->assertSet('qrCodeSvg', '')
        ->assertSet('manualSetupKey', '');
});

it('shows and renews the recovery codes', function () {
    useTwoFactor(confirm: true);
    Livewire::test(Security::class)->call('enable');
    $this->user->forceFill(['two_factor_confirmed_at' => now()])->save();

    $component = Livewire::test(RecoveryCodes::class);
    $codes = $component->get('recoveryCodes');

    expect($codes)->toHaveCount(8)->each->toBeString();

    $component->call('regenerateRecoveryCodes');
    expect($component->get('recoveryCodes'))->toHaveCount(8)->not->toBe($codes);
});

it('shows no recovery codes without two factor and reports broken ones', function () {
    expect(Livewire::test(RecoveryCodes::class)->get('recoveryCodes'))->toBe([]);

    $this->user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => 'not-encrypted',
        'two_factor_confirmed_at' => now(),
    ])->save();

    Livewire::test(RecoveryCodes::class)
        ->assertHasErrors('recoveryCodes')
        ->assertSet('recoveryCodes', []);
});

it('resets a forgotten password through the fortify action (e-mail resets are switched off)', function () {
    app(ResetUserPassword::class)->reset($this->user, ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1']);

    expect(Hash::check('new-password-1', $this->user->fresh()->password))->toBeTrue();

    expect(fn () => app(ResetUserPassword::class)->reset($this->user, ['password' => 'short', 'password_confirmation' => 'other']))
        ->toThrow(ValidationException::class);
    expect(Hash::check('new-password-1', $this->user->fresh()->password))->toBeTrue();
});
