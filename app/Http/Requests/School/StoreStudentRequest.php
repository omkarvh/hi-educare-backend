<?php

namespace App\Http\Requests\School;

use App\Models\School;
use App\Services\Student\AdmissionFieldChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Admission-form validation, extracted from StudentController@store.
 *
 * The uniqueness rules delegate to AdmissionFieldChecker — the same class the
 * live inline check calls — so a field the form painted green cannot then be
 * rejected here. Everything else is the original rule set, unchanged.
 *
 * Authorisation deliberately mirrors the route: `students.store` carries no
 * permission middleware of its own, so this must not invent one, or roles that
 * can admit today would stop being able to.
 *
 * @see \App\Services\Student\AdmissionFieldChecker
 * @see \App\Http\Controllers\School\Student\StudentFieldCheckController
 */
class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && Auth::user()->school_id !== null;
    }

    public function school(): School
    {
        return Auth::user()->school;
    }

    private function checker(): AdmissionFieldChecker
    {
        return app(AdmissionFieldChecker::class);
    }

    /** Apply a checker verdict as a validation failure. */
    private function guard(\Closure $fail, \App\Services\Student\FieldCheckResult $result): void
    {
        if ($result->blocks()) {
            $fail($result->message);
        }
    }

    public function rules(): array
    {
        $school = $this->school();

        return [
            'admission_no' => [
                'required', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($school) {
                    $this->guard($fail, $this->checker()->admissionNo(
                        $school,
                        $value,
                        null,
                        $this->input('student_email'),
                    ));
                },
            ],
            'roll_no' => 'required|string|max:255',
            'admission_date' => 'nullable|date',
            'biometric_id' => [
                'nullable', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($school) {
                    $this->guard($fail, $this->checker()->biometricId($school, $value));
                },
            ],
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'student_email' => [
                'nullable', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($school) {
                    $this->guard($fail, $this->checker()->studentEmail($school, $value));
                },
            ],
            'gender' => 'required|string',
            'date_of_birth' => 'required|date',
            'place_of_birth' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
            'parent_type' => 'required|in:new,existing',
            'father_name' => 'required_if:parent_type,new|nullable|string|max:255',
            'father_middle_name' => 'nullable|string|max:255',
            'father_phone' => [
                'required_if:parent_type,new', 'nullable', 'string', 'max:255',
                function ($attribute, $value, $fail) use ($school) {
                    if ($this->input('parent_type') !== 'new') {
                        return;
                    }
                    // Only the cross-school login collision blocks here; an
                    // existing parent in THIS school is the sibling case and the
                    // service links to it rather than failing.
                    $this->guard($fail, $this->checker()->parentPhone(
                        $school,
                        $value,
                        $this->input('parent_email'),
                    ));
                },
            ],
            'father_qualification' => 'nullable|string|max:255',
            'father_annual_income' => 'nullable|string|max:255',
            'father_aadhaar' => 'nullable|string|max:20',
            'father_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
            'mother_middle_name' => 'nullable|string|max:255',
            'mother_qualification' => 'nullable|string|max:255',
            'mother_aadhaar' => 'nullable|string|max:20',
            'mother_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
            'existing_parent_id' => 'required_if:parent_type,existing|exists:users,id',
            'student_category_id' => ['nullable', Rule::exists('student_categories', 'id')->where('school_id', $school->id)],
            'student_house_id' => ['nullable', Rule::exists('student_houses', 'id')->where('school_id', $school->id)],
            'religion' => 'nullable|string|max:255',
            'caste' => 'nullable|string|max:255',
            'sub_caste' => 'nullable|string|max:255',
            'is_bpl' => 'nullable|boolean',
            'is_rte' => 'nullable|boolean',
            'mother_tongue' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:255',
            'height' => 'nullable|string|max:255',
            'weight' => 'nullable|string|max:255',
            'medical_history' => 'nullable|string',
            'bank_account_no' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'ifsc_code' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:255',
            'previous_school_details' => 'nullable|string',
            'opening_due_balance' => 'nullable|numeric|min:0',
            'pen_number' => 'nullable|string|max:255',
            'parent_email' => [
                'nullable', 'email', 'max:255',
                function ($attribute, $value, $fail) use ($school) {
                    $this->guard($fail, $this->checker()->parentEmail(
                        $school,
                        $value,
                        (string) $this->input('parent_type', 'new'),
                    ));
                },
            ],
        ];
    }
}
