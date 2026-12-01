<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Issue;
use App\Models\Member;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_area_members_are_notified_of_a_new_initiative_except_its_author(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_ADMISSION)->create();

        $author = Member::factory()->create();
        $otherMember = Member::factory()->create();
        $area->members()->attach([$author->id, $otherMember->id], ['joined_at' => now()]);

        $this->actingAs($author)->post("/issues/{$issue->id}/initiatives", [
            'title' => 'Una proposta',
            'body' => 'Testo.',
        ]);

        $this->assertSame(0, Notification::where('member_id', $author->id)->count());
        $this->assertSame(1, Notification::where('member_id', $otherMember->id)
            ->where('type', Notification::TYPE_NEW_INITIATIVE)->count());
    }

    public function test_a_member_can_mark_their_own_notification_as_read(): void
    {
        $member = Member::factory()->create();
        $issue = Issue::factory()->create();
        $notification = Notification::create([
            'member_id' => $member->id,
            'type' => Notification::TYPE_PHASE_CHANGED,
            'subject_type' => $issue->getMorphClass(),
            'subject_id' => $issue->id,
            'created_at' => now(),
        ]);

        $this->actingAs($member)->post("/notifications/{$notification->id}/read")->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_member_cannot_mark_someone_elses_notification_as_read(): void
    {
        $owner = Member::factory()->create();
        $someoneElse = Member::factory()->create();
        $issue = Issue::factory()->create();
        $notification = Notification::create([
            'member_id' => $owner->id,
            'type' => Notification::TYPE_PHASE_CHANGED,
            'subject_type' => $issue->getMorphClass(),
            'subject_id' => $issue->id,
            'created_at' => now(),
        ]);

        $this->actingAs($someoneElse)->post("/notifications/{$notification->id}/read")->assertForbidden();
    }

    public function test_area_members_are_notified_when_an_issue_changes_phase(): void
    {
        $area = Area::factory()->create();
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $issue = Issue::factory()->for($area)->inPhase(Issue::PHASE_DISCUSSION, [
            'phase_deadline_at' => now()->subDay(),
        ])->create();

        $this->artisan('parelon:advance-issues');

        $this->assertSame(1, Notification::where('member_id', $member->id)
            ->where('type', Notification::TYPE_PHASE_CHANGED)->count());
    }
}
