<?php

namespace App\Http\Controllers\Parent\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the parent login view.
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
        $request->validate([
            'admission_no' => 'required|string',
            'parent_phone' => 'required|string',
        ]);

        // 1. Find the initial student to authenticate the parent
        $initialStudent = Student::where('admission_no', $request->admission_no)
                                 ->where('parent_phone', $request->parent_phone)
                                 ->where('status', 'active')
                                 ->first();

        if (!$initialStudent) {
            return back()->withErrors([
                'admission_no' => 'The provided credentials do not match our records.',
            ])->onlyInput('admission_no');
        }

        // 2. Discover all children linked to this parent's phone number
        $allChildren = Student::where('parent_phone', $request->parent_phone)
                               ->where('status', 'active')
                               ->get();
        
        // Pluck their IDs into an array
        $childrenIds = $allChildren->pluck('id')->toArray();

        // 3. Regenerate session and store the new data structure
        $request->session()->regenerate();
        Session::put('children_ids', $childrenIds); // Store all child IDs
        Session::put('active_student_id', $initialStudent->id); // Set the initially logged-in child as active

        return redirect()->route('parent.dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request)
    {
        Session::forget('student_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}