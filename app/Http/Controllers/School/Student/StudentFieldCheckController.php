<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Student\AdmissionFieldChecker;
use App\Services\Student\FieldCheckResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Live inline validation for the admission form — one endpoint, one shape.
 *
 * Everything it knows comes from AdmissionFieldChecker, which is also what
 * StoreStudentRequest validates with, so "green here" and "accepted on submit"
 * cannot drift apart.
 *
 * Gating mirrors `students.store` exactly (school middleware, no extra
 * permission). Making this stricter than the form it serves would break the
 * admission screen for roles that can currently admit.
 *
 * @see backend-web/docs/admission-form-live-validation-plan.md §2.2
 */
class StudentFieldCheckController extends Controller
{
    /** Fields this endpoint will answer for. Anything else is rejected. */
    private const FIELDS = [
        'admission_no',
        'roll_no',
        'biometric_id',
        'student_email',
        'parent_email',
        'parent_phone',
        'duplicate_student',
    ];

    public function check(Request $request, AdmissionFieldChecker $checker): JsonResponse
    {
        $field = (string) $request->query('field', '');

        if (!in_array($field, self::FIELDS, true)) {
            return response()->json(['field' => $field, 'status' => 'ok', 'message' => null], 422);
        }

        $school = Auth::user()->school;
        $value = $request->query('value');

        // On edit the record being changed must not flag itself. Resolved through
        // the school-scoped query so one tenant can never probe another's ids.
        $ignore = null;
        if ($ignoreId = $request->query('ignore_student_id')) {
            $ignore = Student::where('school_id', $school->id)->find($ignoreId);
        }

        $result = match ($field) {
            'admission_no' => $checker->admissionNo(
                $school,
                $value,
                $ignore,
                $request->query('student_email'),
            ),
            'roll_no' => $checker->rollNo(
                $school,
                $value,
                $request->query('class_id') ? (int) $request->query('class_id') : null,
                $request->query('section_id') ? (int) $request->query('section_id') : null,
                $ignore,
            ),
            'biometric_id'  => $checker->biometricId($school, $value, $ignore),
            'student_email' => $checker->studentEmail($school, $value, $ignore),
            'parent_email'  => $checker->parentEmail(
                $school,
                $value,
                (string) $request->query('parent_type', 'new'),
            ),
            'parent_phone' => $checker->parentPhone(
                $school,
                $value,
                $request->query('parent_email'),
                $request->query('derives_login', '1') === '1',
            ),
            'duplicate_student' => $checker->duplicateStudent(
                $school,
                $request->query('first_name'),
                $request->query('last_name'),
                $request->query('date_of_birth'),
                $ignore,
            ),
            default => FieldCheckResult::ok(),
        };

        return response()->json(['field' => $field] + $result->toArray());
    }
}
