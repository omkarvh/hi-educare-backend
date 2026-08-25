<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Resolves the child a parent-app request is about, and proves the caller is
 * entitled to it.
 *
 * WHY THIS EXISTS
 * ---------------
 * Every parent endpoint takes `student_id` from the request body. `role.parent`
 * middleware only checks `user_type`, and the `SchoolScope` global scope only
 * narrows to the caller's school — so nothing stops one parent passing another
 * family's child id and reading their data. Several controllers already guarded
 * against this by hand (Fee, Exam, PTM, OSM…), several did not, and the ones that
 * did had copy-pasted the same query four times.
 *
 * Use this trait instead of `Student::findOrFail($request->student_id)`. Always.
 *
 * The rule mirrors ChildrenController::index, which is what populates the child
 * switcher: a student "belongs to" the caller when any of the three contact
 * columns matches their account email.
 */
trait AuthorizesParentStudent
{
    /**
     * The requested child, or a 403.
     *
     * @param  array<int, string>  $with  Relations to eager-load.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    protected function authorizeStudent(Request $request, array $with = []): Student
    {
        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        $query = Student::query();

        if ($with !== []) {
            $query->with($with);
        }

        $student = $query
            ->where('id', $studentId)
            // Belt and braces: SchoolScope already applies this, but an explicit
            // predicate means the guard still holds if the scope is ever bypassed
            // with withoutGlobalScopes().
            ->where('school_id', $user->school_id)
            ->where(function ($q) use ($user) {
                $q->where('guardian_email', $user->email)
                    ->orWhere('parent_email', $user->email)
                    ->orWhere('student_email', $user->email);
            })
            ->first();

        // Deliberately the same message and status whether the child does not
        // exist or belongs to someone else — distinguishing them would let a
        // caller enumerate which student ids are real.
        abort_unless($student !== null, 403, 'Unauthorized or student not found.');

        return $student;
    }
}
