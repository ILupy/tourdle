<?php

namespace Database\Factories;

use App\Models\GiftBox;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiftBox>
 */
class GiftBoxFactory extends Factory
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
            'opened_on' => today(),
            'shells' => 10,
            'is_golden' => false,
            'tier' => 'normal',
            'streak' => 1,
        ];
    }
}
