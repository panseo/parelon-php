<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            'author_id' => Member::factory(),
            'title' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'phase' => Issue::PHASE_ADMISSION,
            'phase_started_at' => now(),
            'phase_deadline_at' => now()->addDays(7),
            'population_snapshot' => 10,
            'quorum_required' => 1,
            'voting_round' => 1,
            'state' => Issue::STATE_ACTIVE,
            'queue_entered_at' => now(),
        ];
    }

    public function queued(): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => Issue::STATE_QUEUED,
            'phase_started_at' => null,
            'phase_deadline_at' => null,
        ]);
    }

    public function inPhase(string $phase, array $attributes = []): static
    {
        return $this->state(fn () => array_merge(['phase' => $phase], $attributes));
    }
}
