<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitiativeTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Area $area): Member
    {
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        return $member;
    }

    public function test_a_member_can_propose_an_initiative_during_admission(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_ADMISSION)->create();
        $member = $this->memberOf($area);

        $response = $this->actingAs($member)->post("/issues/{$issue->id}/initiatives", [
            'title' => 'La mia proposta',
            'body' => 'Testo della proposta.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('initiatives', ['title' => 'La mia proposta', 'issue_id' => $issue->id]);
    }

    public function test_an_initiative_cannot_be_proposed_once_voting_has_started(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_VOTING)->create();
        $member = $this->memberOf($area);

        $response = $this->actingAs($member)->post("/issues/{$issue->id}/initiatives", [
            'title' => 'Troppo tardi',
            'body' => 'Testo.',
        ]);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('initiatives', 0);
    }

    public function test_a_member_cannot_propose_more_than_one_initiative_per_issue_per_week(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_ADMISSION)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/issues/{$issue->id}/initiatives", [
            'title' => 'Prima',
            'body' => 'Testo.',
        ]);

        $response = $this->actingAs($member)->post("/issues/{$issue->id}/initiatives", [
            'title' => 'Seconda',
            'body' => 'Testo.',
        ]);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('initiatives', 1);
    }

    public function test_a_member_can_support_and_unsupport_an_initiative(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_ADMISSION)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/issues/{$issue->id}/initiatives/{$initiative->id}/support")
            ->assertRedirect();
        $this->assertTrue($initiative->fresh()->supporters->contains($member));

        $this->actingAs($member)->delete("/issues/{$issue->id}/initiatives/{$initiative->id}/support")
            ->assertRedirect();
        $this->assertFalse($initiative->fresh()->supporters->contains($member));
    }
}
