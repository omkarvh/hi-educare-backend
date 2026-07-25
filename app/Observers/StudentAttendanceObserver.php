<?php

namespace App\Observers;

use App\Models\StudentAttendance;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Log;

class StudentAttendanceObserver
{
    /**
     * Static buffer to accumulate attendance data for batched Telegram dispatch.
     * Keyed by school_id => class_section => counts
     *
     * @var array<int, array<string, array{present: int, absent: int, late: int}>>
     */
    private static array $telegramBuffer = [];
    private static bool $shutdownRegistered = false;

    /**
     * Handle the StudentAttendance "saved" event (created or updated).
     */
    public function saved(StudentAttendance $studentAttendance): void
    {
        // 1. Only trigger if the status has changed (or on new record)
        if (!$studentAttendance->wasRecentlyCreated && !$studentAttendance->wasChanged('status')) {
            return;
        }

        // === EXISTING PARENT NOTIFICATION LOGIC (UNCHANGED) ===
        try {
            $student = $studentAttendance->student;
            if (!$student) return;

            $user = $student->parent;

            if (!$user) {
                Log::warning("Attendance Observer: No parent user found for student ID: {$student->id}");
                return;
            }

            if ($studentAttendance->status === 'Absent') {
                $user->notify(new \App\Notifications\StudentAbsentNotification($studentAttendance));
            } elseif (in_array($studentAttendance->status, ['Present', 'Late'])) {
                $user->notify(new \App\Notifications\StudentAttendanceNotification($studentAttendance));
            }

            if ($studentAttendance->wasChanged('punch_out_time') && $studentAttendance->punch_out_time) {
                $user->notify(new \App\Notifications\StudentPunchOutNotification($studentAttendance));
            }
        } catch (\Throwable $e) {
            // A dead SMTP host fails identically for every student in the class.
            // Trip the breaker on the first failure so the remaining rows in this
            // save loop skip mail entirely instead of each dialling a dead socket
            // and writing its own ERROR line.
            if (!\App\Support\MailHealth::recordThrowable($e)) {
                Log::error("Attendance Observer Notification Failed: " . $e->getMessage(), [
                    'attendance_id' => $studentAttendance->id,
                    'student_id' => $studentAttendance->student_id
                ]);
            }
        }

        // === TELEGRAM BATCHING (ADDITIVE — SEPARATE TRY-CATCH) ===
        try {
            $schoolId = $studentAttendance->school_id;
            if (!$schoolId) return;

            $student = $studentAttendance->student;
            $className = $student?->currentSession?->schoolClass?->name ?? 'Unknown';
            $sectionName = $student?->currentSession?->section?->name ?? '';
            $key = $className . ($sectionName ? "-{$sectionName}" : '');

            if (!isset(self::$telegramBuffer[$schoolId])) {
                self::$telegramBuffer[$schoolId] = [];
            }

            if (!isset(self::$telegramBuffer[$schoolId][$key])) {
                self::$telegramBuffer[$schoolId][$key] = ['present' => 0, 'absent' => 0, 'late' => 0];
            }

            $status = strtolower($studentAttendance->status);
            if (isset(self::$telegramBuffer[$schoolId][$key][$status])) {
                self::$telegramBuffer[$schoolId][$key][$status]++;
            } else {
                // half_day or other statuses count as present
                self::$telegramBuffer[$schoolId][$key]['present']++;
            }

            // Register a shutdown handler (once) to flush the buffer
            if (!self::$shutdownRegistered) {
                self::$shutdownRegistered = true;
                register_shutdown_function([self::class, 'flushTelegramBuffer']);
            }
        } catch (\Throwable $e) {
            Log::error("Attendance Observer Telegram Buffer Failed: " . $e->getMessage());
        }
    }

    /**
     * Flush the accumulated attendance data as batched Telegram messages.
     * Called automatically at end of request via register_shutdown_function.
     */
    public static function flushTelegramBuffer(): void
    {
        try {
            if (empty(self::$telegramBuffer)) {
                return;
            }

            $telegram = app(TelegramService::class);

            foreach (self::$telegramBuffer as $schoolId => $classes) {
                $school = \App\Models\School::find($schoolId);
                if (!$school || !$school->telegram_enabled) {
                    continue;
                }

                $lines = ["✅ <b>Attendance Marked</b>\n"];
                $lines[] = "📅 " . now()->format('d M Y') . "\n";

                foreach ($classes as $classKey => $counts) {
                    $total = $counts['present'] + $counts['absent'] + $counts['late'];
                    $lines[] = "📚 <b>{$classKey}</b>: "
                        . "✅ {$counts['present']} "
                        . "❌ {$counts['absent']} "
                        . "⏰ {$counts['late']} "
                        . "(Total: {$total})";
                }

                $telegram->sendToSchool($school, implode("\n", $lines));
            }

            // Clear buffer
            self::$telegramBuffer = [];
        } catch (\Throwable $e) {
            Log::error("Attendance Telegram Flush Failed: " . $e->getMessage());
        }
    }
}

