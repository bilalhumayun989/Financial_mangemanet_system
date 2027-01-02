<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Forgot password: a person types their email, gets a link there, and sets a new password with it.
 */
class PasswordResetController extends Controller
{
    private const MAX_REQUESTS = 10;

    private const REQUEST_SECONDS = 600;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Email the link. The person is told plainly when the email has no login, as the owner asked;
     * the limit on tries keeps anybody from trying out a long list of emails.
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Type your email.',
            'email.*' => 'This is not a valid email. Type it like name@gmail.com.',
        ])['email'];

        $throttleKey = 'password-link:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_REQUESTS)) {
            $this->refuse('Too many tries. Wait '.(int) ceil(RateLimiter::availableIn($throttleKey) / 60).' minutes and try again.');
        }
        RateLimiter::hit($throttleKey, self::REQUEST_SECONDS);

        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $this->refuse('Invalid email. No login exists with this email. Check the spelling or ask the owner.');
        }
        if (! $user->is_active) {
            $this->refuse('This login has been turned off. Ask the owner.');
        }
        if (config('mail.mailers.'.config('mail.default').'.transport') === 'log') {
            $this->refuse('Emails are not set up on this software yet, so no link can be sent. Ask the owner for a new password.');
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            Password::deleteToken($user);
            $this->refuse('The email could not be sent. Check the internet and try again, or ask the owner.');
        }
        if ($status === Password::ResetThrottled) {
            $this->refuse('A link was sent to this email just now. Look in the inbox and the spam folder, or wait one minute and try again.');
        }

        return redirect()->route('password.request')->with('sent_to', $user->email);
    }

    public function edit(Request $request, string $token): View
    {
        $email = (string) $request->string('email');
        $user = User::query()->where('email', $email)->where('is_active', true)->first();

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'isUsable' => $user !== null && Password::tokenExists($user, $token),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', 'max:72', PasswordRule::min(8)],
        ], [
            'password.required' => 'Type a new password.',
            'password.confirmed' => 'The two passwords are not the same. Type them again.',
            'password.min' => 'The password needs at least 8 characters.',
            'password.max' => 'The password can have at most 72 characters.',
        ]);

        $status = Password::reset([...$data, 'is_active' => true], function (User $user, string $password): void {
            // The new password also logs the person out everywhere else.
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });
        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['password' => 'This link is used or too old. Ask for a new one.']);
        }
        RateLimiter::clear(LoginController::throttleKey($data['email'], $request));

        return redirect()->route('login')->withInput(['email' => $data['email']])->with('status', 'Your new password is saved. Log in with it now.');
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
