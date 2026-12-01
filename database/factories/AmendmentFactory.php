<?php

namespace Database\Factories;

use App\Models\Amendment;
use App\Models\Initiative;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Amendment>
 */
class AmendmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'initiative_id' => Initiative::factory(),
            'author_id' => Member::factory(),
            'body' => fake()->paragraph(),
        ];
    }
}
