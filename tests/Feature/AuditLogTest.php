<?php

namespace Tests\Feature;

use App\Models\Amendment;
use App\Models\Area;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_phase_transition_is_logged(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_DISCUSSION, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();

        $this->artisan('parelon:advance-issues');

        $this->assertDatabaseHas('audit_log', [
            'action' => 'phase_advanced',
            'subject_id' => $issue->id,
            'subject_type' => 'issue',
        ]);
    }

    public function test_an_amendment_decision_is_logged_with_the_author_as_actor(): void
    {
        $area = Area::factory()->create();
        $author = Member::factory()->create();
        $area->members()->attach($author, ['joined_at' => now()]);

        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION)->create();
        $initiative = Initiative::factory()->for($issue)->create(['author_id' => $author->id]);
        $amendment = Amendment::factory()->for($initiative)->create();

        $this->actingAs($author)->post("/amendments/{$amendment->id}/decide", ['accepted' => true]);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'amendment_decided',
            'subject_id' => $amendment->id,
            'subject_type' => 'amendment',
            'actor_id' => $author->id,
        ]);
    }
}
