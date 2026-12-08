<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/*
 * Forgot password, the standard secure way:
 * 1. The user enters their email and receives a reset link (valid 60 minutes, one use).
 * 2. The link opens a form where they choose a new password.
 * Only someone with access to that inbox can reset the password.
 */
class PasswordResetController extends Controller
{
    /* Step 1: "Enter your email" form. */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /* Step 1: email the reset link. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Sends the link if the email belongs to an account. Asking again within a
        // minute sends nothing new (the link already sent still works).
        Password::sendResetLink([
            'email' => Str::lower(trim($validated['email'])),
        ]);

        // Always the same message, whether the email is registered or not and
        // whether a link was just sent, so nobody can use this page to find out
        // which emails have an account.
        return back()->with('status', 'If an account exists for that email, we have sent a password reset link. Please check your inbox (and spam folder).');
    }

    /* Step 2: "Choose a new password" form, opened from the link in the email. */
    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /* Step 2: save the new password. */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $status = Password::reset(
            [
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60), // logs out "remember me" on other devices
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.'])
                ->onlyInput('email');
        }

        return redirect()->route('login')
            ->with('success', 'Your password has been changed. Please log in with your new password.');
    }
}
