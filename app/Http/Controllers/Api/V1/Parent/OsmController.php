<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\OsmAnswerSheet;
use App\Models\Student;
use App\Services\Osm\EvaluatedPdfGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Mobile API view of Digital Evaluation (OSM) results for the active child.
 *
 * Mirrors the web parent panel (App\Http\Controllers\Parent\OsmController):
 * only sessions the school has published (`publish_to_parent`) and answer
 * sheets whose score is final are visible. The graded copy is rendered to a
 * PDF on the SERVER (EvaluatedPdfGenerator) and streamed to the app, so the
 * layout is identical everywhere and never depends on the phone screen.
 */
class OsmController extends Controller
{
    /**
     * List the active child's published, finalized answer sheets.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['student_id' => 'required|integer|exists:students,id']);

        $student = $this->authorizeStudent($request);

        // Current academic session only (osm_sessions carry the FK).
        $sessionId = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull()?->id;

        $sheets = OsmAnswerSheet::with(['session.subject', 'session.schoolClass'])
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $q->where('publish_to_parent', true)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))
            ->get()
            ->filter(fn (OsmAnswerSheet $s) => $this->isVisible($s))
            ->sortByDesc(fn (OsmAnswerSheet $s) => $s->id)
            ->values();

        $data = $sheets->map(function (OsmAnswerSheet $sheet) {
            $session = $sheet->session;

            return [
                'id'             => $sheet->id,
                'title'          => $session?->title ?? 'Answer Sheet',
                'subject_name'   => $session?->subject?->name,
                'class_name'     => $session?->schoolClass?->name,
                'total_score'    => $sheet->total_score,
                'total_marks'    => $session?->total_marks,
                'status'         => $sheet->status,
                'evaluated_at'   => optional($sheet->evaluated_at)->format('d M, Y'),
                'pdf_url'        => url("/api/v1/parent/osm/{$sheet->id}/pdf"),
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Stream the server-rendered "evaluated copy" PDF for one answer sheet.
     */
    public function downloadPdf(
        Request $request,
        OsmAnswerSheet $answerSheet,
        EvaluatedPdfGenerator $generator
    ): Response {
        $request->validate(['student_id' => 'required|integer|exists:students,id']);

        $student = $this->authorizeStudent($request);
        $this->authorizeSheet($answerSheet, $student->id);

        $binary = $generator->generate($answerSheet);
        $name = 'Evaluated_' . $student->id . '_' . $answerSheet->id . '.pdf';

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $name . '"',
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * Resolve the requested child and confirm it belongs to this guardian.
     * Matches the convention used by the other parent API controllers.
     */
    private function authorizeStudent(Request $request): Student
    {
        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        abort_unless($student !== null, 403, 'Unauthorized or student not found.');

        return $student;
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
        abort_unless(
            $sheet->student_id === $studentId && $this->isVisible($sheet),
            404,
            'This evaluated copy is not available.'
        );
    }
}
