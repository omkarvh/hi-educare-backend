<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmSession;
use App\Models\Staff;
use App\Services\Osm\AnswerSheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Answer-sheet upload. Reachable by admins (any session) and teachers (sessions
 * within their allotment) — see docs/osm_plan.md Q2 ("both").
 */
class OsmUploadController extends Controller
{
    public function __construct(private readonly AnswerSheetService $sheets) {}

    public function store(Request $request, OsmSession $session): RedirectResponse
    {
        $this->authorizeSession($session);

        $request->validate([
            'files'        => ['required', 'array', 'min:1'],
            'files.*'      => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'], // 20 MB/script
            'student_ids'  => ['required', 'array'],
            'student_ids.*' => ['nullable', 'integer'],
        ], [
            'files.*.mimes' => 'Each answer sheet must be a PDF or image (jpg, png).',
            'files.*.max'   => 'Each answer sheet must be 20 MB or smaller.',
        ]);

        $result = $this->sheets->bulkUpload(
            $session,
            $request->file('files', []),
            $request->input('student_ids', [])
        );

        $msg = "Uploaded {$result['created']} new sheet(s)"
            . ($result['replaced'] ? ", replaced {$result['replaced']}" : '')
            . (($result['skipped'] ?? 0) ? ", skipped {$result['skipped']}" : '') . '.';

        $redirect = back()->with('success', $msg);

        if (!empty($result['errors'])) {
            $more = count($result['errors']) > 6 ? ' …and ' . (count($result['errors']) - 6) . ' more.' : '';
            $redirect->with('error', implode(' ', array_slice($result['errors'], 0, 6)) . $more);
        }

        return $redirect;
    }

    /**
     * Teachers may only upload to sessions whose class/section is in their allotment.
     * Admins (non-teacher users) pass through (BelongsToSchool already scopes the school).
     */
    private function authorizeSession(OsmSession $session): void
    {
        $user = Auth::user();
        $staff = ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
        if (!$staff instanceof Staff) {
            return;
        }

        $allowed = ($session->section_id && $staff->getAllottedSectionIds()->contains($session->section_id))
            || ($session->school_class_id && $staff->getAllottedClassIds()->contains($session->school_class_id));

        abort_unless($allowed, 403, 'This session is outside your allotted classes.');
    }
}
