<?php

namespace Database\Factories;

use App\Models\YarnQuality;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YarnQuality>
 */
class YarnQualityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('YRN-######'),
            'name' => fake()->unique()->words(3, true),
            'name_key' => fn (array $attributes): string => mb_strtolower($attributes['name']),
            'is_active' => true,
        ];
    }
}
