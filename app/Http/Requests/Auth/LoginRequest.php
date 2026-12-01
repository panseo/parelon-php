<?php

namespace App\Http\Requests\Auth;

use App\Models\Member;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $member = Member::whereRaw('lower(email) = ?', [Str::lower($this->string('email'))])->first();

        $this->ensureAccountIsNotLocked($member);

        if (! $member || ! Hash::check($this->string('password'), $member->password)) {
            RateLimiter::hit($this->throttleKey());
            $this->registerFailedAttempt($member);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Con il secondo fattore attivo, il login resta sospeso finché
        // TwoFactorChallengeController non verifica il codice: niente
        // Auth::login qui.
        if ($member->two_factor_enabled) {
            $this->session()->put('login.two_factor.member_id', $member->id);
            $this->session()->put('login.two_factor.remember', $this->boolean('remember'));

            return;
        }

        Auth::login($member, $this->boolean('remember'));

        $member->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();
    }

    /**
     * Blocco a livello di account (oltre al throttling per IP sopra):
     * tracciato sulla riga del membro, visibile e consultabile — non
     * solo in una cache.
     *
     * @throws ValidationException
     */
    private function ensureAccountIsNotLocked(?Member $member): void
    {
        if (! $member || ! $member->locked_until || $member->locked_until->isPast()) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => now()->diffInSeconds($member->locked_until),
                'minutes' => ceil(now()->diffInMinutes($member->locked_until)),
            ]),
        ]);
    }

    private function registerFailedAttempt(?Member $member): void
    {
        if (! $member) {
            return;
        }

        $member->increment('failed_login_attempts');

        $limit = config('parelon.security.max_failed_logins');

        if ($member->failed_login_attempts >= $limit) {
            $member->forceFill([
                'locked_until' => now()->addMinutes(config('parelon.security.lockout_minutes')),
            ])->save();

            app(AuditLogger::class)->log('member_locked', $member, payload: [
                'failed_login_attempts' => $member->failed_login_attempts,
            ]);
        }
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
