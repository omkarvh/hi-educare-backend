<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class NoticeController extends Controller
{
    /**
     * Display a full list of relevant notices for the active student.
     */
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('currentSession')->findOrFail($studentId);

        // Guard: If the student is not enrolled in the current academic session
        if (!$student->currentSession) {
            $emptyNotices = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
            return view('parent.notices.index', [
                'student' => $student,
                'notices' => $emptyNotices,
                'noCurrentSession' => true,
            ]);
        }

        // Get the student's current class and section IDs
        $classId = $student->currentSession->school_class_id;
        $sectionId = $student->currentSession->section_id;

        // Build the query to fetch relevant notices
        $notices = Notice::where('school_id', $student->school_id)
            ->where(function ($query) use ($classId, $sectionId) {
                // Get notices for 'all'
                $query->where('recipient_type', 'all')
                    // Or get notices for the student's specific class
                    ->orWhere(function ($q) use ($classId) {
                        $q->where('recipient_type', 'class')
                          ->where('noticable_id', $classId)
                          ->where('noticable_type', 'App\Models\SchoolClass');
                    })
                    // Or get notices for the student's specific section
                    ->orWhere(function ($q) use ($sectionId) {
                        $q->where('recipient_type', 'section')
                          ->where('noticable_id', $sectionId)
                          ->where('noticable_type', 'App\Models\Section');
                    });
            })
            ->latest('published_at')
            ->paginate(1500); // Paginate the results

        return view('parent.notices.index', compact('student', 'notices'));
    }
}