<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Area $area): Member
    {
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        return $member;
    }

    public function test_a_member_can_vote_during_the_voting_phase(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_VOTING)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/issues/{$issue->id}/vote", [
            'initiative_id' => $initiative->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('votes', [
            'issue_id' => $issue->id,
            'member_id' => $member->id,
            'initiative_id' => $initiative->id,
            'round' => 1,
        ]);
    }

    public function test_a_member_can_change_their_vote(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_VOTING)->create();
        $first = Initiative::factory()->for($issue)->create();
        $second = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/issues/{$issue->id}/vote", ['initiative_id' => $first->id]);
        $this->actingAs($member)->post("/issues/{$issue->id}/vote", ['initiative_id' => $second->id]);

        $this->assertSame(1, Vote::where('issue_id', $issue->id)->where('member_id', $member->id)->count());
        $this->assertSame($second->id, Vote::where('issue_id', $issue->id)->where('member_id', $member->id)->first()->initiative_id);
    }

    public function test_voting_is_refused_outside_the_voting_phase(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $response = $this->actingAs($member)->post("/issues/{$issue->id}/vote", [
            'initiative_id' => $initiative->id,
        ]);

        $response->assertSessionHasErrors('initiative_id');
    }

    public function test_during_ballottaggio_only_the_two_finalists_are_eligible(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_BALLOTTAGGIO, ['voting_round' => 2])->create();

        $finalistA = Initiative::factory()->for($issue)->create();
        $finalistB = Initiative::factory()->for($issue)->create();
        $eliminated = Initiative::factory()->for($issue)->create();

        // Turno 1: 3 voti per A, 2 per B, 1 per l'eliminata.
        foreach (range(1, 3) as $i) {
            Vote::create(['issue_id' => $issue->id, 'initiative_id' => $finalistA->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);
        }
        foreach (range(1, 2) as $i) {
            Vote::create(['issue_id' => $issue->id, 'initiative_id' => $finalistB->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);
        }
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $eliminated->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);

        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/issues/{$issue->id}/vote", [
            'initiative_id' => $eliminated->id,
        ])->assertSessionHasErrors('initiative_id');

        $this->actingAs($member)->post("/issues/{$issue->id}/vote", [
            'initiative_id' => $finalistA->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('votes', [
            'issue_id' => $issue->id,
            'member_id' => $member->id,
            'initiative_id' => $finalistA->id,
            'round' => 2,
        ]);
    }
}
