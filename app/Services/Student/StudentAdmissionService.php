<?php

namespace App\Services\Student;

use App\Models\CustomFieldValue;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Academic\AcademicYearService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * The single, canonical student-admission path.
 *
 * Extracted verbatim from StudentController@store so that BOTH the normal
 * "Admit Student" form AND the Lead Management conversion bridge create a
 * student through exactly the same logic (plan-limit guard, parent/student
 * User creation, StudentSession enrolment, admission-no counter sync, fee
 * posting, custom-field writes). Callers keep ownership of validation and
 * of the post-commit notification, mirroring the original controller.
 *
 * @see \App\Http\Controllers\School\Student\StudentController::store()
 * @see \App\Http\Controllers\School\Lead\LeadConversionController::convert()
 */
class StudentAdmissionService
{
    /**
     * The scalar attributes copied straight from the input onto the student.
     * (Same list the controller previously fed to $request->only().)
     */
    private const STUDENT_ATTRIBUTES = [
        'admission_no', 'roll_no', 'admission_date', 'biometric_id',
        'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth',
        'place_of_birth', 'nationality', 'student_category_id', 'student_house_id',
        'religion', 'caste', 'sub_caste', 'mother_tongue', 'blood_group',
        'height', 'weight', 'medical_history', 'bank_account_no', 'bank_name',
        'ifsc_code', 'emergency_contact_name', 'emergency_contact_phone',
        'national_id_number', 'pen_number', 'father_name', 'father_middle_name',
        'father_phone', 'father_occupation', 'father_qualification',
        'father_annual_income', 'father_aadhaar', 'mother_name', 'mother_middle_name',
        'mother_phone', 'mother_occupation', 'mother_qualification', 'mother_aadhaar',
        'parent_email', 'guardian_is', 'guardian_name', 'guardian_relation',
        'guardian_phone', 'guardian_occupation', 'guardian_address', 'current_address',
        'permanent_address', 'previous_school_details', 'opening_due_balance',
        'student_phone', 'student_email',
    ];

