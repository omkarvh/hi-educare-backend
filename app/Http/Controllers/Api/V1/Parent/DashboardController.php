<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\ParentAppCapabilities;
use App\Traits\AuthorizesParentStudent;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    use AuthorizesParentStudent;

    public function index(Request $request, ParentAppCapabilities $capabilities)
    {
        $request->validate(['student_id' => 'required|integer']);

        // Was Student::findOrFail($studentId) — which checked nothing beyond the
        // school scope, so any parent could read another family's child by id.
        $student = $this->authorizeStudent($request, ['currentSession.academicSession', 'school']);
        $studentId = $student->id;

        if (!$student->currentSession) {
            return response()->json(['message' => 'Student has no active session.'], 404);
        }

        $school = $student->school;
        $currentSession = $student->currentSession;
        
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        // --- Calculate Counts ---
        $absentDaysCount = StudentAttendance::where('student_id', $studentId)
            ->where('status', 'Absent')
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->count();

        $homeworkCount = Homework::where('section_id', $currentSession->section_id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();
            
        $noticeCount = Notice::where('school_id', $school->id)
            ->where(function ($query) use ($currentSession) {
                $query->whereIn('recipient_type', ['all', 'parents'])
                      ->orWhere(function ($q) use ($currentSession) {
                          $q->where('recipient_type', 'class')->where('noticable_id', $currentSession->school_class_id);
                      });
            })
            ->whereBetween('published_at', [$startOfMonth, $endOfMonth])
            ->count();

        $examCount = Exam::where('school_id', $school->id)
             ->where('academic_session_id', $currentSession->academic_session_id)
             ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                 $query->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                       ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth]);
             })
             ->count();

        $onlineExamCount = OnlineExam::query()
            // Self-generated practice sets are not exams the school set; they
            // would make this month's count climb every time a student practises.
            ->catalogue()
            ->where('section_id', $currentSession->section_id)
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->whereBetween('start_time', [$startOfMonth, $endOfMonth])
                      ->orWhereBetween('end_time', [$startOfMonth, $endOfMonth]);
            })
            ->count();
            
        $totalDueFees = (float) $student->studentFees()->sum('due_amount');


        return response()->json([
            'data' => [
                'currency_symbol' => $school->currency_symbol,
                'counts' => [
                    'absent_days' => $absentDaysCount,
                    'homework' => $homeworkCount,
                    'notices' => $noticeCount,
                    'exams' => $examCount,
                    'online_exams' => $onlineExamCount,
                    'due_fees' => $totalDueFees,
                ],
                // <<< ADDED SCHOOL AND SESSION DETAILS >>>
                'school_details' => [
                    'name' => $school->name,
                    'address' => $school->address,
                    'phone' => $school->phone,
                    'email' => $school->email,
                ],
                'academic_session' => optional($currentSession->academicSession)->name,
                // Every module the parent API gates on, derived from the route table
                // rather than hand-listed — see ParentAppCapabilities for why. The app
                // hides a tile whenever its module is false; anything absent from this
                // map has no gate on its route and is always available.
                'modules' => $capabilities->forSchool($school),
                'chatbot_logo' => \App\Models\Setting::where('key', 'ai_chatbot_logo')->value('value'),
                // Parent's pinned home shortcuts (P4). null → the app applies its
                // default set. Saved via PUT /parent/preferences.
                'pinned_features' => $request->user()->parent_pinned_features,
            ]
        ]);
    }
}