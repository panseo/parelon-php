<?php

namespace Tests\Feature;

use App\Models\Amendment;
use App\Models\Area;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmendmentTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Area $area): Member
    {
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        return $member;
    }

    public function test_a_member_can_propose_an_amendment(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $response = $this->actingAs($member)->post("/initiatives/{$initiative->id}/amendments", [
            'body' => 'Aggiungere un comma.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('amendments', ['initiative_id' => $initiative->id, 'author_id' => $member->id]);
    }

    public function test_a_member_cannot_propose_more_than_one_amendment_per_initiative_per_week(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/initiatives/{$initiative->id}/amendments", ['body' => 'Primo.']);
        $response = $this->actingAs($member)->post("/initiatives/{$initiative->id}/amendments", ['body' => 'Secondo.']);

        $response->assertSessionHasErrors('body');
        $this->assertDatabaseCount('amendments', 1);
    }

    public function test_only_the_initiatives_author_can_decide_an_amendment(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $author = $this->memberOf($area);
        $initiative = Initiative::factory()->for($issue)->create(['author_id' => $author->id]);
        $amendment = Amendment::factory()->for($initiative)->create();

        $someoneElse = $this->memberOf($area);

        $this->actingAs($someoneElse)->post("/amendments/{$amendment->id}/decide", ['accepted' => true])
            ->assertForbidden();

        $this->actingAs($author)->post("/amendments/{$amendment->id}/decide", ['accepted' => true])
            ->assertRedirect();

        $this->assertTrue($amendment->fresh()->accepted);
    }

    public function test_an_already_decided_amendment_cannot_be_decided_again(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $author = $this->memberOf($area);
        $initiative = Initiative::factory()->for($issue)->create(['author_id' => $author->id]);
        $amendment = Amendment::factory()->for($initiative)->create(['accepted' => true, 'decided_at' => now()]);

        $this->actingAs($author)->post("/amendments/{$amendment->id}/decide", ['accepted' => false])
            ->assertStatus(422);

        $this->assertTrue($amendment->fresh()->accepted);
    }

    public function test_a_member_can_support_an_undecided_amendment(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $amendment = Amendment::factory()->for($initiative)->create();
        $member = $this->memberOf($area);

        $this->actingAs($member)->post("/amendments/{$amendment->id}/support", ['level' => 4])
            ->assertRedirect();

        $this->assertSame(4, $amendment->fresh()->supporters->firstWhere('id', $member->id)->pivot->level);
    }

    public function test_pending_amendments_are_auto_rejected_when_voting_starts(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_DISCUSSION, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $pending = Amendment::factory()->for($initiative)->create();
        $alreadyDecided = Amendment::factory()->for($initiative)->create(['accepted' => true, 'decided_at' => now()]);

        $this->artisan('parelon:advance-issues');

        $this->assertFalse($pending->fresh()->accepted);
        $this->assertNotNull($pending->fresh()->decided_at);
        $this->assertTrue($alreadyDecided->fresh()->accepted);
        $this->assertSame(Issue::PHASE_VOTING, $issue->fresh()->phase);
    }
}
