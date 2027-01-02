<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = self::throttleKey($credentials['email'], $request);
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many wrong tries. Wait '.RateLimiter::availableIn($throttleKey).' seconds and try again.',
            ]);
        }

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->is_active)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages(['email' => 'The email or password is not correct, or this login is turned off.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Wrong passwords are counted for each email and computer.
     */
    public static function throttleKey(string $email, Request $request): string
    {
        return 'login:'.hash('sha256', Str::lower($email).'|'.$request->ip());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
