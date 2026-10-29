<?php

namespace Database\Factories;

use App\Models\Sentence;
use App\Models\Word;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sentence>
 */
class SentenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'word_id' => Word::factory(),
            'text' => fn (array $attributes) => 'I like this '.strtolower(Word::find($attributes['word_id'])->word).' very much.',
        ];
    }
}
