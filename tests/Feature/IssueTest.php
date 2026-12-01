<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_non_member_of_the_area_cannot_open_an_issue(): void
    {
        $member = Member::factory()->create();
        $area = Area::factory()->create();

        $response = $this->actingAs($member)->post("/areas/{$area->id}/issues", [
            'title' => 'Una issue',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('issues', 0);
    }

    public function test_a_member_of_the_area_can_open_an_issue(): void
    {
        $member = Member::factory()->create();
        $area = Area::factory()->create(['quorum_percent' => 10]);
        $area->members()->attach($member, ['joined_at' => now()]);

        $response = $this->actingAs($member)->post("/areas/{$area->id}/issues", [
            'title' => 'Una issue',
            'description' => 'Descrizione',
        ]);

        $response->assertRedirect();
        $issue = Issue::firstOrFail();

        $this->assertSame(Issue::PHASE_ADMISSION, $issue->phase);
        $this->assertSame(Issue::STATE_ACTIVE, $issue->state);
        $this->assertSame(1, $issue->population_snapshot);
        $this->assertSame(1, $issue->quorum_required); // ceil(1 * 10%) = 1
    }

    public function test_a_member_cannot_open_more_than_one_issue_per_area_per_week(): void
    {
        $member = Member::factory()->create();
        $area = Area::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($member)->post("/areas/{$area->id}/issues", ['title' => 'Prima issue']);

        $response = $this->actingAs($member)->post("/areas/{$area->id}/issues", ['title' => 'Seconda issue']);

        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('issues', 1);
    }

    public function test_new_issues_queue_once_the_area_is_at_full_capacity(): void
    {
        config(['parelon.max_concurrent_issues_per_area' => 1]);

        $area = Area::factory()->create();
        Issue::factory()->for($area)->create(['state' => Issue::STATE_ACTIVE]);

        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($member)->post("/areas/{$area->id}/issues", ['title' => 'In coda']);

        $queued = Issue::where('title', 'In coda')->firstOrFail();

        $this->assertSame(Issue::STATE_QUEUED, $queued->state);
        $this->assertNull($queued->phase_deadline_at);
    }
}
