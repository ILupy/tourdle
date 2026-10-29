<?php

use App\Enums\WordCategory;
use App\Models\Word;

it('schedules a word on the first free day', function () {
    Word::factory()->today()->create();

    $this->artisan('tourdle:add-word', ['word' => 'passport'])
        ->assertSuccessful();

    $word = Word::where('word', 'PASSPORT')->sole();
    expect($word->publish_date->isSameDay(today()->addDay()))->toBeTrue()
        ->and($word->length)->toBe(8);
});

it('schedules a word on a given date', function () {
    $this->artisan('tourdle:add-word', ['word' => 'otel', '--date' => '2030-01-01'])
        ->assertSuccessful();

    expect(Word::sole()->publish_date->toDateString())->toBe('2030-01-01');
});

it('rejects invalid words and taken dates', function () {
    Word::factory()->create(['publish_date' => '2030-01-01']);

    $this->artisan('tourdle:add-word', ['word' => 'ot3l'])->assertFailed();
    $this->artisan('tourdle:add-word', ['word' => 'çorba'])->assertFailed();
    $this->artisan('tourdle:add-word', ['word' => 'otel', '--date' => '2030-01-01'])->assertFailed();

    expect(Word::count())->toBe(1);
});

it('stores the category, hint, translation and example of a word', function () {
    $this->artisan('tourdle:add-word', [
        'word' => 'buffet',
        '--category' => 'Food & Drink',
        '--hint' => 'In many hotels, you take your breakfast food yourself.',
        '--translation' => 'açık büfe',
        '--example' => 'Breakfast is an open buffet.',
    ])->assertSuccessful();

    $word = Word::sole();
    expect($word->category)->toBe(WordCategory::Gastronomy)
        ->and($word->hint)->toBe('In many hotels, you take your breakfast food yourself.')
        ->and($word->translation)->toBe('açık büfe')
        ->and($word->example)->toBe('Breakfast is an open buffet.');
});

it('rejects unknown categories', function () {
    $this->artisan('tourdle:add-word', ['word' => 'otel', '--category' => 'Uzay'])->assertFailed();

    expect(Word::count())->toBe(0);
});
