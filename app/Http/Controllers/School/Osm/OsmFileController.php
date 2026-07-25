<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmAnswerSheet;
use App\Services\Osm\AnswerSheetService;
use App\Services\Osm\EvaluatedPdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated streaming of answer-sheet files from the PRIVATE disk.
 * The original file is never exposed via a public URL.
 */
class OsmFileController extends Controller
{
    /** Stream the original answer-sheet file (PDF or image) inline. */
    public function show(Request $request, OsmAnswerSheet $answerSheet): StreamedResponse
    {
        // BelongsToSchool already scoped $answerSheet to the current school.
        $this->authorizeView($answerSheet);

        abort_if(!$answerSheet->file_path || !Storage::disk(AnswerSheetService::DISK)->exists($answerSheet->file_path),
            404, 'File not found.');

        $mime = $answerSheet->file_mime ?: 'application/octet-stream';

        return Storage::disk(AnswerSheetService::DISK)->response(
            $answerSheet->file_path,
            null,
            ['Content-Type' => $mime, 'Content-Disposition' => 'inline']
        );
    }

    /** Download the evaluated copy (annotations + marks burned in). */
    public function evaluatedPdf(OsmAnswerSheet $answerSheet, EvaluatedPdfGenerator $generator): Response
    {
        $this->authorizeView($answerSheet);

        $binary = $generator->generate($answerSheet);
        $label = $answerSheet->session->anonymous_mode
            ? $answerSheet->code
            : \Illuminate\Support\Str::slug($answerSheet->student?->full_name ?? 'student');
        $name = "Evaluated_{$label}_{$answerSheet->id}.pdf";

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    private function authorizeView(OsmAnswerSheet $answerSheet): void
    {
        $user = Auth::user();

        // Admin-level access.
        if ($user->can('osm.session.manage') || $user->can('osm.report.view') || $user->can('osm.moderate.manage')) {
            return;
        }

        // Assigned evaluator (teacher).
        $staff = ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
        abort_unless($staff && (int) $answerSheet->assigned_evaluator_id === (int) $staff->id, 403,
            'You are not allowed to view this paper.');
    }
}
