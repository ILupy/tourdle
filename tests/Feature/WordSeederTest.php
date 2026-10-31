<?php

use App\Models\GameLog;
use App\Models\Sentence;
use App\Models\Word;
use Database\Seeders\SentenceSeeder;
use Database\Seeders\WordSeeder;

it('has valid words with a simple hint that never gives the answer away', function (string $word, array $details) {
    expect(Word::isAlphabetic($word))->toBeTrue()
        ->and(Word::normalize($word))->toBe($word)
        ->and(mb_strlen($word))->toBeBetween(3, 9)
        ->and($details['hint'])->not->toBeEmpty()
        ->and(str_word_count($details['hint']))->toBeLessThanOrEqual(12)
        ->and($details['translation'])->not->toBeEmpty()
        ->and($details['example'])->not->toBeEmpty()
        ->and(new Word(['word' => $word, 'example' => $details['example']])->exampleContainsWord())
        ->toBeTrue("{$word} örnek cümlede geçmiyor.");

    expect(str_contains(Word::normalize($details['hint']), $word))
        ->toBeFalse("\"{$details['hint']}\" ipucu {$word} cevabını içeriyor.");
})->with(fn () => collect(WordSeeder::WORDS)->map(fn (array $details, string $word) => [$word, $details])->all());

it('schedules every word on its own day starting today', function () {
    $this->seed(WordSeeder::class);

    expect(Word::count())->toBe(count(WordSeeder::WORDS))
        ->and(Word::whereDate('publish_date', today())->exists())->toBeTrue()
        ->and(Word::distinct()->count('publish_date'))->toBe(count(WordSeeder::WORDS))
        ->and(Word::whereNull('hint')->count())->toBe(0);
});

it('fills the details of already scheduled words without rescheduling them', function () {
    $scheduled = Word::create(['word' => 'HOTEL', 'publish_date' => today()]);

    $this->seed(WordSeeder::class);

    $scheduled->refresh();
    expect($scheduled->hint)->toBe(WordSeeder::WORDS['HOTEL']['hint'])
        ->and($scheduled->category)->toBe(WordSeeder::WORDS['HOTEL']['category'])
        ->and($scheduled->translation)->toBe('otel')
        ->and($scheduled->publish_date->isToday())->toBeTrue()
        ->and(Word::where('word', 'HOTEL')->count())->toBe(1);
});

it('replaces upcoming words that are not in the word bank but keeps played ones', function () {
    $upcoming = Word::create(['word' => 'OTEL', 'publish_date' => today()->addDay()]);
    $played = Word::create(['word' => 'KAMP', 'publish_date' => today()]);
    $past = Word::create(['word' => 'MÜZE', 'publish_date' => today()->subDay()]);
    GameLog::factory()->for($played)->create();

    $this->seed(WordSeeder::class);

    expect(Word::find($upcoming->id))->toBeNull()
        ->and(Word::find($played->id))->not->toBeNull()
        ->and(Word::find($past->id))->not->toBeNull();
});

it('fills an empty today with a word scheduled for later', function () {
    $this->seed(WordSeeder::class);
    Word::whereDate('publish_date', today())->delete();

    $this->seed(WordSeeder::class);

    expect(Word::whereDate('publish_date', today())->exists())->toBeTrue()
        ->and(Word::count())->toBe(count(WordSeeder::WORDS))
        ->and(Word::distinct()->count('publish_date'))->toBe(count(WordSeeder::WORDS));
});

it('removes upcoming duplicates of the same word', function () {
    Word::create(['word' => 'ASSOS', 'publish_date' => today()->addDays(3)]);
    Word::create(['word' => 'ASSOS', 'publish_date' => today()->addDays(9)]);

    $this->seed(WordSeeder::class);

    expect(Word::where('word', 'ASSOS')->count())->toBe(1)
        ->and(Word::count())->toBe(count(WordSeeder::WORDS));
});

it('has two extra sentences containing the word for every word of the bank', function () {
    expect(array_keys(SentenceSeeder::SENTENCES))->toEqualCanonicalizing(array_keys(WordSeeder::WORDS));

    foreach (SentenceSeeder::SENTENCES as $word => $sentences) {
        $model = new Word(['word' => $word]);

        expect($sentences)->toHaveCount(2);

        foreach ($sentences as $sentence) {
            expect($model->appearsIn($sentence))->toBeTrue("\"{$sentence}\" cümlesi {$word} kelimesini içermiyor.");
        }
    }
});

it('seeds the sentences once for the scheduled words', function () {
    $this->seed([WordSeeder::class, SentenceSeeder::class, SentenceSeeder::class]);

    expect(Sentence::count())->toBe(count(WordSeeder::WORDS) * 2);
});

it('moves a bank word scheduled far ahead into the first empty day', function () {
    $farAway = Word::create(['word' => 'HOTEL', 'publish_date' => today()->addDays(400)]);

    $this->seed(WordSeeder::class);

    expect($farAway->fresh()->publish_date->toDateString())->toBe(today()->addDays(count(WordSeeder::WORDS) - 1)->toDateString())
        ->and(Word::max('publish_date'))->toStartWith(today()->addDays(count(WordSeeder::WORDS) - 1)->toDateString());
});
