<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_can_tag_an_issue(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->create();
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($member)->post("/issues/{$issue->id}/tags", ['name' => 'Sanità'])
            ->assertRedirect();

        $this->assertTrue($issue->fresh()->tags->pluck('name')->contains('sanità'));
    }

    public function test_tagging_the_same_name_twice_reuses_the_tag(): void
    {
        $area = Area::factory()->create();
        $issueA = Issue::factory()->for($area)->create();
        $issueB = Issue::factory()->for($area)->create();
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($member)->post("/issues/{$issueA->id}/tags", ['name' => 'sanità']);
        $this->actingAs($member)->post("/issues/{$issueB->id}/tags", ['name' => 'Sanità']);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_a_member_can_remove_a_tag(): void
    {
        $area = Area::factory()->create();
        $issue = Issue::factory()->for($area)->create();
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($member)->post("/issues/{$issue->id}/tags", ['name' => 'sanità']);
        $tag = $issue->fresh()->tags->first();

        $this->actingAs($member)->delete("/issues/{$issue->id}/tags/{$tag->id}")->assertRedirect();

        $this->assertFalse($issue->fresh()->tags->contains($tag));
    }
}
