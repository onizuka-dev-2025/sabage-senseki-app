<?php

namespace Database\Factories;

use App\Enums\IndoorOutdoor;
use App\Models\Field;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Field>
 */
class FieldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'テスト用フィールド'.fake()->unique()->numberBetween(1, 100000),
            'prefecture' => '大阪府',
            'address' => '大阪府（テスト用の住所）',
            'latitude' => 34.686300,
            'longitude' => 135.520000,
            'indoor_outdoor' => IndoorOutdoor::Outdoor,
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
