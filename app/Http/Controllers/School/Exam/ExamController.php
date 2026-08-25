<?php
namespace App\Http\Controllers\School\Exam;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
class ExamController extends Controller
{
    public function index(Request $request) {
        $showAll = $request->query('session') === 'all';
        $exams = Exam::with('academicSession', 'classes')
            ->when(!$showAll, fn ($q) => $q->forSession(\App\Support\AcademicContext::effectiveId()))
            ->latest()
            ->get();
        return view('school.exams.index', compact('exams', 'showAll'));
    }
    public function create() {
        $sessions = AcademicSession::all();
        $classes = SchoolClass::orderedByLevel()->get();
        $selectedClassIds = [];
        return view('school.exams.create', compact('sessions', 'classes', 'selectedClassIds'));
    }
    public function store(Request $request) {
        $request->validate([
            'academic_session_id'=>'required',
            'name'=>'required|string',
            'start_date'=>'required|date',
            'end_date'=>'required|date|after_or_equal:start_date',
            'class_ids'=>'sometimes|array',
            'class_ids.*'=>'integer',
        ]);
        $exam = Exam::create($request->only(['academic_session_id', 'name', 'start_date', 'end_date', 'description']));
        $exam->classes()->sync($this->scopedClassIds($request));
        return redirect()->route('school.exams.index')->with('success', 'Exam created successfully.');
    }
    public function edit(Exam $exam) {
        $sessions = AcademicSession::all();
        $classes = SchoolClass::orderedByLevel()->get();
        $selectedClassIds = $exam->classes()->pluck('school_classes.id')->all();
        return view('school.exams.edit', compact('exam', 'sessions', 'classes', 'selectedClassIds'));
    }
    public function update(Request $request, Exam $exam) {
        $request->validate([
            'academic_session_id'=>'required',
            'name'=>'required|string',
            'start_date'=>'required|date',
            'end_date'=>'required|date|after_or_equal:start_date',
            'class_ids'=>'sometimes|array',
            'class_ids.*'=>'integer',
        ]);
        $exam->update($request->only(['academic_session_id', 'name', 'start_date', 'end_date', 'description']));
        $exam->classes()->sync($this->scopedClassIds($request));
        return redirect()->route('school.exams.index')->with('success', 'Exam updated successfully.');
    }

    /**
     * The submitted class ids, re-resolved through the school-scoped SchoolClass
     * query so an id belonging to another school silently drops out instead of
     * being synced. `exists:school_classes,id` would NOT do this — validation
     * rules bypass the SchoolScope global scope.
     *
     * An empty result is meaningful and allowed: no scope rows = the exam applies
     * to every class, which is the pre-scope behaviour every existing exam keeps.
     *
     * @return list<int>
     */
    private function scopedClassIds(Request $request): array
    {
        $submitted = array_filter((array) $request->input('class_ids', []));

        if (empty($submitted)) {
            return [];
        }

        return SchoolClass::whereIn('id', $submitted)->pluck('id')->all();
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
