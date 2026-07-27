<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsToWorkspace;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

/**
 * The login-time 2FA gate. Reached after password auth for users with 2FA
 * enabled; completing it finishes the login.
 */
class TwoFactorChallengeController extends Controller
{
    use RedirectsToWorkspace;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $id = $request->session()->get('login.2fa.user_id');
        abort_unless($id, 419);

        $user = User::findOrFail($id);

        if (! app(Google2FA::class)->verifyKey((string) $user->two_factor_secret, $request->code)) {
            throw ValidationException::withMessages(['code' => 'The code is invalid.']);
        }

        $request->session()->forget('login.2fa.user_id');
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectToWorkspace($request, $user);
    }
}
