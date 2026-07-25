<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\OnlineExam;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|integer']);
        $studentId = $request->input('student_id');
        
        // Eager load relationships needed for the entire dashboard
        $student = Student::with(['currentSession.academicSession', 'school'])->findOrFail($studentId);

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

        $onlineExamCount = OnlineExam::where('section_id', $currentSession->section_id)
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
                'modules' => [
                    'cbc' => $school->isModuleEnabled('cbc'),
                    'assessment' => $school->isModuleEnabled('assessment'),
                    'ai_assistant' => $school->isModuleEnabled('ai_assistant'),
                    'knowledge_base' => $school->isModuleEnabled('knowledge_base'),
                ],
                'chatbot_logo' => \App\Models\Setting::where('key', 'ai_chatbot_logo')->value('value'),
            ]
        ]);
    }
}