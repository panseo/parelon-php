<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CommitteeOpinion;
use App\Models\Issue;
use App\Models\Member;
use App\Models\RandomPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommitteeTest extends TestCase
{
    use RefreshDatabase;

    private function areaWithMembers(int $count, array $attributes = []): Area
    {
        $area = Area::factory()->create($attributes);
        $area->members()->attach(Member::factory()->count($count)->create(), ['joined_at' => now()]);

        return $area;
    }

    public function test_a_single_request_does_not_convene_a_panel_in_a_large_area(): void
    {
        $area = $this->areaWithMembers(20, ['committee_quorum_percent' => 10]); // soglia = 2
        $issue = Issue::factory()->for($area)->create();
        $requester = $area->members()->first();

        $this->actingAs($requester)->post("/issues/{$issue->id}/committee-request");

        $this->assertDatabaseCount('random_panels', 0);
    }

    public function test_reaching_the_request_threshold_convenes_a_random_panel(): void
    {
        $area = $this->areaWithMembers(10, ['committee_quorum_percent' => 20, 'panel_size' => 3]); // soglia = 2
        $issue = Issue::factory()->for($area)->create();
        $members = $area->members()->get();

        $this->actingAs($members[0])->post("/issues/{$issue->id}/committee-request");
        $this->actingAs($members[1])->post("/issues/{$issue->id}/committee-request");

        $this->assertDatabaseCount('random_panels', 1);

        $panel = RandomPanel::firstOrFail();
        $this->assertSame(RandomPanel::PURPOSE_COMMITTEE_OPINION, $panel->purpose);
        $this->assertSame($issue->id, $panel->subject_id);
        $this->assertCount(3, $panel->members);
    }

    public function test_a_panel_is_convened_only_once_per_issue(): void
    {
        $area = $this->areaWithMembers(10, ['committee_quorum_percent' => 10, 'panel_size' => 2]); // soglia = 1
        $issue = Issue::factory()->for($area)->create();
        $members = $area->members()->get();

        $this->actingAs($members[0])->post("/issues/{$issue->id}/committee-request");
        $this->actingAs($members[1])->post("/issues/{$issue->id}/committee-request");

        $this->assertDatabaseCount('random_panels', 1);
    }

    public function test_only_a_panel_member_can_publish_the_opinion(): void
    {
        $area = $this->areaWithMembers(10, ['committee_quorum_percent' => 10, 'panel_size' => 2]);
        $issue = Issue::factory()->for($area)->create();
        $members = $area->members()->get();

        $this->actingAs($members[0])->post("/issues/{$issue->id}/committee-request");
        $panel = RandomPanel::firstOrFail();

        $outsider = Member::factory()->create();
        $this->actingAs($outsider)->post("/panels/{$panel->id}/opinion", ['body' => 'Parere.'])
            ->assertForbidden();

        $panelist = $panel->members->first();
        $this->actingAs($panelist)->post("/panels/{$panel->id}/opinion", ['body' => 'Rischi e benefici.'])
            ->assertRedirect();

        $this->assertDatabaseHas('committee_opinions', ['panel_id' => $panel->id, 'body' => 'Rischi e benefici.']);
        $this->assertSame(RandomPanel::STATUS_DECIDED, $panel->fresh()->status);
    }

    public function test_an_opinion_cannot_be_published_twice(): void
    {
        $area = $this->areaWithMembers(10, ['committee_quorum_percent' => 10, 'panel_size' => 2]);
        $issue = Issue::factory()->for($area)->create();
        $members = $area->members()->get();

        $this->actingAs($members[0])->post("/issues/{$issue->id}/committee-request");
        $panel = RandomPanel::firstOrFail();
        $panelist = $panel->members->first();

        $this->actingAs($panelist)->post("/panels/{$panel->id}/opinion", ['body' => 'Primo parere.']);
        $response = $this->actingAs($panelist)->post("/panels/{$panel->id}/opinion", ['body' => 'Secondo parere.']);

        $response->assertStatus(422);
        $this->assertSame(1, CommitteeOpinion::count());
    }
}
