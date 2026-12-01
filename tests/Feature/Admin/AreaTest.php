<?php

namespace Tests\Feature\Admin;

use App\Models\Area;
use App\Models\Member;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_an_area_in_a_unit(): void
    {
        $admin = Member::factory()->admin()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->post("/admin/units/{$unit->id}/areas", [
            'name' => 'Sanità',
            'description' => 'Descrizione',
            'quorum_percent' => 10,
        ]);

        $this->assertDatabaseHas('areas', ['name' => 'Sanità', 'unit_id' => $unit->id]);
        $response->assertRedirect();
    }

    public function test_quorum_percent_must_be_within_the_allowed_range(): void
    {
        $admin = Member::factory()->admin()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->post("/admin/units/{$unit->id}/areas", [
            'name' => 'Sanità',
            'quorum_percent' => 50,
        ]);

        $response->assertSessionHasErrors('quorum_percent');
    }

    public function test_an_admin_can_add_a_member_to_an_area(): void
    {
        $admin = Member::factory()->admin()->create();
        $area = Area::factory()->create();
        $member = Member::factory()->create();

        $response = $this->actingAs($admin)->post("/admin/areas/{$area->id}/members", [
            'email' => $member->email,
        ]);

        $this->assertTrue($area->fresh()->members->contains($member));
        $response->assertRedirect(route('admin.areas.show', $area));
    }

    public function test_adding_an_unknown_email_fails_validation(): void
    {
        $admin = Member::factory()->admin()->create();
        $area = Area::factory()->create();

        $response = $this->actingAs($admin)->post("/admin/areas/{$area->id}/members", [
            'email' => 'nobody@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_an_admin_can_remove_a_member_from_an_area(): void
    {
        $admin = Member::factory()->admin()->create();
        $area = Area::factory()->create();
        $member = Member::factory()->create();
        $area->members()->attach($member, ['joined_at' => now()]);

        $this->actingAs($admin)->delete("/admin/areas/{$area->id}/members/{$member->id}")
            ->assertRedirect(route('admin.areas.show', $area));

        $this->assertFalse($area->fresh()->members->contains($member));
    }
}
