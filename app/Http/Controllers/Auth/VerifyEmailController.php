<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated/unauthenticated user's email address as verified.
     */
    public function __invoke(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = \App\Models\User::findOrFail($request->route('id'));

        // Manually check if the hash in the URL is correct for this user
        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            abort(403, 'Invalid verification link.');
        }

        if ($user->hasVerifiedEmail()) {
            // If logged in, go to dashboard. If not, go to login.
            return \Illuminate\Support\Facades\Auth::check()
                ? redirect()->intended(route('dashboard', absolute: false) . '?verified=1')
                : redirect()->route('login')->with('status', 'Email already verified. Please log in.');
        }

        if ($user->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        // If not logged in, redirect to login with a success message
        if (! \Illuminate\Support\Facades\Auth::check()) {
            return redirect()->route('login')->with('success', 'Email verified successfully! You can now log in.');
        }

        return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
    }
}
