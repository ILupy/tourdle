<?php

use App\Actions\CloseScheduleGap;
use App\Livewire\TeacherPanel;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Livewire\Livewire;

/**
 * @param  array<int, string>  $wordsByDay  Words keyed by the number of days from today.
 */
function scheduleWords(array $wordsByDay): void
{
    foreach ($wordsByDay as $day => $word) {
        Word::factory()->create([
            'word' => $word,
            'publish_date' => today()->addDays($day),
            'hint' => 'A simple hint.',
            'example' => "The {$word} is nice.",
        ]);
    }
}

/**
 * @return array<int, string> Words keyed by the number of days from today.
 */
function schedule(): array
{
    return Word::orderBy('publish_date')->get()
        ->mapWithKeys(fn (Word $word) => [(int) today()->diffInDays($word->publish_date) => $word->word])
        ->all();
}

beforeEach(function () {
    $this->actingAs(User::factory()->teacher()->create());
});

it('moves the following words one day back when a word is deleted', function () {
    scheduleWords([0 => 'HOTEL', 1 => 'TOWEL', 2 => 'SPOON', 3 => 'BEACH', 4 => 'TAXI']);

    Livewire::test(TeacherPanel::class)->call('delete', Word::firstWhere('word', 'TOWEL')->id);

    expect(schedule())->toBe([0 => 'HOTEL', 1 => 'SPOON', 2 => 'BEACH', 3 => 'TAXI']);
});

it('fills today when today\'s unplayed word is deleted', function () {
    scheduleWords([0 => 'HOTEL', 1 => 'TOWEL', 2 => 'SPOON']);

    Livewire::test(TeacherPanel::class)->call('delete', Word::firstWhere('word', 'HOTEL')->id);

    expect(schedule())->toBe([0 => 'TOWEL', 1 => 'SPOON']);
});

it('only shifts the uninterrupted run of days after the gap', function () {
    scheduleWords([1 => 'TOWEL', 2 => 'SPOON', 3 => 'BEACH', 10 => 'TAXI']);

    Livewire::test(TeacherPanel::class)->call('delete', Word::firstWhere('word', 'TOWEL')->id);

    expect(schedule())->toBe([1 => 'SPOON', 2 => 'BEACH', 10 => 'TAXI']);
});

it('keeps played words on their day and moves the others around them', function () {
    scheduleWords([1 => 'TOWEL', 2 => 'SPOON', 3 => 'BEACH', 4 => 'TAXI']);
    GameLog::factory()->for(Word::firstWhere('word', 'SPOON'))->create();

    Livewire::test(TeacherPanel::class)->call('delete', Word::firstWhere('word', 'TOWEL')->id);

    expect(schedule())->toBe([1 => 'BEACH', 2 => 'SPOON', 3 => 'TAXI']);
});

it('closes the old gap when a word is moved to another day', function () {
    scheduleWords([1 => 'TOWEL', 2 => 'SPOON', 3 => 'BEACH']);
    $towel = Word::firstWhere('word', 'TOWEL');

    Livewire::test(TeacherPanel::class)
        ->call('edit', $towel->id)
        ->set('publishDate', today()->addDays(20)->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    expect(schedule())->toBe([1 => 'SPOON', 2 => 'BEACH', 20 => 'TOWEL']);
});

it('keeps a moved word on the day the teacher picked even inside the shifted run', function () {
    scheduleWords([1 => 'TOWEL', 2 => 'SPOON', 3 => 'BEACH']);
    $towel = Word::firstWhere('word', 'TOWEL');

    Livewire::test(TeacherPanel::class)
        ->call('edit', $towel->id)
        ->set('publishDate', today()->addDays(4)->toDateString())
        ->call('save');

    expect(schedule())->toBe([1 => 'SPOON', 2 => 'BEACH', 4 => 'TOWEL']);
});

it('does not touch the schedule for past gaps', function () {
    scheduleWords([-2 => 'TOWEL', -1 => 'SPOON', 0 => 'BEACH']);

    expect(app(CloseScheduleGap::class)->handle(today()->subDays(3)))->toBe(0)
        ->and(schedule())->toBe([-2 => 'TOWEL', -1 => 'SPOON', 0 => 'BEACH']);
});
