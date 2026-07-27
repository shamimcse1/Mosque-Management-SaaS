<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\View\View;

/**
 * User-facing two-factor authentication setup (TOTP / authenticator app).
 * Generating a secret marks 2FA "pending" until the user confirms a code from
 * their app; only then is it enforced at login.
 */
class TwoFactorController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $qr = null;

        // A stored-but-unconfirmed secret means setup is in progress.
        if ($user->two_factor_secret && ! $user->two_factor_confirmed_at) {
            $url = app(Google2FA::class)->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);
            $qr = QrCode::format('svg')->size(180)->margin(0)->generate($url);
        }

        return view('auth.two-factor', ['user' => $user, 'qr' => $qr]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => app(Google2FA::class)->generateSecretKey(),
            'two_factor_confirmed_at' => null,
        ])->save();

        return back();
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();

        if (! $user->two_factor_secret
            || ! app(Google2FA::class)->verifyKey($user->two_factor_secret, $request->code)) {
            throw ValidationException::withMessages(['code' => 'The code is invalid.']);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return back()->with('status', 'Two-factor authentication enabled.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('status', 'Two-factor authentication disabled.');
    }
}
