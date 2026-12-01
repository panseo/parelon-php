<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function create(Request $request): View
    {
        $google2fa = new Google2FA;
        $secret = $request->session()->get('two_factor.secret') ?? $google2fa->generateSecretKey();
        $request->session()->put('two_factor.secret', $secret);

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $request->user()->email,
            $secret,
        );

        $renderer = new ImageRenderer(new RendererStyle(192), new SvgImageBackEnd);
        $qrCodeSvg = (new Writer($renderer))->writeString($qrCodeUrl);

        return view('auth.two-factor.setup', [
            'secret' => $secret,
            'qrCodeSvg' => $qrCodeSvg,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $secret = $request->session()->get('two_factor.secret');
        abort_if(! $secret, 422, 'Nessuna configurazione 2FA in corso.');

        $request->validate(['code' => ['required', 'string']]);

        if (! (new Google2FA)->verifyKey($secret, $request->string('code'))) {
            return back()->withErrors(['code' => 'Codice non valido.']);
        }

        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor.secret');

        return redirect()->route('profile.edit')->with('status', 'two-factor-enabled');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-disabled');
    }
}
