<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {


        $user = Auth::user();
        $userType = $user->user_type;

        if ($userType === 'superadmin') {
            return redirect()->route('superadmin.dashboard');
        }

        // Parents and Students redirect to the Parent Portal.
        if (in_array($userType, ['parent', 'student'])) {
            return redirect()->route('parent.dashboard');
        }

        // Any other authenticated user that belongs to a school is school staff.
        // This covers school_admin, teacher, accountant, librarian, receptionist
        // AND any custom role a school creates (whose user_type is the role name).
        if ($user->school_id) {
            return redirect()->route('school.dashboard');
        }

        // A fallback just in case, though it should not be reached.
        Auth::logout();
        return redirect('/login')->with('error', 'Invalid user type.');
    }
}
