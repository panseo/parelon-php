<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountLockoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_locks_after_the_configured_number_of_failed_attempts(): void
    {
        config(['parelon.security.max_failed_logins' => 3]);
        $member = Member::factory()->create();

        foreach (range(1, 3) as $i) {
            $this->post('/login', ['email' => $member->email, 'password' => 'wrong']);
        }

        $member->refresh();
        $this->assertSame(3, $member->failed_login_attempts);
        $this->assertNotNull($member->locked_until);
        $this->assertTrue($member->locked_until->isFuture());

        $this->assertDatabaseHas('audit_log', [
            'action' => 'member_locked',
            'subject_id' => $member->id,
        ]);
    }

    public function test_a_locked_account_cannot_log_in_even_with_the_correct_password(): void
    {
        $member = Member::factory()->create(['locked_until' => now()->addMinutes(10)]);

        $response = $this->post('/login', ['email' => $member->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_successful_login_resets_the_failed_attempts_counter(): void
    {
        $member = Member::factory()->create(['failed_login_attempts' => 2]);

        $this->post('/login', ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $member->refresh();
        $this->assertSame(0, $member->failed_login_attempts);
        $this->assertNull($member->locked_until);
        $this->assertNotNull($member->last_login_at);
    }
}
