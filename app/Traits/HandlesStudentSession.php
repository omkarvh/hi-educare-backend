<?php

namespace App\Traits;

use App\Models\Student;
use Illuminate\Support\Facades\Session;

trait HandlesStudentSession
{
    /**
     * Initialize student-related session data for parents and students.
     *
     * @param \App\Models\User $user
     * @return bool True if at least one active student record was found, false otherwise.
     */
    protected function initializeStudentSession($user): bool
    {
        if ($user->user_type !== 'parent' && $user->user_type !== 'student') {
            return true; // Not a parent/student, nothing to initialize but not a failure
        }

        // 1. Find all active students associated with this parent's/student's account.
        // For parents, we use guardian_email. For students, we use user_id.
        $students = Student::where('school_id', $user->school_id)
            ->where('status', 'active')
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                    ->orWhere('parent_email', $user->email)
                    ->orWhere('user_id', $user->id);
            })
            ->get();

        // 2. If no active students are found, we can't proceed to the portal.
        if ($students->isEmpty()) {
            return false;
        }

        // 3. Store all children IDs in the session.
        $childrenIds = $students->pluck('id')->toArray();
        Session::put('children_ids', $childrenIds);

        // 4. Set the active student ID (default to the first one).
        if (!Session::has('active_student_id') || !in_array(Session::get('active_student_id'), $childrenIds)) {
            Session::put('active_student_id', $childrenIds[0]);
        }

        return true;
    }
}
