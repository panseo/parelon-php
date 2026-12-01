<?php

namespace Tests\Feature\Admin;

use App\Models\Member;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_manage_units(): void
    {
        $this->get('/admin/units')->assertRedirect('/login');
    }

    public function test_a_non_admin_member_cannot_manage_units(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member)->get('/admin/units')->assertForbidden();
    }

    public function test_an_admin_can_list_units(): void
    {
        $admin = Member::factory()->admin()->create();
        Unit::factory()->create(['name' => 'Regione Lazio']);

        $response = $this->actingAs($admin)->get('/admin/units');

        $response->assertOk();
        $response->assertSee('Regione Lazio');
    }

    public function test_an_admin_can_create_a_unit(): void
    {
        $admin = Member::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/units', [
            'name' => 'Regione Lazio',
            'description' => 'Descrizione',
        ]);

        $this->assertDatabaseHas('units', ['name' => 'Regione Lazio']);
        $response->assertRedirect();
    }

    public function test_an_admin_can_update_a_unit(): void
    {
        $admin = Member::factory()->admin()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($admin)->put("/admin/units/{$unit->id}", [
            'name' => 'Nuovo nome',
            'description' => 'Nuova descrizione',
        ])->assertRedirect(route('admin.units.show', $unit));

        $this->assertSame('Nuovo nome', $unit->fresh()->name);
    }

    public function test_an_admin_can_delete_a_unit(): void
    {
        $admin = Member::factory()->admin()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($admin)->delete("/admin/units/{$unit->id}")
            ->assertRedirect(route('admin.units.index'));

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }
}
