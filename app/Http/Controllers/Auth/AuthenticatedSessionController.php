<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsToWorkspace;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use RedirectsToWorkspace;

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        // If 2FA is enabled, defer full login until the code is verified.
        if ($user->twoFactorEnabled()) {
            $intended = $request->session()->pull('url.intended');
            Auth::logout();
            $request->session()->put('login.2fa.user_id', $user->getKey());
            if ($intended) {
                $request->session()->put('url.intended', $intended);
            }

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        return $this->redirectToWorkspace($request, $user);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
