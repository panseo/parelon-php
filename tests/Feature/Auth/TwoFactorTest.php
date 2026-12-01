<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_can_enable_two_factor_authentication(): void
    {
        $member = Member::factory()->create();
        $google2fa = new Google2FA;

        $this->actingAs($member)->get('/two-factor');
        $secret = session('two_factor.secret');

        $response = $this->actingAs($member)->post('/two-factor', [
            'code' => $google2fa->getCurrentOtp($secret),
        ]);

        $response->assertRedirect(route('profile.edit'));
        $this->assertTrue($member->fresh()->two_factor_enabled);
        $this->assertSame($secret, $member->fresh()->two_factor_secret);
    }

    public function test_an_invalid_code_does_not_enable_two_factor(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member)->get('/two-factor');

        $response = $this->actingAs($member)->post('/two-factor', ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $this->assertFalse($member->fresh()->two_factor_enabled);
    }

    public function test_login_with_two_factor_enabled_requires_a_challenge(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();

        $member = Member::factory()->create([
            'two_factor_enabled' => true,
            'two_factor_secret' => $secret,
        ]);

        $response = $this->post('/login', [
            'email' => $member->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.challenge.create'));

        $this->post('/two-factor-challenge', [
            'code' => $google2fa->getCurrentOtp($secret),
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($member->fresh());
    }

    public function test_an_invalid_challenge_code_keeps_the_member_logged_out(): void
    {
        $google2fa = new Google2FA;
        $member = Member::factory()->create([
            'two_factor_enabled' => true,
            'two_factor_secret' => $google2fa->generateSecretKey(),
        ]);

        $this->post('/login', ['email' => $member->email, 'password' => 'password']);

        $response = $this->post('/two-factor-challenge', ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_member_can_disable_two_factor(): void
    {
        $member = Member::factory()->create([
            'two_factor_enabled' => true,
            'two_factor_secret' => 'secret',
        ]);

        $this->actingAs($member)->delete('/two-factor')->assertRedirect(route('profile.edit'));

        $this->assertFalse($member->fresh()->two_factor_enabled);
        $this->assertNull($member->fresh()->two_factor_secret);
    }
}
