<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'], // No longer strictly email to allow IDs
        ]);

        $loginInput = $request->input('email');
        $currentSchool = config('app.current_school');
        $user = null;

        // 1. Initial attempt: Treat input as Email
        $userSearch = \App\Models\User::where('email', $loginInput);
        if ($currentSchool) {
            $userSearch->where('school_id', $currentSchool->id);
        }
        $user = $userSearch->first();

        // 2. Fallback: If not found by email, try ID-based lookup
        if (!$user) {
            // Search in Students
            $studentSearch = \App\Models\Student::where('admission_no', $loginInput);
            if ($currentSchool) {
                $studentSearch->where('school_id', $currentSchool->id);
            }
            $student = $studentSearch->first();

            if ($student) {
                $user = $student->user;
            } else {
                // Search in Staff
                $staffSearch = \App\Models\Staff::where('staff_id_card', $loginInput);
                if ($currentSchool) {
                    $staffSearch->where('school_id', $currentSchool->id);
                }
                $staff = $staffSearch->first();

                if ($staff) {
                    $user = $staff->user;
                }
            }
        }

        // 3. Trigger Reset if user found
        if ($user && $user->email) {
            try {
                $status = Password::sendResetLink(['email' => $user->email]);

                return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                    ->withErrors(['email' => __($status)]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Password reset email failed for " . $user->email . ": " . $e->getMessage());
                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => 'The email server encountered an error. Please try again later.']);
            }
        }

        // Generic error to avoid account enumeration
        return back()->withErrors(['email' => 'We could not find a user with that email or ID.']);
    }
}
