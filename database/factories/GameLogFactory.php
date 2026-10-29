<?php

namespace Database\Factories;

use App\Enums\GameStatus;
use App\Models\GameLog;
use App\Models\User;
use App\Models\Word;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameLog>
 */
class GameLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'word_id' => Word::factory(),
            'game_date' => today(),
            'attempts' => 0,
            'guesses' => [],
            'status' => GameStatus::InProgress,
        ];
    }

    /**
     * Indicate that the game was won on the given day.
     */
    public function won(?\DateTimeInterface $date = null): static
    {
        return $this->state(fn (array $attributes) => [
            'game_date' => $date ?? today(),
            'attempts' => 1,
            'status' => GameStatus::Won,
            'shells_earned' => 100,
        ]);
    }

    /**
     * Indicate that the game was lost on the given day.
     */
    public function lost(?\DateTimeInterface $date = null): static
    {
        return $this->state(fn (array $attributes) => [
            'game_date' => $date ?? today(),
            'attempts' => 6,
            'status' => GameStatus::Lost,
        ]);
    }
}
