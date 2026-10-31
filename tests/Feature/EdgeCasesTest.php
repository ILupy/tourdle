<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\SentenceChallenge;
use App\Livewire\TourdleGame;
use App\Models\GameLog;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Models\Word;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('does not let a page left open over midnight play yesterday\'s word as the daily game', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    Word::factory()->today()->create(['word' => 'HOTEL']);

    $component = Livewire::test(TourdleGame::class);

    $this->travelTo(today()->addDay()->addMinute());

    $component->set('currentGuess', 'HOTEL')
        ->call('submitGuess')
        ->assertHasErrors('currentGuess')
        ->assertDispatched('guess-rejected', message: 'Gün değişti! Yeni kelime için sayfayı yenile.', sticky: true)
        ->call('useTordiHint');

    expect(GameLog::count())->toBe(0)
        ->and($user->fresh()->total_shells)->toBe(0);
});

it('lets a whole class behind one school ip ask for a password reset', function () {
    RateLimiter::clear('password-help-ip:127.0.0.1');

    foreach (range(1, 10) as $index) {
        $student = User::factory()->create(['student_no' => '20240'.str_pad((string) $index, 4, '0', STR_PAD_LEFT)]);
        RateLimiter::clear('password-help:'.$student->student_no);

        Livewire::test(ForgotPassword::class)
            ->set('studentNo', $student->student_no)
            ->set('nameSurname', $student->name_surname)
            ->call('submit')
            ->assertHasNoErrors();
    }

    expect(PasswordResetCode::pending()->count())->toBe(10);
});

it('still limits repeated requests for the same student number', function () {
    $student = User::factory()->create(['student_no' => '202409999']);
    RateLimiter::clear('password-help:202409999');
    RateLimiter::clear('password-help-ip:127.0.0.1');

    foreach (range(1, ForgotPassword::MAX_REQUESTS) as $attempt) {
        Livewire::test(ForgotPassword::class)->set('studentNo', '202409999')->set('nameSurname', $student->name_surname)->call('submit');
    }

    Livewire::test(ForgotPassword::class)
        ->set('studentNo', '202409999')
        ->set('nameSurname', $student->name_surname)
        ->call('submit')
        ->assertHasErrors('studentNo');
});

it('does not crash when the asked review word was deleted', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    Word::factory()->today()->create(['word' => 'HOTEL']);
    $review = Word::factory()->create(['word' => 'TOWEL', 'example' => 'A clean towel.', 'publish_date' => today()->subDays(2)]);

    Livewire::test(TourdleGame::class)->set('currentGuess', 'HOTEL')->call('submitGuess');
    $challenge = Livewire::test(SentenceChallenge::class);
    expect($challenge->get('options'))->toContain('TOWEL');

    $review->delete();

    $challenge->call('answer', 'TOWEL')->assertSet('sentence', null);
    expect($user->fresh()->total_shells)->toBe(100);
});

it('highlights the word without breaking html entities', function () {
    $word = new Word(['word' => 'AMP']);

    expect($word->highlightIn('Tom & Amps <b>', 'mark', 'x'))
        ->toBe('Tom &amp; <mark class="x">Amps</mark> &lt;b&gt;');
});
