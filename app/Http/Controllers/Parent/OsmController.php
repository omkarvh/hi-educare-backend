<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\OsmAnswerSheet;
use App\Models\Student;
use App\Services\Osm\EvaluatedPdfGenerator;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Parent portal view of Digital Evaluation (OSM) results for the active child.
 * Only sessions the school has published (`publish_to_parent`) and papers that
 * are final are visible. Everything is scoped to the active child + the parent's
 * school (SchoolScope).
 */
class OsmController extends Controller
{
    public function index(): View
    {
        $student = $this->activeStudent();

        $sheets = OsmAnswerSheet::with(['session.subject', 'session.schoolClass'])
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $q->where('publish_to_parent', true))
            ->get()
            ->filter(fn ($s) => $this->isVisible($s))
            ->sortByDesc(fn ($s) => $s->id)
            ->values();

        return view('parent.osm.index', compact('student', 'sheets'));
    }

    public function show(OsmAnswerSheet $answerSheet): View
    {
        $student = $this->activeStudent();
        $this->authorizeSheet($answerSheet, $student->id);

        $session = $answerSheet->session;
        $session->load('questions');
        $marks = $answerSheet->marks()->get()->keyBy('osm_question_id');

        return view('parent.osm.show', compact('student', 'answerSheet', 'session', 'marks'));
    }

    public function evaluatedPdf(OsmAnswerSheet $answerSheet, EvaluatedPdfGenerator $generator): Response
    {
        $student = $this->activeStudent();
        $this->authorizeSheet($answerSheet, $student->id);

        $binary = $generator->generate($answerSheet);
        $name = 'Evaluated_' . Str::slug($student->full_name) . '_' . $answerSheet->id . '.pdf';

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    // ------------------------------------------------------------------

    private function activeStudent(): Student
    {
        return Student::findOrFail(Session::get('active_student_id'));
    }

    /** A paper is parent-visible when its session is published and the score is final. */
    private function isVisible(OsmAnswerSheet $sheet): bool
    {
        $session = $sheet->session;
        if (!$session || !$session->publish_to_parent) {
            return false;
        }
        $final = $session->moderation_level >= 1 ? ['finalized'] : ['evaluated', 'finalized'];

        return in_array($sheet->status, $final, true);
    }

    private function authorizeSheet(OsmAnswerSheet $sheet, int $studentId): void
    {
        abort_unless($sheet->student_id === $studentId && $this->isVisible($sheet), 404);
    }
}