    /**
     * Admit a student in one transaction and return the record + any
     * auto-generated login credentials (for the caller to notify on).
     *
     * $data mirrors the admission form's payload (scalars + UploadedFile
     * instances under `photo`/`father_photo`/`mother_photo`, plus optional
     * `fee_group_ids[]` and `custom_fields[]`).
     *
     * Supported $opts:
     *   - academic_session_id : int  — enrol into this session (default: current)
     *   - within : callable(Student): void — runs inside the same transaction
     *              after the student is created (e.g. lead write-back), so the
     *              whole conversion is atomic.
     *
     * @return array{credentials: array, student: Student, linked_parent: ?User}
     */
    public function admit(School $school, array $data, array $opts = []): array
    {
        $plan = $school->plan;

        return DB::transaction(function () use ($school, $plan, $data, $opts) {

            // Plan limit check inside the transaction with lockForUpdate()
            // prevents a race where two concurrent admissions both pass.
            if ($plan) {
                $currentStudentCount = Student::where('status', 'active')
                    ->where('school_id', $school->id)
                    ->lockForUpdate()
                    ->count();
                if ($currentStudentCount >= $plan->max_students) {
                    throw new \Exception('Plan Limit Reached! You cannot admit new students.');
                }
            }

            $studentData = array_intersect_key($data, array_flip(self::STUDENT_ATTRIBUTES));

            // Boolean checkbox fields (unchecked = not sent)
            $studentData['is_bpl'] = filter_var($data['is_bpl'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $studentData['is_rte'] = filter_var($data['is_rte'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $tempCredentials = [];
            $linkedExistingParent = null;
            $parentType = $data['parent_type'] ?? 'new';

            if ($parentType === 'existing') {
                // School-scoped lookup for isolation + clearer feedback.
                $parentUser = User::where('id', $data['existing_parent_id'] ?? null)
                    ->where('school_id', $school->id)
                    ->first();

                if (!$parentUser) {
                    throw new \Exception('Selected parent account is invalid or belongs to another school.');
                }
                $existingStudent = Student::where('guardian_email', $parentUser->email)->where('school_id', $school->id)->first();
                if ($existingStudent) {
                    $studentData['father_name'] = $existingStudent->father_name;
                    $studentData['father_middle_name'] = $existingStudent->father_middle_name;
                    $studentData['father_phone'] = $existingStudent->father_phone;
                    $studentData['father_occupation'] = $existingStudent->father_occupation;
                    $studentData['father_qualification'] = $existingStudent->father_qualification;
                    $studentData['father_annual_income'] = $existingStudent->father_annual_income;
                    $studentData['father_aadhaar'] = $existingStudent->father_aadhaar;
                    $studentData['father_photo'] = $existingStudent->father_photo;
                    $studentData['mother_name'] = $existingStudent->mother_name;
                    $studentData['mother_middle_name'] = $existingStudent->mother_middle_name;
                    $studentData['mother_phone'] = $existingStudent->mother_phone;
                    $studentData['mother_occupation'] = $existingStudent->mother_occupation;
                    $studentData['mother_qualification'] = $existingStudent->mother_qualification;
                    $studentData['mother_aadhaar'] = $existingStudent->mother_aadhaar;
                    $studentData['mother_photo'] = $existingStudent->mother_photo;
                    $studentData['parent_email'] = $existingStudent->parent_email;
                    $studentData['guardian_address'] = $existingStudent->guardian_address;
                } else {
                    $studentData['father_name'] = $parentUser->name;
                    $studentData['father_phone'] = preg_replace('/[^0-9]/', '', $parentUser->email);
                }
            } else {
                $fatherPhone = $data['father_phone'] ?? '';
                $parentUsername = !empty($data['parent_email']) ? $data['parent_email'] : 'P' . preg_replace('/[^0-9]/', '', $fatherPhone);
                $parentUser = User::where('email', $parentUsername)->where('school_id', $school->id)->first();

                if ($parentUser) {
                    // A parent already in THIS school is the sibling case, and
                    // reusing the account is right — but it used to happen in
                    // total silence, so the admin believed a new login had been
                    // created. Hand it back for the caller to report.
                    $linkedExistingParent = $parentUser;
                } else {
                    // users.email is unique across the WHOLE platform while the
                    // lookup above is school-scoped, so a parent belonging to
                    // another school lands here and User::create dies as a raw
                    // 1062. Fail with something the admin can act on instead —
                    // and never link across tenants.
                    $takenElsewhere = User::withoutGlobalScopes()
                        ->where('email', $parentUsername)
                        ->exists();

                    if ($takenElsewhere) {
                        throw new \Exception(
                            'A parent login "' . $parentUsername . '" already exists on the platform. '
                            . 'Enter a different Parent Account Login Email for this admission.'
                        );
                    }

                    $cleanedPhone = preg_replace('/[^0-9]/', '', $fatherPhone);
                    $password = !empty($cleanedPhone) ? $cleanedPhone : strtoupper(Str::random(6));

                    $parentUser = User::create([
                        'school_id' => $school->id,
                        'name'      => $data['father_name'] ?? null,
                        'email'     => $parentUsername,
                        'password'  => Hash::make($password),
                        'user_type' => 'parent',
                    ]);
                    $tempCredentials['parent'] = ['username' => $parentUsername, 'password' => $password];
                }
            }

            $studentData['guardian_email'] = $parentUser->email;
            if (($data['guardian_is'] ?? null) === 'father') {
                $studentData['guardian_name'] = $studentData['father_name'] ?? null;
                $studentData['guardian_phone'] = $studentData['father_phone'] ?? null;
                $studentData['guardian_occupation'] = $studentData['father_occupation'] ?? null;
                $studentData['guardian_relation'] = 'Father';
            }

            $admissionNo = $data['admission_no'] ?? '';
            $studentUsername = !empty($data['student_email']) ? $data['student_email'] : 'S' . $admissionNo;

            $dobStr = Carbon::parse($data['date_of_birth'])->format('dmY');
            $studentPassword = $admissionNo . $dobStr;

            $studentUser = User::create([
                'school_id' => $school->id,
                'name'      => trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')),
                'email'     => $studentUsername,
                'password'  => Hash::make($studentPassword),
                'user_type' => 'student',
            ]);
            $studentData['user_id'] = $studentUser->id;
            $tempCredentials['student'] = ['username' => $studentUsername, 'password' => $studentPassword];

            if (($data['photo'] ?? null) instanceof UploadedFile) {
                $studentData['photo'] = $data['photo']->store('student_photos', 'public');
            }
            if (($data['father_photo'] ?? null) instanceof UploadedFile) {
                $studentData['father_photo'] = $data['father_photo']->store('parent_photos', 'public');
            }
            if (($data['mother_photo'] ?? null) instanceof UploadedFile) {
                $studentData['mother_photo'] = $data['mother_photo']->store('parent_photos', 'public');
            }

            $studentData['school_id'] = $school->id;

            $student = Student::create($studentData);

            // Advance next_number past the saved number so Auto/manual entry
            // never collides on the next admission.
            $this->syncAdmissionCounter($school, $student->admission_no);

            $sessionId = $opts['academic_session_id']
                ?? app(AcademicYearService::class)->current()->id;

            // Idempotent under the student_session unique constraint.
            StudentSession::updateOrCreate(
                ['student_id' => $student->id, 'academic_session_id' => $sessionId],
                ['school_class_id' => $data['school_class_id'] ?? null, 'section_id' => $data['section_id'] ?? null]
            );

            if (!empty($data['fee_group_ids']) && is_array($data['fee_group_ids'])) {
                foreach ($data['fee_group_ids'] as $feeGroupId) {
                    $this->assignFeeGroup($student, $feeGroupId);
                }
            }

            // Opening Due Balance
            $openingDue = (float) ($data['opening_due_balance'] ?? 0);
            if ($openingDue > 0) {
                $this->createOpeningDueBalance($student, $openingDue);
            }

            if (!empty($data['custom_fields']) && is_array($data['custom_fields'])) {
                foreach ($data['custom_fields'] as $fieldId => $value) {
                    $row = [
                        'custom_field_id' => $fieldId,
                        'record_type'     => CustomFieldValue::TYPE_STUDENT,
                        'record_id'       => $student->id,
                    ];

                    if ($value instanceof UploadedFile) {
                        CustomFieldValue::create($row + ['value' => \App\Support\Media::store($value, 'custom_fields')]);
                    } elseif ($value !== null && $value !== '') {
                        CustomFieldValue::create($row + ['value' => $value]);
                    }
                }
            }

            // Atomic hook — lets the conversion bridge do its write-back inside
            // the same transaction as the student creation.
            if (!empty($opts['within']) && is_callable($opts['within'])) {
                $opts['within']($student);
            }

            return [
                'credentials'   => $tempCredentials,
                'student'       => $student,
                // Non-null when this admission was attached to a parent account
                // that already existed in the school, so the caller can say so
                // rather than leaving the admin to assume a new login was made.
                'linked_parent' => $linkedExistingParent,
            ];
        });
    }

    /**
     * Assign a fee group's schedule to a student (idempotent per student+group).
     */
    private function assignFeeGroup(Student $student, $feeGroupId): void
    {
        // School-scope the lookup to prevent cross-school access.
        $feeGroup = FeeGroup::with('feeTypes')->where('school_id', $student->school_id)->findOrFail($feeGroupId);
        $totalGroupAmount = $feeGroup->feeTypes->sum('pivot.amount');

        // school_id must be explicit. BelongsToSchool fills it from the LOGGED-IN
        // user, and this service also runs from a queued bulk import and the lead
        // conversion bridge, where there is no authenticated user — the column is
        // NOT NULL with no default, so the insert dies as a raw SQL 1364.
        $studentFee = StudentFee::firstOrCreate(
            ['student_id' => $student->id, 'fee_group_id' => $feeGroupId],
            [
                'school_id' => $student->school_id,
                'total_amount' => $totalGroupAmount,
                'due_amount' => $totalGroupAmount,
                'status' => 'unpaid',
            ]
        );

        if ($studentFee->wasRecentlyCreated) {
            foreach ($feeGroup->feeTypes as $feeType) {
                StudentFeeItem::create([
                    'school_id' => $student->school_id,
                    'student_fee_id' => $studentFee->id,
                    'fee_type_id' => $feeType->id,
                    'due_date' => $feeType->pivot->due_date,
                    'amount' => $feeType->pivot->amount,
                    'due_amount' => $feeType->pivot->amount,
                    'status' => 'unpaid',
                ]);
            }
        }
    }

    /**
     * Create an "Opening Due Balance" fee record for a newly admitted student.
     */
    private function createOpeningDueBalance(Student $student, float $amount): void
    {
        $schoolId = $student->school_id;

        $feeType = FeeType::firstOrCreate(
            ['school_id' => $schoolId, 'fee_code' => 'ODB'],
            ['name' => 'Opening Due Balance', 'description' => 'Previous outstanding balance carried from prior school or session']
        );

        $feeGroup = FeeGroup::firstOrCreate(
            ['school_id' => $schoolId, 'name' => 'Opening Due Balance'],
            ['description' => 'System-generated group for opening due balances']
        );

        if (!$feeGroup->feeTypes()->where('fee_type_id', $feeType->id)->exists()) {
            $feeGroup->feeTypes()->attach($feeType->id, [
                'amount' => $amount,
                'due_date' => $student->admission_date ?? now()->toDateString(),
            ]);
        }

        $studentFee = StudentFee::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'fee_group_id' => $feeGroup->id,
            'total_amount' => $amount,
            'paid_amount' => 0,
            'due_amount' => $amount,
            'status' => 'unpaid',
        ]);

        StudentFeeItem::create([
            'school_id' => $schoolId,
            'student_fee_id' => $studentFee->id,
            'fee_type_id' => $feeType->id,
            'due_date' => $student->admission_date ?? now()->toDateString(),
            'demand_date' => $student->admission_date ?? now()->toDateString(),
            'amount' => $amount,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'due_amount' => $amount,
            'status' => 'unpaid',
        ]);
    }

    /**
     * Advance the school's admission-number counter past a saved number, so the
     * sequence stays ahead of both Auto and manual entries.
     */
    private function syncAdmissionCounter(School $school, string $savedAdmissionNo): void
    {
        if (empty($school->admission_no_config)) {
            return;
        }

        if (preg_match('/(\d+)$/', $savedAdmissionNo, $matches)) {
            $savedNumber = (int) $matches[1];
            $config = $school->admission_no_config;
            $currentNext = (int) ($config['next_number'] ?? 1);

            if ($savedNumber >= $currentNext) {
                $config['next_number'] = $savedNumber + 1;
                $school->admission_no_config = $config;
                $school->saveQuietly();
            }
        }
    }
}
