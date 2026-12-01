<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
            'quorum_percent' => fake()->randomElement([5, 10, 15, 20]),
        ];
    }
}
