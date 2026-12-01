<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Rules\CodiceFiscale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class ActivationController extends Controller
{
    /**
     * Display the account-activation view for an invited member.
     */
    public function create(string $code): View
    {
        $member = Member::where('invite_code', $code)
            ->where('invite_code_expiry', '>=', now())
            ->whereNull('activated_at')
            ->firstOrFail();

        return view('auth.activate', ['member' => $member, 'code' => $code]);
    }

    /**
     * Set the password and activate the invited member's account.
     */
    public function store(Request $request, string $code): RedirectResponse
    {
        $member = Member::where('invite_code', $code)
            ->where('invite_code_expiry', '>=', now())
            ->whereNull('activated_at')
            ->firstOrFail();

        $request->validate([
            'codice_fiscale' => ['nullable', new CodiceFiscale],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $member->forceFill([
            'codice_fiscale' => $request->codice_fiscale ? strtoupper($request->codice_fiscale) : null,
            'password' => Hash::make($request->password),
            'activated_at' => now(),
            'invite_code' => null,
            'invite_code_expiry' => null,
        ])->save();

        Auth::login($member);

        return redirect(route('dashboard', absolute: false));
    }
}
