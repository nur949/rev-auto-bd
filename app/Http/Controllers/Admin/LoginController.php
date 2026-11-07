<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->canAccessAdmin()) {
            return redirect()->route(AdminAccess::firstAllowedRoute($user) ?? 'admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 300);

            throw ValidationException::withMessages(['email' => 'The email or password is wrong.']);
        }

        $user = $request->user();

        if (! $user->canAccessAdmin()) {
            Auth::logout();
            RateLimiter::hit($throttleKey, 300);

            throw ValidationException::withMessages(['email' => 'This account has no admin access.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $home = AdminAccess::firstAllowedRoute($user->load('role.permissions'));

        if ($home === null) {
            Auth::logout();

            throw ValidationException::withMessages(['email' => 'Your role has no sections yet. Ask the owner to update it.']);
        }

        return redirect()->intended(route($home));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
