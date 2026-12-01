<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.two_factor.member_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor.challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $memberId = $request->session()->get('login.two_factor.member_id');
        abort_unless($memberId, 419);

        $member = Member::findOrFail($memberId);

        $request->validate(['code' => ['required', 'string']]);

        if (! (new Google2FA)->verifyKey($member->two_factor_secret, $request->string('code'))) {
            return back()->withErrors(['code' => 'Codice non valido.']);
        }

        $remember = $request->session()->pull('login.two_factor.remember', false);
        $request->session()->forget('login.two_factor.member_id');

        $member->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        Auth::login($member, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
