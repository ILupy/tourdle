<?php

use App\Actions\CreateDemoPlayers;
use App\Actions\SimulateDemoPlayer;
use App\Actions\SwapTodayWord;
use App\Enums\WordCategory;
use App\Livewire\AdminPanel;
use App\Livewire\Auth\ResetPasswordWithCode;
use App\Livewire\SentenceManager;
use App\Livewire\TeacherPanel;
use App\Livewire\TeacherStudents;
use App\Livewire\TestTools;
use App\Models\CharacterPurchase;
use App\Models\GameLog;
use App\Models\GiftBox;
use App\Models\LoginActivity;
use App\Models\PasswordResetCode;
use App\Models\Sentence;
use App\Models\User;
use App\Models\Word;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function admin(): User
{
    $admin = User::factory()->create(['student_no' => '251205021']);
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

it('shows no played demo players on a day without a word, and lets them play now', function () {
    $this->actingAs(admin());
    app(CreateDemoPlayers::class)->handle();

    expect(Livewire::test(AdminPanel::class)->instance()->playedToday)->toBe([]);

    Word::factory()->today()->create(['word' => 'HOTEL']);

    $component = Livewire::test(AdminPanel::class)->call('playNow');

    $active = User::demo()->whereNull('disabled_at')->count();
    expect(GameLog::count())->toBe($active)
        ->and($component->instance()->playedToday)->toHaveCount($active);
});

it('lets a demo player answer the sentence review and earn the bonus', function () {
    $player = app(CreateDemoPlayers::class)->handle() ? User::demo()->orderBy('id')->first() : null;
    Word::factory()->today()->create(['word' => 'HOTEL']);
    Word::factory()->create(['word' => 'TOWEL', 'example' => 'Here is a clean towel.', 'publish_date' => today()->subDays(2)]);

    $simulator = app(SimulateDemoPlayer::class);
    $before = $player->total_shells;
    $gameLog = $simulator->handle($player, force: true);

    // The review word is the past word; whether the answer is right depends on the player's seeded luck.
    expect($gameLog->sentence_word_id)->not->toBeNull()
        ->and($gameLog->sentence_correct)->toBeBool();

    $bonus = $gameLog->sentence_correct ? GameLog::SENTENCE_BONUS_SHELLS : 0;
    expect($player->fresh()->total_shells)->toBeGreaterThanOrEqual($before + $gameLog->shells_earned + $bonus);
});

it('leaves a demo player alone when the real game finished in the meantime', function () {
    app(CreateDemoPlayers::class)->handle();
    $player = User::demo()->orderBy('id')->first();
    $word = Word::factory()->today()->create(['word' => 'HOTEL']);

    // Right after the "already played?" check another request finishes the game.
    $inserted = false;
    DB::listen(function ($query) use (&$inserted, $player, $word) {
        if (! $inserted && str_contains($query->sql, 'exists') && str_contains($query->sql, 'game_logs')) {
            $inserted = true;
            GameLog::factory()->for($player)->for($word)->won(today())->create(['guesses' => ['HOTEL'], 'attempts' => 1]);
        }
    });

    expect(app(SimulateDemoPlayer::class)->handle($player, force: true))->toBeNull()
        ->and(GameLog::count())->toBe(1)
        ->and(GameLog::sole()->attempts)->toBe(1);
});

it('selects a word, refuses a sentence without it and cancels editing', function () {
    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher);
    $towel = Word::factory()->create(['word' => 'TOWEL', 'example' => 'Here is a clean towel.']);
    $pillow = Word::factory()->create(['word' => 'PILLOW', 'example' => 'A soft pillow.']);
    $sentence = Sentence::factory()->for($towel)->create(['text' => 'The towel is wet.']);

    $component = Livewire::test(SentenceManager::class)
        ->call('selectWord', $pillow->id)->assertSet('selectedWordId', $pillow->id)
        ->call('selectWord', $towel->id)
        ->call('editSentence', $sentence->id)
        ->set('editingText', 'This sentence has no blank word.')
        ->call('updateSentence')
        ->assertHasErrors('editingText');

    expect($sentence->fresh()->text)->toBe('The towel is wet.');

    $component->call('cancelEditing')
        ->assertSet('editingSentenceId', null)
        ->assertSet('editingText', '')
        ->assertHasNoErrors();
});

it('sorts the students in every way and clears the filters', function (string $sort, string $first) {
    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher);
    User::factory()->create(['name_surname' => 'Zeynep', 'total_points' => 10, 'total_shells' => 900, 'created_at' => now()->subDays(5)]);
    User::factory()->create(['name_surname' => 'Ali', 'total_points' => 500, 'total_shells' => 5, 'created_at' => now()->subDays(1)]);

    $component = Livewire::test(TeacherStudents::class)->set('sort', $sort);
    $names = collect($component->instance()->students->items())->reject(fn (User $user): bool => $user->is($teacher))->pluck('name_surname');

    expect($names->first())->toBe($first);

    $component->set('search', 'Ali')->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('department', '')
        ->assertSet('sort', 'last_login');
})->with([
    ['points', 'Ali'],
    ['shells', 'Zeynep'],
    ['name', 'Ali'],
    ['newest', 'Ali'],
]);

it('gives every word category its own accent colour', function () {
    $classes = collect(WordCategory::cases())->map(fn (WordCategory $category): string => $category->accentClass());

    expect($classes->unique())->toHaveCount(count(WordCategory::cases()))
        ->each->toStartWith('bg-');
});

