<?php

namespace App\Console\Commands;

use App\Enums\ActivityEvent;
use App\Enums\WordCategory;
use App\Models\ActivityLog;
use App\Models\Word;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;

#[Signature('tourdle:add-word {word : The word to schedule} {--date= : Publish date (Y-m-d), defaults to the first free day} {--category= : Word category, e.g. Gastronomi} {--hint= : One simple English hint} {--translation= : Turkish meaning shown after the game} {--example= : English example sentence shown after the game}')]
#[Description('Schedule a new daily Tourdle word')]
class AddWord extends Command
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 12;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $word = Word::normalize($this->argument('word'));
        $length = mb_strlen($word);

        if (! Word::isAlphabetic($word) || $length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            $this->components->error('Kelime '.self::MIN_LENGTH.'-'.self::MAX_LENGTH.' harf arasında olmalı ve sadece harf içermeli.');

            return self::FAILURE;
        }

        $date = $this->option('date') ? Date::parse($this->option('date'))->startOfDay() : $this->firstFreeDate();

        if (Word::whereDate('publish_date', $date)->exists()) {
            $this->components->error("{$date->toDateString()} tarihine zaten bir kelime atanmış.");

            return self::FAILURE;
        }

        $category = $this->option('category') ? WordCategory::tryFrom($this->option('category')) : null;

        if ($this->option('category') && ! $category) {
            $this->components->error('Geçerli kategoriler: '.implode(', ', array_column(WordCategory::cases(), 'value')));

            return self::FAILURE;
        }

        $createdWord = Word::create([
            'word' => $word,
            'publish_date' => $date,
            'category' => $category,
            'hint' => $this->option('hint'),
            'translation' => $this->option('translation'),
            'example' => $this->option('example'),
        ]);

        ActivityLog::record(ActivityEvent::WordCreated, "{$createdWord->word} kelimesi {$date->translatedFormat('j F Y')} gününe komut satırından eklendi.", $createdWord);

        $this->components->info("{$word} kelimesi {$date->toDateString()} tarihine eklendi.");

        return self::SUCCESS;
    }

    /**
     * Get the first day starting from today without a scheduled word.
     */
    protected function firstFreeDate(): CarbonInterface
    {
        $date = today();

        while (Word::whereDate('publish_date', $date)->exists()) {
            $date = $date->addDay();
        }

        return $date;
    }
}
