<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use App\Http\Resources\StudentResource; // We will create this

class ChildrenController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Find all active students associated with the logged-in parent's account
        $students = Student::where(function ($query) use ($user) {
            $query->where('guardian_email', $user->email)
                  ->orWhere('parent_email', $user->email)
                  ->orWhere('student_email', $user->email);
        })
        ->where('school_id', $user->school_id)
        ->where('status', 'active')
        ->get();

        // If the logged-in user is a student, add their own profile to the list if not already present
        if ($user->user_type === 'student') {
            $studentAsUser = Student::where('user_id', $user->id)->first();
            if ($studentAsUser && !$students->contains('id', $studentAsUser->id)) {
                $students->push($studentAsUser);
            }
        }

        return StudentResource::collection($students);
    }
}