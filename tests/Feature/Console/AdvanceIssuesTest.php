<?php

namespace Tests\Feature\Console;

use App\Models\Area;
use App\Models\Initiative;
use App\Models\Issue;
use App\Models\Member;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvanceIssuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_with_enough_supporters_moves_to_discussion(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_ADMISSION, [
            'quorum_required' => 2,
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $initiative->supporters()->attach(Member::factory()->count(2)->create(), ['created_at' => now()]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_DISCUSSION, $issue->phase);
        $this->assertSame(Issue::STATE_ACTIVE, $issue->state);
    }

    public function test_admission_without_enough_supporters_is_rejected(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_ADMISSION, [
            'quorum_required' => 5,
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $initiative = Initiative::factory()->for($issue)->create();
        $initiative->supporters()->attach(Member::factory()->create(), ['created_at' => now()]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_REJECTED, $issue->phase);
        $this->assertSame(Issue::STATE_CLOSED, $issue->state);
    }

    public function test_an_issue_not_yet_at_its_deadline_is_untouched(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_ADMISSION, [
            'quorum_required' => 5,
            'phase_deadline_at' => now()->addDay(),
        ])->create();

        $this->artisan('parelon:advance-issues');

        $this->assertSame(Issue::PHASE_ADMISSION, $issue->fresh()->phase);
    }

    public function test_discussion_deadline_moves_to_voting(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_DISCUSSION, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();

        $this->artisan('parelon:advance-issues');

        $this->assertSame(Issue::PHASE_VOTING, $issue->fresh()->phase);
    }

    public function test_an_absolute_majority_finishes_the_issue(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_VOTING, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $winner = Initiative::factory()->for($issue)->create();
        $loser = Initiative::factory()->for($issue)->create();

        foreach (range(1, 3) as $i) {
            Vote::create(['issue_id' => $issue->id, 'initiative_id' => $winner->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);
        }
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $loser->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_FINISHED, $issue->phase);
        $this->assertSame(Issue::STATE_CLOSED, $issue->state);
        $this->assertSame($winner->id, $issue->winning_initiative_id);
    }

    public function test_no_absolute_majority_triggers_a_ballottaggio(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_VOTING, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $a = Initiative::factory()->for($issue)->create();
        $b = Initiative::factory()->for($issue)->create();
        $c = Initiative::factory()->for($issue)->create();

        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $a->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $b->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $c->id, 'member_id' => Member::factory()->create()->id, 'round' => 1]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_BALLOTTAGGIO, $issue->phase);
        $this->assertSame(2, $issue->voting_round);
        $this->assertNull($issue->winning_initiative_id);
    }

    public function test_voting_with_no_votes_finishes_without_a_winner(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_VOTING, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        Initiative::factory()->for($issue)->create();

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_FINISHED, $issue->phase);
        $this->assertNull($issue->winning_initiative_id);
    }

    public function test_ballottaggio_decides_the_winner_by_round_two_votes(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_BALLOTTAGGIO, [
            'voting_round' => 2,
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $winner = Initiative::factory()->for($issue)->create();
        $loser = Initiative::factory()->for($issue)->create();

        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $winner->id, 'member_id' => Member::factory()->create()->id, 'round' => 2]);
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $winner->id, 'member_id' => Member::factory()->create()->id, 'round' => 2]);
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $loser->id, 'member_id' => Member::factory()->create()->id, 'round' => 2]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_FINISHED, $issue->phase);
        $this->assertSame($winner->id, $issue->winning_initiative_id);
    }

    public function test_a_tied_ballottaggio_has_no_winner(): void
    {
        $issue = Issue::factory()->inPhase(Issue::PHASE_BALLOTTAGGIO, [
            'voting_round' => 2,
            'phase_deadline_at' => now()->subDay(),
        ])->create();
        $a = Initiative::factory()->for($issue)->create();
        $b = Initiative::factory()->for($issue)->create();

        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $a->id, 'member_id' => Member::factory()->create()->id, 'round' => 2]);
        Vote::create(['issue_id' => $issue->id, 'initiative_id' => $b->id, 'member_id' => Member::factory()->create()->id, 'round' => 2]);

        $this->artisan('parelon:advance-issues');

        $issue->refresh();
        $this->assertSame(Issue::PHASE_FINISHED, $issue->phase);
        $this->assertNull($issue->winning_initiative_id);
    }

    public function test_queued_issues_are_promoted_when_a_slot_frees_up(): void
    {
        config(['parelon.max_concurrent_issues_per_area' => 1]);

        $area = Area::factory()->create(['quorum_percent' => 10]);
        $area->members()->attach(Member::factory()->count(3)->create(), ['joined_at' => now()]);

        // Questa issue chiude (deadline scaduta, niente supporter -> rejected),
        // liberando l'unico slot dell'area.
        $closing = Issue::factory()->for($area)->inPhase(Issue::PHASE_ADMISSION, [
            'quorum_required' => 99,
            'phase_deadline_at' => now()->subDay(),
        ])->create();

        $queued = Issue::factory()->for($area)->queued()->create(['title' => 'In coda']);

        $this->artisan('parelon:advance-issues');

        $this->assertSame(Issue::STATE_CLOSED, $closing->fresh()->state);

        $queued->refresh();
        $this->assertSame(Issue::STATE_ACTIVE, $queued->state);
        $this->assertSame(Issue::PHASE_ADMISSION, $queued->phase);
        $this->assertSame(3, $queued->population_snapshot);
        $this->assertNotNull($queued->phase_deadline_at);
    }
}
