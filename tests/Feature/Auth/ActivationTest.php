<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_activation_screen_can_be_rendered_for_a_pending_invite(): void
    {
        $member = Member::factory()->pending()->create();

        $response = $this->get('/activate/'.$member->invite_code);

        $response->assertOk();
    }

    public function test_an_unknown_code_is_rejected(): void
    {
        $response = $this->get('/activate/does-not-exist');

        $response->assertNotFound();
    }

    public function test_an_expired_invite_is_rejected(): void
    {
        $member = Member::factory()->pending()->create([
            'invite_code_expiry' => now()->subDay(),
        ]);

        $response = $this->get('/activate/'.$member->invite_code);

        $response->assertNotFound();
    }

    public function test_a_member_can_activate_their_account(): void
    {
        $member = Member::factory()->pending()->create();

        $response = $this->post('/activate/'.$member->invite_code, [
            'codice_fiscale' => 'RSSMRA85T10A562S',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($member->fresh());

        $member->refresh();
        $this->assertNotNull($member->activated_at);
        $this->assertNull($member->invite_code);
        $this->assertNull($member->invite_code_expiry);
        $this->assertSame('RSSMRA85T10A562S', $member->codice_fiscale);
    }

    public function test_an_invalid_codice_fiscale_is_rejected(): void
    {
        $member = Member::factory()->pending()->create();

        $response = $this->post('/activate/'.$member->invite_code, [
            'codice_fiscale' => 'TOO-SHORT',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('codice_fiscale');
        $this->assertNull($member->fresh()->activated_at);
    }

    public function test_an_already_activated_member_cannot_reuse_the_link(): void
    {
        $member = Member::factory()->create(['invite_code' => 'already-used']);

        $response = $this->get('/activate/already-used');

        $response->assertNotFound();
    }
}
