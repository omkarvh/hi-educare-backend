<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamStudentHold;
use App\Models\Student;
use App\Services\ResultComputationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Per-exam Result release & restriction controls (Phase 2).
 *
 * Manages the school-wide ExamResultPublication row for an exam. This is an
 * *overlay* on top of the report-card / uploaded-marksheet publish flags: it can
 * withhold all results, schedule a future release, apply a fee-defaulter lock,
 * and opt the exam into the public result portal.
 */
class ExamResultSettingController extends Controller
{
    public function edit(Exam $exam, ResultComputationService $results): View
    {
        $publication = $this->schoolWideRow($exam);

        // Snapshot summary for the admin (how many results are frozen).
        $snapshotCount = $exam->results()->where('is_current', true)->count();

        // Active result holds for this exam.
        $holds = ExamStudentHold::where('exam_id', $exam->id)
            ->active()->forScope('result')
            ->with('student:id,first_name,last_name,admission_no')
            ->get();

        return view('school.exams.result_settings.edit', compact('exam', 'publication', 'snapshotCount', 'holds'));
    }

    public function update(Request $request, Exam $exam, ResultComputationService $results): RedirectResponse
    {
        $validated = $request->validate([
            'is_published'         => 'sometimes|boolean',
            'scheduled_release_at' => 'nullable|date',
            'fee_lock_mode'        => 'required|in:off,soft,hard',
            'max_allowed_due'      => 'nullable|numeric|min:0',
            'is_public'            => 'sometimes|boolean',
            'show_public_toppers'  => 'sometimes|boolean',
            'display_rank'         => 'required|in:total,weighted',
        ]);

        $exam->resultPublications()->updateOrCreate(
            ['school_class_id' => null, 'section_id' => null],
            [
                'is_published'         => $request->boolean('is_published'),
                'scheduled_release_at' => $validated['scheduled_release_at'] ?? null,
                'fee_lock_mode'        => $validated['fee_lock_mode'],
                'max_allowed_due'      => $validated['fee_lock_mode'] === 'off' ? null : ($validated['max_allowed_due'] ?? 0),
                'is_public'            => $request->boolean('is_public'),
                'show_public_toppers'  => $request->boolean('show_public_toppers'),
                'display_rank'         => $validated['display_rank'],
                'published_at'         => $request->boolean('is_published') ? now() : null,
            ]
        );

        // Keep the frozen snapshot fresh so analytics / public portal have data.
        try {
            $results->compute($exam, publish: $request->boolean('is_published'));
        } catch (\Throwable $e) {
            \Log::warning('Result snapshot recompute failed (exam ' . $exam->id . '): ' . $e->getMessage());
        }

        return redirect()
            ->route('school.exams.result-settings.edit', $exam)
            ->with('success', 'Result release settings saved for "' . $exam->name . '".');
    }

    /**
     * Recompute the frozen snapshot on demand.
     */
    public function recompute(Exam $exam, ResultComputationService $results): RedirectResponse
    {
        $count = $results->compute($exam);
        return back()->with('success', "Recomputed result snapshots for {$count} student(s).");
    }

    /**
     * Place / release a result hold for one student.
     */
    public function toggleHold(Request $request, Exam $exam): RedirectResponse
    {
        $request->validate([
            'student_id'   => 'nullable|exists:students,id',
            'admission_no' => 'nullable|string',
            'reason'       => 'nullable|string|max:255',
        ]);

        $student = $request->filled('student_id')
            ? Student::find($request->student_id)
            : Student::where('admission_no', trim((string) $request->admission_no))->first();

        if (!$student) {
            return back()->with('error', 'No student found for the given admission number.');
        }

        $hold = ExamStudentHold::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->active()->forScope('result')
            ->first();

        if ($hold) {
            $hold->update(['released_at' => now(), 'released_by' => Auth::id()]);
            return back()->with('success', 'Result hold released.');
        }

        ExamStudentHold::create([
            'exam_id'    => $exam->id,
            'student_id' => $student->id,
            'scope'      => 'result',
            'reason'     => $request->reason,
            'held_by'    => Auth::id(),
        ]);

        return back()->with('success', 'Result placed on hold for this student.');
    }

    private function schoolWideRow(Exam $exam)
    {
        return $exam->resultPublications()
            ->whereNull('school_class_id')
            ->whereNull('section_id')
            ->first();
    }
}
