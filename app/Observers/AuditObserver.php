<?php

namespace App\Observers;

use OwenIt\Auditing\Models\Audit;
use App\Models\School;
use App\Models\Student;
use App\Models\Homework;
use App\Models\FeeDeposit;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use App\Notifications\AdminActivityLog;
use App\Notifications\ParentHomeworkNotification;
use App\Notifications\AdminLeaveRequestNotification;

class AuditObserver
{
    public function creating(Audit $audit): void
    {
        if (auth()->check() && auth()->user()->school_id) {
            $audit->school_id = auth()->user()->school_id;
        }
    }

    public function created(Audit $audit): void
    {
        if (!$audit->auditable) {
            return;
        }

        // =========================================================================
        // ROUTER: Decide which notification to send based on the event
        // =========================================================================

        switch ($audit->auditable_type) {

            // --- PARENT NOTIFICATIONS ---

            case FeeDeposit::class:
                // Redundant: Handled by FeeDepositObserver
                break;

            case Homework::class:
                $this->notifyParentsOfHomework($audit);
                break;

            // --- ADMIN NOTIFICATIONS ---

            case LeaveRequest::class:
                $this->notifyAdminOfLeaveRequest($audit);
                break;
        }

        // =========================================================================
        // TELEGRAM DISPATCHER (Completely independent, fail-safe)
        // =========================================================================
        $this->dispatchTelegramAlert($audit);
    }

    // --- Private Helper Methods for each notification type ---

    private function notifyParentsOfHomework(Audit $audit): void
    {
        try {
            /** @var Homework $homework */
            $homework = $audit->auditable;

            // Section ids outlive the year they were created in. Without a session
            // filter this fanned homework out to every cohort that ever sat in the
            // section — including families who left years ago. Roster-scoped to the
            // school's current session, so a recorded exit stops the pushes too.
            $currentSessionId = \App\Models\AcademicSession::where('school_id', $homework->school_id)
                ->where('is_current', true)
                ->value('id');

            if (! $currentSessionId) {
                return;
            }

            $students = Student::whereOnRoster($currentSessionId)
                ->whereHas('sessions', function ($query) use ($homework, $currentSessionId) {
                    $query->where('school_class_id', $homework->school_class_id)
                        ->where('section_id', $homework->section_id)
                        ->where('academic_session_id', $currentSessionId);
                })->with('parent.user')->get();

            $parentUsers = $students->pluck('parent.user')->filter()->unique('id');

            if ($parentUsers->isNotEmpty()) {
                Notification::send($parentUsers, new ParentHomeworkNotification($homework));
            }
        } catch (\Throwable $e) {
            // Homework fans out to every parent in the section; a dead SMTP host
            // would otherwise log one stack trace per parent.
            if (!\App\Support\MailHealth::recordThrowable($e)) {
                Log::error("AuditObserver Homework Notification Failed: " . $e->getMessage());
            }
        }
    }

    private function notifyAdminOfLeaveRequest(Audit $audit): void
    {
        try {
            /** @var LeaveRequest $leaveRequest */
            $leaveRequest = $audit->auditable;

            $admins = User::where('school_id', $leaveRequest->school_id)
                ->permission('hr.leave.approve')
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new AdminLeaveRequestNotification($leaveRequest));
            }
        } catch (\Throwable $e) {
            if (!\App\Support\MailHealth::recordThrowable($e)) {
                Log::error("AuditObserver Leave Notification Failed: " . $e->getMessage());
            }
        }
    }

    private function notifyAdminWithActivityLog(Audit $audit): void
    {
        $school = School::find($audit->school_id);
        if ($school) {
            Notification::send($school, new AdminActivityLog($audit));
        }
    }

    /**
     * Dispatch Telegram alerts based on audit event type.
     * Completely fail-safe — never throws exceptions.
     */
    private function dispatchTelegramAlert(Audit $audit): void
    {
        try {
            if (!$audit->school_id || $audit->event !== 'created') {
                return;
            }

            $school = School::find($audit->school_id);
            if (!$school || !$school->telegram_enabled) {
                return;
            }

            $message = $this->buildTelegramMessage($audit, $school);
            if ($message) {
                app(TelegramService::class)->sendToSchool($school, $message);
            }
        } catch (\Throwable $e) {
            Log::error("AuditObserver Telegram Failed: " . $e->getMessage());
        }
    }

    /**
     * Build a human-readable Telegram message for the audit event.
     */
    private function buildTelegramMessage(Audit $audit, School $school): ?string
    {
        $userName = $audit->user->name ?? 'System';

        switch ($audit->auditable_type) {
            case Student::class:
                $student = $audit->auditable;
                if (!$student) return null;
                $className = $student->currentSession?->schoolClass?->name ?? '';
                return "🎓 <b>New Admission</b>\n\n"
                    . "👤 <b>Student:</b> {$student->first_name} {$student->last_name}\n"
                    . "🔢 <b>Admission #:</b> {$student->admission_no}\n"
                    . ($className ? "📚 <b>Class:</b> {$className}\n" : '')
                    . "👨‍💼 <b>By:</b> {$userName}\n"
                    . "🕐 <b>Time:</b> " . now()->format('h:i A');

            case LeaveRequest::class:
                $leave = $audit->auditable;
                if (!$leave) return null;
                $staffName = $leave->user->name ?? 'Unknown';
                return "📋 <b>Leave Request</b>\n\n"
                    . "👤 <b>Staff:</b> {$staffName}\n"
                    . "📅 <b>From:</b> " . ($leave->from_date ?? 'N/A') . "\n"
                    . "📅 <b>To:</b> " . ($leave->to_date ?? 'N/A') . "\n"
                    . "📝 <b>Reason:</b> " . \Illuminate\Support\Str::limit($leave->reason ?? 'N/A', 100);

            case Homework::class:
                $homework = $audit->auditable;
                if (!$homework) return null;
                return "📝 <b>Homework Assigned</b>\n\n"
                    . "📚 <b>Class:</b> " . ($homework->schoolClass->name ?? '') . "\n"
                    . "📖 <b>Subject:</b> " . ($homework->subject->name ?? '') . "\n"
                    . "📌 <b>Title:</b> {$homework->title}\n"
                    . "📅 <b>Due:</b> " . ($homework->submission_date ?? 'N/A') . "\n"
                    . "👨‍💼 <b>By:</b> {$userName}";

            default:
                return null;
        }
    }
}

