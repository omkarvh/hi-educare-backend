<?php

namespace App\Http\Controllers\Parent\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    /**
     * Display the parent/student login view.
     */
    public function create()
    {
        return view('parent.auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request)
    {
        // 1. Validate the form input. The 'email' field is used for the username.
        $credentials = $request->validate([
            'email' => ['required', 'string'], // VALIDATE 'email' from the form
            'password' => ['required'],
        ]);

        // 2. Attempt to authenticate. The 'email' key in the credentials array
        //    will be matched against the 'email' column in your users table.
        if (Auth::attempt($credentials)) {
            
            $user = Auth::user();

            // 3. Security check: ensure the user is a parent or student.
            if ($user->user_type !== 'parent' && $user->user_type !== 'student') {
                Auth::logout();
                return back()->withErrors(['email' => 'Invalid portal credentials.'])->onlyInput('email');
            }

            // 4. Find all active students associated with this parent's account.
            $students = Student::where('guardian_email', $user->email)
                                ->where('school_id', $user->school_id)
                                ->where('status', 'active')
                                ->get();
            
            // 5. If the logged-in user is a student, add their own profile.
            if ($user->user_type === 'student') {
                $studentAsUser = Student::where('user_id', $user->id)->first();
                if ($studentAsUser && !$students->contains('id', $studentAsUser->id)) {
                    $students->push($studentAsUser);
                }
            }
            
            // 6. If no active students are found, log out.
            if ($students->isEmpty()) {
                Auth::logout();
                return back()->withErrors(['email' => 'No active student records found.'])->onlyInput('email');
            }
            
            // 7. Store all children IDs in the session.
            $childrenIds = $students->pluck('id')->toArray();
            Session::put('children_ids', $childrenIds);
            Session::put('active_student_id', $childrenIds[0]);

            // 8. Regenerate the session and redirect.
            $request->session()->regenerate();
            return redirect()->intended(route('parent.dashboard'));
        }

        return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
    }

    /**
     * Destroy an authenticated session (Logout).
     */
    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('login');
    }
}