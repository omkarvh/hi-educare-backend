<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LiveClassController extends Controller
{
    /**
     * Get live classes for the active student's current class and section.
     */
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        $student = Student::with('currentSession')->findOrFail($studentId);
        if (!$student->currentSession) {
            return response()->json(['error' => 'No active session found for this student.'], 422);
        }
        $classId = $student->currentSession->school_class_id;
        $sectionId = $student->currentSession->section_id;

        $now = Carbon::now();

        // Section/class ids persist across years — window on start_time so
        // previous sessions' classes never show.
        $classes = LiveClass::where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->when(optional($student->currentSession->academicSession)->dateWindow(), fn ($q, $window) => $q->whereBetween('start_time', $window))
            ->with(['staff.user', 'subject'])
            ->orderBy('start_time', 'desc')
            ->get();

        $upcoming = [];
        $past = [];

        // For Jitsi the stored meeting_link points at the school web room route,
        // which requires a web session + manage permission — launching it from
        // the app hits a 403/login wall. Hand back a directly-joinable room URL
        // instead so the existing external-launch button works. Use the school's
        // own Jitsi domain when configured so app + web land on the same server.
        $jitsiCreds = app(\App\Services\Meeting\MeetingManager::class)
            ->schoolCredentials($student->school, 'jitsi');
        $jitsiDomain = $jitsiCreds['domain'] ?? config('services.jitsi.domain', 'meet.jit.si');

        foreach ($classes as $class) {
            $joinLink = $class->meeting_link;
            if ($class->provider === 'jitsi') {
                $joinLink = $class->room_name
                    ? 'https://' . $jitsiDomain . '/' . $class->room_name
                    : null;
            }

            $formatted = [
                'id' => $class->id,
                'title' => $class->title,
                'subject_name' => $class->subject->name ?? 'N/A',
                'teacher_name' => $class->staff->user->name ?? 'N/A',
                'start_time' => $class->start_time->toIso8601String(),
                'duration_minutes' => $class->duration_minutes,
                'status' => $class->status,
                'meeting_link' => $joinLink,
                'room_name' => $class->room_name,
                'recording_link' => $class->recording_link,
                'description' => $class->description,
                'provider' => $class->provider,
            ];

            // Segregate based on status and time
            $endTime = $class->start_time->copy()->addMinutes($class->duration_minutes);
            
            if ($class->status === 'ended' || $endTime < $now) {
                $past[] = $formatted;
            } else {
                $upcoming[] = $formatted;
            }
        }

        return response()->json([
            'upcoming_classes' => $upcoming,
            'past_classes' => $past,
        ]);
    }
}
