<?php

namespace Database\Factories;

use App\Models\Word;
use Database\Seeders\WordSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Word>
 */
class WordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->randomElement(array_keys(WordSeeder::WORDS));

        return [
            'word' => $word,
            'length' => mb_strlen($word),
            ...WordSeeder::WORDS[$word],
            'publish_date' => fake()->unique()->dateTimeBetween('+1 day', '+5 years')->format('Y-m-d'),
        ];
    }

    /**
     * Indicate that the word is today's word.
     */
    public function today(): static
    {
        return $this->state(fn (array $attributes) => [
            'publish_date' => today(),
        ]);
    }
}