it('names the device and browser of a login', function (?string $agent, string $device) {
    expect(new LoginActivity(['user_agent' => $agent])->device())->toBe($device);
})->with([
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) AppleWebKit/605.1 Version/17.0 Mobile/15E148 Safari/604.1', 'iPhone · Safari'],
    ['Mozilla/5.0 (iPad; CPU OS 17_0) AppleWebKit/605.1 CriOS/120 Mobile Safari/604.1', 'iPad · Chrome'],
    ['Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/120 Safari/537.36 Edg/120', 'Windows · Edge'],
    ['Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/120 Safari/537.36 OPR/105', 'Windows · Opera'],
    ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0; rv:120.0) Gecko/20100101 Firefox/120.0', 'Mac · Firefox'],
    ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120 Safari/537.36', 'Linux · Chrome'],
    ['curl/8.0', 'Bilinmeyen cihaz'],
    [null, 'Bilinmeyen cihaz'],
]);

it('builds a pending reset request with the factory and links purchases to their buyer', function () {
    $code = PasswordResetCode::factory()->create();
    expect($code->user)->toBeInstanceOf(User::class)->and($code->issued_at)->toBeNull();

    $purchase = CharacterPurchase::create(['user_id' => $code->user_id, 'character' => 'penguin', 'price' => 90]);
    expect($purchase->user->is($code->user))->toBeTrue();
});

it('refuses to make an unknown student admin', function () {
    $this->artisan('tourdle:admin', ['student_no' => '999999999'])
        ->expectsOutputToContain('999999999 numaralı kullanıcı bulunamadı.')
        ->assertFailed();
});

it('says so when there is no other word to swap in', function () {
    $tester = admin();
    $this->actingAs($tester);
    Word::factory()->today()->create(['word' => 'HOTEL']);

    expect(app(SwapTodayWord::class)->handle())->toBeNull();

    Livewire::test(TestTools::class)->call('changeWord');
    expect(Word::sole()->word)->toBe('HOTEL');
});

it('stops guessing reset codes after too many tries', function () {
    RateLimiter::clear('password-code:202401001|127.0.0.1');
    User::factory()->create(['student_no' => '202401001']);

    $component = Livewire::test(ResetPasswordWithCode::class)
        ->set('studentNo', '202401001')
        ->set('password', 'new-password-1')
        ->set('password_confirmation', 'new-password-1');

    foreach (range(1, ResetPasswordWithCode::MAX_ATTEMPTS) as $attempt) {
        $component->set('code', '000000')->call('resetPassword');
    }

    $component->set('code', '000000')->call('resetPassword')->assertHasErrors('code');
    expect($component->errors()->first('code'))->toContain('Çok fazla deneme yaptın');
});

it('marks only every seventh day of a streak as golden', function () {
    expect(collect(range(1, 15))->filter(fn (int $day): bool => GiftBox::isGoldenStreak($day))->values()->all())->toBe([7, 14]);
});

it('keeps no login history for something that is not a student account', function () {
    Event::dispatch(new Login('web', new GenericUser(['id' => 1]), false));

    expect(LoginActivity::count())->toBe(0);
});

it('shows how many sentence reviews were answered correctly', function () {
    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher);
    $word = Word::factory()->today()->create(['word' => 'HOTEL']);
    GameLog::factory()->for(User::factory())->for($word)->won(today())->create(['sentence_correct' => true]);
    GameLog::factory()->for(User::factory())->for($word)->won(today())->create(['sentence_correct' => false]);
    GameLog::factory()->for(User::factory())->for($word)->won(today())->create(['sentence_correct' => true]);

    expect(Livewire::test(TeacherPanel::class)->instance()->overview['sentenceRate'])->toBe(67);
});

it('still has the inspire command of the starter kit', function () {
    $this->artisan('inspire')->assertSuccessful();
});

it('has chance tables that add up to 100, so a roll always picks something', function () {
    foreach (SimulateDemoPlayer::ATTEMPT_CHANCES as $chances) {
        expect(array_sum($chances))->toBe(100);
    }

    foreach ([GiftBox::REWARDS, GiftBox::SILVER_REWARDS, GiftBox::GOLDEN_REWARDS] as $rewards) {
        expect(array_sum($rewards))->toBe(100);
    }

    foreach (['normal', 'silver', 'gold'] as $tier) {
        expect(GiftBox::rewardFor(100, $tier))->toBe(array_key_last(match ($tier) {
            'gold' => GiftBox::GOLDEN_REWARDS,
            'silver' => GiftBox::SILVER_REWARDS,
            default => GiftBox::REWARDS,
        }))->and(GiftBox::rewardFor(1, $tier))->toBeGreaterThan(0);
    }
});

it('sorts the students by the number of games', function () {
    $this->actingAs(User::factory()->teacher()->create());
    $busy = User::factory()->create(['name_surname' => 'Çalışkan']);
    User::factory()->create(['name_surname' => 'Ara sıra']);
    foreach (range(1, 3) as $day) {
        GameLog::factory()->for($busy)->for(Word::factory()->create(['publish_date' => today()->subDays($day)]))->won(today()->subDays($day))->create();
    }

    $first = collect(Livewire::test(TeacherStudents::class)->set('sort', 'games')->instance()->students->items())->first();

    expect($first->is($busy))->toBeTrue();
});
