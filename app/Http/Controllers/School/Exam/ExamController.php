<?php
namespace App\Http\Controllers\School\Exam;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use Illuminate\Http\Request;
class ExamController extends Controller
{
    public function index(Request $request) {
        $showAll = $request->query('session') === 'all';
        $exams = Exam::with('academicSession')
            ->when(!$showAll, fn ($q) => $q->forSession(\App\Support\AcademicContext::effectiveId()))
            ->latest()
            ->get();
        return view('school.exams.index', compact('exams', 'showAll'));
    }
    public function create() {
        $sessions = AcademicSession::all();
        return view('school.exams.create', compact('sessions'));
    }
    public function store(Request $request) {
        $request->validate(['academic_session_id'=>'required','name'=>'required|string','start_date'=>'required|date','end_date'=>'required|date|after_or_equal:start_date']);
        Exam::create($request->only(['academic_session_id', 'name', 'start_date', 'end_date']));
        return redirect()->route('school.exams.index')->with('success', 'Exam created successfully.');
    }
    public function edit(Exam $exam) {
        $sessions = AcademicSession::all();
        return view('school.exams.edit', compact('exam', 'sessions'));
    }
    public function update(Request $request, Exam $exam) {
        $request->validate(['academic_session_id'=>'required','name'=>'required|string','start_date'=>'required|date','end_date'=>'required|date|after_or_equal:start_date']);
        $exam->update($request->only(['academic_session_id', 'name', 'start_date', 'end_date']));
        return redirect()->route('school.exams.index')->with('success', 'Exam updated successfully.');
    }
    public function destroy(Exam $exam) {
        // Check for linked data that would be cascade-deleted
        $links = [];
        if ($exam->markDistributions()->exists()) {
            $links[] = 'mark distributions (and student marks)';
        }
        if ($exam->schedules()->exists()) {
            $links[] = 'exam schedules';
        }
        if ($exam->reportCardSetups()->exists()) {
            $links[] = 'report card setups';
        }
        if ($exam->uploadedMarksheets()->exists()) {
            $links[] = 'uploaded marksheets';
        }

        if (!empty($links)) {
            return redirect()->route('school.exams.index')
                ->with('error', 'Cannot delete this exam because it has linked: ' . implode(', ', $links) . '. Please remove them first.');
        }

        $exam->delete();
        return redirect()->route('school.exams.index')->with('success', 'Exam deleted successfully.');
    }
}