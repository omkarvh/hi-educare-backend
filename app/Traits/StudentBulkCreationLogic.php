<?php

namespace App\Traits;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait StudentBulkCreationLogic
{
    /**
     * Creates a single student record and associated data (user, session, fees).
     * This version focuses on core data for initial bulk import.
     *
     * @param array $studentData Array of essential student data from CSV row
     * @param \App->Models\School $school The current authenticated school
     * @param array $feeGroupIds Array of fee group IDs to assign (optional)
     * @return \App->Models\Student The newly created student instance
     * @throws \Exception If a unique constraint is violated or other creation error occurs
     */
    protected function createStudentRecord(array $studentData, $school, array $feeGroupIds = [])
    {
        return DB::transaction(function () use ($studentData, $school, $feeGroupIds) {
            $parentUser = null;

            // --- Parent Account Logic (Simplified) ---
            $parentName = $studentData['father_name'];
            $parentEmail = !empty($studentData['parent_email']) ? $studentData['parent_email'] : null;
            $fatherPhone = $studentData['father_phone'];

            // 1. Try to find an existing parent user by explicit parent_email
            if ($parentEmail) {
                $parentUser = User::where('email', $parentEmail)
                    ->where('school_id', $school->id)
                    ->where('user_type', 'parent')
                    ->first();
            }
            // 2. If no parent found by email (or no email provided), try by generated username from father_phone
            if (!$parentUser) {
                $generatedParentUsernameFromPhone = 'P' . preg_replace('/[^0-9]/', '', $fatherPhone);
                $parentUser = User::where('email', $generatedParentUsernameFromPhone)
                    ->where('school_id', $school->id)
                    ->where('user_type', 'parent')
                    ->first();
            }

            if (!$parentUser) {
                // If no existing parent found, create a new one
                $finalParentUsername = $parentEmail ?: ('P' . preg_replace('/[^0-9]/', '', $fatherPhone));
                $password = Str::random(8); // Auto-generate parent password

                $parentUser = User::create([
                    'school_id' => $school->id,
                    'name' => $parentName, // Use father's name as parent name
                    'email' => $finalParentUsername,
                    'password' => Hash::make($password),
                    'user_type' => 'parent',
                ]);
            }

            // Link student to this parent's email (used as login username for parent portal)
            $studentData['guardian_email'] = $parentUser->email;

            // Set basic guardian details, all derived from father's info for simplicity
            // The bulk upload template does not support 'other' guardian type, so we default to 'father'.
            $studentData['guardian_is'] = 'father';
            $studentData['guardian_name'] = $studentData['father_name'];
            $studentData['guardian_phone'] = $studentData['father_phone'];
            $studentData['guardian_relation'] = 'Father';


            // --- Student User Account Logic ---
            $studentUsername = !empty($studentData['student_email']) ? $studentData['student_email'] : ('S' . $studentData['admission_no']);
            $studentPassword = Str::random(8); // Auto-generate student password

            // Final check for existing student user (redundant but robust)
            $existingStudentUser = User::where('email', $studentUsername)
                ->where('school_id', $school->id)
                ->where('user_type', 'student')
                ->first();
            if ($existingStudentUser) {
                throw new \Exception("Student login email/username '{$studentUsername}' already exists for another student.");
            }

            $studentUser = User::create([
                'school_id' => $school->id,
                'name' => "{$studentData['first_name']} {$studentData['last_name']}",
                'email' => $studentUsername,
                'password' => Hash::make($studentPassword),
                'user_type' => 'student',
            ]);
            $studentData['user_id'] = $studentUser->id;

            // --- Create Student Model Instance ---
            // Explicitly assign all relevant fields from the processed row
            $fillableStudentData = [
                'school_id' => $school->id,
                'user_id' => $studentData['user_id'],
                'admission_no' => $studentData['admission_no'],
                'roll_no' => $studentData['roll_no'],
                'biometric_id' => $studentData['biometric_id'] ?? null,
                'first_name' => $studentData['first_name'],
                'last_name' => $studentData['last_name'],
                'gender' => $studentData['gender'],
                'date_of_birth' => $studentData['date_of_birth'],
                'student_phone' => $studentData['student_phone'] ?? null, // Now included
                'student_email' => $studentData['student_email'] ?? null,
                'student_category_id' => $studentData['student_category_id'] ?? null, // Now included
                'student_house_id' => $studentData['student_house_id'] ?? null,   // New: Student House
                'religion' => $studentData['religion'] ?? null, // Now included
                'caste' => $studentData['caste'] ?? null, // Now included
                'blood_group' => $studentData['blood_group'] ?? null, // Now included
                'national_id_number' => $studentData['national_id_number'] ?? null, // Now included

                // Parent/Guardian details
                'father_name' => $studentData['father_name'],
                'father_phone' => $studentData['father_phone'],
                'father_occupation' => $studentData['father_occupation'] ?? null, // Now included
                'mother_name' => $studentData['mother_name'] ?? null, // Now included
                'mother_phone' => $studentData['mother_phone'] ?? null, // Now included
                'mother_occupation' => $studentData['mother_occupation'] ?? null, // Now included
                'guardian_is' => $studentData['guardian_is'],
                'guardian_name' => $studentData['guardian_name'],
                'guardian_phone' => $studentData['guardian_phone'],
                'guardian_relation' => $studentData['guardian_relation'],
                'guardian_email' => $studentData['guardian_email'],
                // 'guardian_occupation' => $studentData['guardian_occupation'] ?? null, // Omitted for bulk simplicity as guardian_is is fixed to 'father'

                // Addresses
                'current_address' => $studentData['current_address'] ?? null,
                'permanent_address' => $studentData['permanent_address'] ?? null,
                'status' => 'active', // Default status
            ];

            $student = Student::create($fillableStudentData);

            // --- Student Session ---
            $currentSession = AcademicSession::where('is_current', true)
                ->where('school_id', $school->id)
                ->firstOrFail();
            StudentSession::updateOrCreate(
                ['student_id' => $student->id, 'academic_session_id' => $currentSession->id],
                [
                    'school_class_id' => $studentData['school_class_id'],
                    'section_id' => $studentData['section_id'],
                ]
            );

            // --- Fee Group Assignment ---
            foreach ($feeGroupIds as $feeGroupId) {
                $this->assignFeeGroup($student, $feeGroupId);
            }

            return $student;
        });
    }

    /**
     * Helper method to assign a fee group and its items to a student.
     */
    protected function assignFeeGroup(Student $student, $feeGroupId)
    {
        $feeGroup = FeeGroup::with('feeTypes')->where('school_id', $student->school_id)->findOrFail($feeGroupId);
        $totalGroupAmount = $feeGroup->feeTypes->sum('pivot.amount');

        $studentFee = StudentFee::firstOrCreate(
            ['student_id' => $student->id, 'fee_group_id' => $feeGroupId],
            ['school_id' => $student->school_id, 'total_amount' => $totalGroupAmount, 'paid_amount' => 0, 'discount_amount' => 0, 'due_amount' => $totalGroupAmount, 'status' => 'unpaid']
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
}
