<?php

namespace Database\Factories;

use App\Enums\GameResult;
use App\Models\BattleDay;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'battle_day_id' => BattleDay::factory(),
            'first_half_kills' => fake()->numberBetween(0, 5),
            'first_half_deaths' => fake()->numberBetween(0, 3),
            'first_half_result' => fake()->randomElement(GameResult::cases()),
            'second_half_kills' => fake()->numberBetween(0, 5),
            'second_half_deaths' => fake()->numberBetween(0, 3),
            'second_half_result' => fake()->randomElement(GameResult::cases()),
        ];
    }
}
