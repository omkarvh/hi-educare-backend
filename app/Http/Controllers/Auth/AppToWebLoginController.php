<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Laravel\Sanctum\PersonalAccessToken;

class AppToWebLoginController extends Controller
{
    /**
     * Log a user into the web session using a Base64-encoded Sanctum API token from the URL path.
     */
    public function loginFromToken(Request $request, string $encodedToken)
    {
        $redirectTo = $request->query('redirect_to', route('parent.dashboard'));

        // 1. Decode the token from the URL
        $token = base64_decode($encodedToken);

        if (!$token) {
            return redirect()->route('login')->with('error', 'Malformed session token.');
        }

        $personalAccessToken = PersonalAccessToken::findToken($token);

        if (!$personalAccessToken || !$user = $personalAccessToken->tokenable) {
            return redirect()->route('login')->with('error', 'Invalid or expired session token.');
        }

        $students = Student::where(function ($query) use ($user) {
            $query->where('guardian_email', $user->email)
                  ->orWhere('user_id', $user->id);
        })
        ->where('school_id', $user->school_id)
        ->where('status', 'active')
        ->get();
        
        if ($students->isEmpty()) {
            return redirect()->route('login')->with('error', 'No active student records found for this account.');
        }
        
        Auth::login($user);
        $request->session()->regenerate();
        
        $childrenIds = $students->pluck('id')->toArray();
        Session::put('children_ids', $childrenIds);
        Session::put('active_student_id', $childrenIds[0]);

        return redirect($redirectTo);
    }
}