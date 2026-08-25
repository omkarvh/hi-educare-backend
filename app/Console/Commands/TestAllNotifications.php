<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\FeeDeposit;
use App\Models\ReportCardSetup;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\StudentBehaviorRecord;
use App\Models\StudentAttendance;
use App\Models\AdmissionEnquiry;
use App\Models\LeaveRequest;
use App\Models\SchoolNotificationSetting;
use App\Models\NotificationType;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Config;

// The Notifications we want to trigger
use App\Notifications\LoginCredentialNotification;
use App\Notifications\FeeSubmissionNotification;
use App\Notifications\ExamResultPublishedNotification;
use App\Notifications\HomeworkAssignedNotification;
use App\Notifications\NewNoticeNotification;
use App\Notifications\BehaviourIncidentAssignedNotification;
use App\Notifications\StudentAttendanceNotification;
use App\Notifications\OnlineAdmissionSubmissionNotification;
use App\Notifications\AdminLeaveRequestNotification;
use App\Notifications\FeeDueNotification;

class TestAllNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:notifications {email} {--school=1}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fires all core system notifications to a specified test email address.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $testEmail = $this->argument('email');
        $schoolId = $this->option('school') ?? 1;

        $this->info("Starting comprehensive notification test for: {$testEmail}");

        $school = School::find($schoolId);

        // Fallback: If the specified school ID isn't found, just grab the first one available
        if (!$school) {
            $school = School::first();
            if (!$school) {
                $this->error("CRITICAL: No schools found in the database. Cannot run tests.");
                return Command::FAILURE;
            }
            $this->warn("School ID {$schoolId} not found. Defaulting to first available school: {$school->name} (ID: {$school->id})");
            $schoolId = $school->id;
        } else {
            $this->info("Target School: {$school->name} (ID: {$school->id})");
        }

        // FORCE SYNCHRONOUS EXECUTION for this command
        // This is critical because our mock objects (like $enquiry or $record) 
        // don't exist in the database, so the background queue worker would throw ModelNotFoundExceptions and skip them.
        $this->warn("Forcing synchronous execution (bypassing queues) to ensure immediate delivery.");
        Config::set('queue.default', 'sync');

        // Force enable school email briefly for testing purposes if it's off
        $originalMailEnabled = $school->mail_enabled;
        $school->mail_enabled = true;
        // Don't save it, just hold it in memory for the traits

        // 1. Setup a Test Target (Student)
        $student = Student::where('school_id', $schoolId)->with(['currentSession.schoolClass', 'currentSession.section'])->first();
        if (!$student) {
            $this->error("No student found in School {$schoolId} to act as a mock target.");
            return Command::FAILURE;
        }

        // If the student somehow lacks a session (e.g. inactive demo student), attach a mock session so notifications don't crash
        if (!$student->currentSession) {
            $mockSession = new \stdClass();
            $mockClass = new \stdClass();
            $mockClass->name = 'Mock Class';
            $mockSection = new \stdClass();
            $mockSection->name = 'Mock Section';
            $mockSession->schoolClass = $mockClass;
            $mockSession->section = $mockSection;
            $student->setRelation('currentSession', collect([$mockSession])->first()); // Cheat the collection/model access
            // A more robust way:
            $student->setAttribute('currentSession', (object)[
                'schoolClass' => (object)['name' => 'Demo Class'],
                'section' => (object)['name' => 'A']
            ]);
        }

        $this->info("Using Student: {$student->first_name} {$student->last_name} (ID: {$student->id}) as the mock target.");

        // Temporarily override the student's emails in memory so the "Wise Fallback" picks the test email
        $student->student_email = $testEmail;
        $student->guardian_email = $testEmail;
        $student->parent_email = $testEmail;

        $types = [
            'login_credential',
            'fee_submission',
            'exam_result',
            'homework_assigned',
            'new_notice',
            'behaviour_incident',
            'student_attendance',
            'online_admission_submit',
            'admin_leave_request',
            'fee_reminder_due',
            'ptm_scheduled',
            'lesson_plan_reminder',
            'lead_application_request'
        ];
        foreach ($types as $typeName) {
            $type = NotificationType::where('name', $typeName)->first();
            if ($type) {
                SchoolNotificationSetting::updateOrCreate(
                    ['school_id' => $schoolId, 'notification_type_id' => $type->id],
                    ['send_email' => true, 'send_sms' => false, 'send_whatsapp' => false]
                );
            }
        }

        $failed = 0;
        $success = 0;
        $totalTests = 10;

        // --- 1. LOGIN CREDENTIAL NOTIFICATION ---
        $this->info("\n[1/5] Testing LoginCredentialNotification...");
        try {
            $credentials = [
                'student' => ['username' => 'test_student', 'password' => 'password123'],
                'parent' => ['username' => 'test_parent', 'password' => 'password123']
            ];
            $student->notify(new LoginCredentialNotification($student, $credentials));
            $this->line("<info>✓</info> Dispatched successfully.");
            $success++;
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 2. FEE SUBMISSION NOTIFICATION ---
        $this->info("\n[2/5] Testing FeeSubmissionNotification...");
        try {
            $feeDeposit = FeeDeposit::where('school_id', $schoolId)->first();
            if ($feeDeposit) {
                // Attach our mock student to the fee deposit in memory
                $feeDeposit->setRelation('studentFee', (object)['student' => $student]);
                $feeDeposit->setRelation('school', $school);

                // Note: FeeSubmission typically notifies the 'notifiable' directly (usually the User).
                // But let's notify the student model directly to utilize the Wise Fallback.
                Notification::send($student, new FeeSubmissionNotification($feeDeposit));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                $this->warn("⚠ Skipped: No FeeDeposit records found in database to mock.");
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 3. EXAM RESULT PUBLISHED NOTIFICATION ---
        $this->info("\n[3/5] Testing ExamResultPublishedNotification...");
        try {
            $reportCard = ReportCardSetup::where('school_id', $schoolId)->first();
            if ($reportCard) {
                // ExamResultPublishedNotification expects ($student, $reportCardSetup)
                $student->notify(new ExamResultPublishedNotification($student, $reportCard));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                $this->warn("⚠ Skipped: No ReportCardSetup records found in database to mock.");
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 4. HOMEWORK ASSIGNED NOTIFICATION ---
        $this->info("\n[4/5] Testing HomeworkAssignedNotification...");
        try {
            $homework = Homework::where('school_id', $schoolId)->first();
            if ($homework) {
                $homework->setRelation('school', $school);
                $student->notify(new HomeworkAssignedNotification($homework, $student));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                $this->warn("⚠ Skipped: No Homework records found in database to mock.");
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 5. NEW NOTICE NOTIFICATION ---
        $this->info("\n[5/{$totalTests}] Testing NewNoticeNotification...");
        try {
            $notice = Notice::where('school_id', $schoolId)->first();
            if ($notice) {
                $student->notify(new NewNoticeNotification($notice, clone $school));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                $this->warn("⚠ Skipped: No Notice records found.");
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 6. BEHAVIOUR INCIDENT NOTIFICATION ---
        $this->info("\n[6/{$totalTests}] Testing BehaviourIncidentAssignedNotification...");
        try {
            $record = StudentBehaviorRecord::where('school_id', $schoolId)->first();
            if ($record) {
                $student->notify(new BehaviourIncidentAssignedNotification($record));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                // If missing, use a transaction to safely mock it into the DB and roll it back after sending
                \Illuminate\Support\Facades\DB::transaction(function () use ($schoolId, $student, $school, &$success) {
                    $mockStaffId = \App\Models\Staff::first()->id ?? 1;
                    $record = new StudentBehaviorRecord([
                        'school_id' => $schoolId,
                        'student_id' => $student->id,
                        'staff_id' => $mockStaffId,
                        'incident_title' => "Disruptive Behavior (Test)",
                        'description' => "This is an automated test behaviour incident.",
                        'incident_date' => now(),
                        'points' => -5
                    ]);
                    $record->save();

                    $student->notify(new BehaviourIncidentAssignedNotification($record));
                    $this->line("<info>✓</info> Dispatched successfully.");
                    $success++;

                    // Rollback immediately to prevent database pollution
                    \Illuminate\Support\Facades\DB::rollBack();
                });
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 7. STUDENT ATTENDANCE (ABSENT) NOTIFICATION ---
        $this->info("\n[7/{$totalTests}] Testing StudentAttendanceNotification (Absent)...");
        try {
            $attendance = StudentAttendance::where('student_id', $student->id)->first();
            if ($attendance) {
                $student->notify(new StudentAttendanceNotification($attendance));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;
            } else {
                \Illuminate\Support\Facades\DB::transaction(function () use ($student, &$success) {
                    $attendance = new StudentAttendance([
                        'student_id' => $student->id,
                        'status' => 'absent',
                        'attendance_date' => now()->format('Y-m-d'),
                        'reason' => "Test absent logic"
                    ]);
                    $attendance->save();

                    $student->notify(new StudentAttendanceNotification($attendance));
                    $this->line("<info>✓</info> Dispatched successfully.");
                    $success++;

                    \Illuminate\Support\Facades\DB::rollBack();
                });
            }
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 8. ONLINE ADMISSION SUBMISSION NOTIFICATION ---
        $this->info("\n[8/{$totalTests}] Testing OnlineAdmissionSubmissionNotification...");
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($schoolId, $testEmail, &$success) {
                $enquiry = new AdmissionEnquiry([
                    'first_name' => "Jane",
                    'last_name' => "Doe (Test)",
                    'student_name' => "Jane Doe (Test)",
                    'email' => $testEmail,
                    'phone' => "1234567890",
                    'status' => "pending",
                    'school_id' => $schoolId
                ]);
                $enquiry->save();

                Notification::route('mail', $testEmail)
                    ->notify(new OnlineAdmissionSubmissionNotification($enquiry));
                $this->line("<info>✓</info> Dispatched successfully.");
                $success++;

                \Illuminate\Support\Facades\DB::rollBack();
            });
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage() . " in " . basename($e->getFile()) . ":" . $e->getLine());
            $failed++;
        }

        // --- 9. ADMIN LEAVE REQUEST NOTIFICATION ---
        $this->info("\n[9/{$totalTests}] Testing AdminLeaveRequestNotification...");
        try {
            $leave = LeaveRequest::where('school_id', $schoolId)->with('staff.user')->first();
            if (!$leave) {
                $mockStaff = \App\Models\Staff::make(['first_name' => 'Demo', 'last_name' => 'Staff']);
                $mockUser = User::make(['name' => 'Demo Staff']);
                $mockStaff->setRelation('user', $mockUser);

                $leave = LeaveRequest::make([
                    'school_id' => $schoolId,
                    'reason' => 'Test admin notification',
                    'start_date' => now(),
                    'end_date' => now()->addDays(2)
                ]);
                $leave->setAttribute('id', 9999);
                $leave->setRelation('school', $school);
                $leave->setRelation('staff', $mockStaff);
            }
            // By passing a dummy User instance instead of anonymous, we satisfy Laravel's tracking
            $mockTargetUser = User::make(['email' => $testEmail, 'id' => 9999]);
            $mockTargetUser->notify(new AdminLeaveRequestNotification($leave));
            $this->line("<info>✓</info> Dispatched successfully.");
            $success++;
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage());
            $failed++;
        }

        // --- 10. FEE DUE REMINDER NOTIFICATION ---
        $this->info("\n[10/{$totalTests}] Testing FeeDueNotification...");
        try {
            $student->notify(new FeeDueNotification($student, 1500.00, clone $school));
            $this->line("<info>✓</info> Dispatched successfully.");
            $success++;
        } catch (\Exception $e) {
            $this->error("✗ Failed: " . $e->getMessage());
            $failed++;
        }

        $this->info("\n========================================");
        $this->info("TEST COMPLETE");
        $this->info("========================================");
        $this->line("Successfully Dispatched: <info>{$success}</info>");
        if ($failed > 0) {
            $this->line("Failed Dipsatches: <error>{$failed}</error>");
        }

        $this->comment("Please check the queue worker logs and the target inbox ({$testEmail}) to verify delivery.");
        $this->comment("If using a queue, run:  php artisan queue:work --once  (multiple times)");

        return Command::SUCCESS;
    }
}
