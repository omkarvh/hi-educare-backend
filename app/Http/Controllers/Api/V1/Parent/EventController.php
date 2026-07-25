<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ExamSchedule;
use App\Models\Homework;
use App\Models\Student;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession')->findOrFail($studentId);

        if (!$student->currentSession) {
            return response()->json([]);
        }

        $schoolId = $student->school_id;
        $classId = $student->currentSession->school_class_id;
        $sectionId = $student->currentSession->section_id;

        $allEvents = [];

        // 1. General Events & Holidays
        $generalEvents = Event::where('school_id', $schoolId)->get();
        foreach ($generalEvents as $event) {
            $allEvents[] = [
                'id' => 'event_' . $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'start_date' => $event->start_date ? $event->start_date->toIso8601String() : null,
                'end_date' => $event->end_date ? $event->end_date->toIso8601String() : null,
                'type' => $event->type ?? 'event', // holiday, etc.
                'category' => 'General'
            ];
        }

        // 2. Exam Schedules for the student's class
        $examSchedules = ExamSchedule::where('school_id', $schoolId)
            ->where('school_class_id', $classId)
            ->with('subject')
            ->get();

        foreach ($examSchedules as $schedule) {
            // Robust check for exam_date
            $datePart = $schedule->exam_date ? $schedule->exam_date->format('Y-m-d') : null;
            if (!$datePart) continue;

            $allEvents[] = [
                'id' => 'exam_' . $schedule->id,
                'title' => 'Exam: ' . ($schedule->subject->name ?? 'N/A'),
                'description' => 'Time: ' . $schedule->start_time . ' - ' . $schedule->end_time,
                'start_date' => $datePart . 'T' . ($schedule->start_time ?: '00:00:00'),
                'end_date' => $datePart . 'T' . ($schedule->end_time ?: '23:59:59'),
                'type' => 'exam',
                'category' => 'Exam'
            ];
        }

        // 3. Homework Deadlines
        $homeworks = Homework::where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->with('subject')
            ->get();

        foreach ($homeworks as $hw) {
            $allEvents[] = [
                'id' => 'homework_' . $hw->id,
                'title' => 'Due: ' . ($hw->subject->name ?? 'N/A') . ' Homework',
                'description' => $hw->title,
                'start_date' => $hw->due_date ? $hw->due_date->toIso8601String() : null,
                'end_date' => $hw->due_date ? $hw->due_date->toIso8601String() : null,
                'type' => 'homework',
                'category' => 'Academic'
            ];
        }

        // Filter out any events with null start_date
        $allEvents = array_filter($allEvents, fn($e) => !is_null($e['start_date']));

        // Sort by start date
        usort($allEvents, function ($a, $b) {
            return strcmp($a['start_date'], $b['start_date']);
        });

        return response()->json($allEvents);
    }

    private function verifyStudentAccess(Request $request, $studentId)
    {
        $user = $request->user();

        $studentExists = Student::where('id', $studentId)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->where('school_id', $user->school_id)
            ->exists();

        if (!$studentExists && $user->user_type === 'student') {
            $studentExists = Student::where('id', $studentId)->where('user_id', $user->id)->exists();
        }

        return $studentExists;
    }
}
