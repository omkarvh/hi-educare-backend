<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession.section')->findOrFail($studentId);

        if (!$student->currentSession) {
            return response()->json(['data' => []]); // No active session for student
        }
        
        $sectionId = $student->currentSession->section_id;
        $sessionId = $student->currentSession->academic_session_id;

        // Electives this student is enrolled in (this session) — used to pick their subject
        // out of a parallel elective block.
        $studentElectiveIds = $student->electiveSubjects()
            ->wherePivot('academic_session_id', $sessionId)
            ->pluck('subjects.id')
            ->all();

        // Fetch timetable entries for the student's section, scoped to the current session,
        // grouped per cell so parallel elective rows can be resolved to the student's choice.
        $cells = Timetable::where('section_id', $sectionId)
            ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
            ->with(['timeSlot', 'subject', 'teacher.user'])
            ->get()
            ->filter(fn($e) => $e->timeSlot && $e->subject)
            ->groupBy(fn($e) => $e->day_of_week . '-' . $e->time_slot_id);

        // Resolve each cell to the row(s) this student actually attends.
        $byDay = [];
        foreach ($cells as $entries) {
            $electives = $entries->whereNotNull('elective_group_name');

            if ($electives->isNotEmpty()) {
                $chosen = $electives->first(fn($e) => in_array($e->subject_id, $studentElectiveIds));
                $entry = $chosen ?: $electives->first();
                $byDay[$entry->day_of_week][] = [
                    'start_time' => \Carbon\Carbon::parse($entry->timeSlot->start_time)->format('h:i A'),
                    'end_time' => \Carbon\Carbon::parse($entry->timeSlot->end_time)->format('h:i A'),
                    'subject' => $chosen
                        ? $entry->subject->name
                        : 'Elective: ' . ($entry->elective_group_name ?: 'Group'),
                    'teacher' => $chosen ? optional(optional($entry->teacher)->user)->name : null,
                    'start_sort' => $entry->timeSlot->start_time,
                ];
            } else {
                foreach ($entries as $entry) {
                    $byDay[$entry->day_of_week][] = [
                        'start_time' => \Carbon\Carbon::parse($entry->timeSlot->start_time)->format('h:i A'),
                        'end_time' => \Carbon\Carbon::parse($entry->timeSlot->end_time)->format('h:i A'),
                        'subject' => $entry->subject->name,
                        'teacher' => optional(optional($entry->teacher)->user)->name,
                        'start_sort' => $entry->timeSlot->start_time,
                    ];
                }
            }
        }

        // Sort each day by start time and drop the internal sort key.
        $formattedTimetable = collect($byDay)->map(function ($rows) {
            return collect($rows)
                ->sortBy('start_sort')
                ->map(fn($r) => collect($r)->except('start_sort')->all())
                ->values();
        });

        return response()->json(['data' => $formattedTimetable]);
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