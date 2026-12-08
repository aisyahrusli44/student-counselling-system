<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /* Show the profile page (students and admins). */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /* Update name and email. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            // Students must give a number so the counselling office can contact them
            'phone' => [$user->role === 'admin' ? 'nullable' : 'required', User::PHONE_RULE],
        ], [
            'phone.required' => 'Please enter your phone number so the counselling office can contact you.',
            'phone.regex' => 'Please enter a valid Malaysian mobile number, e.g. 012-345 6789.',
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile updated successfully!');
    }

    /* Change password (requires the current password). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password changed successfully!');
    }
}