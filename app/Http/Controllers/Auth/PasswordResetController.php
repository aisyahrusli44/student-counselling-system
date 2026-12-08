<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/*
 * Forgot password (students only).
 * The free hosting cannot send emails, so the student proves who they are
 * with their email address AND student ID, then chooses a new password.
 */
class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email'      => ['required', 'email'],
            'student_id' => ['required', 'string', 'max:50'],
            'password'   => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = User::where('email', Str::lower(trim($validated['email'])))
            ->where('student_id', trim($validated['student_id']))
            ->where('role', 'user')
            ->first();

        if (! $user) {
            return back()
                ->withErrors(['email' => 'We could not find a student account with that email address and student ID.'])
                ->onlyInput('email', 'student_id');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('login')
            ->with('success', 'Your password has been changed. Please log in with your new password.');
    }
}