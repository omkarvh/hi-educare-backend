<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmAnnotation;
use App\Models\OsmAnswerSheet;
use App\Models\OsmEvaluatorAssignment;
use App\Models\OsmMark;
use App\Models\OsmSession;
use App\Models\Staff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The evaluator's marking workspace — the core of the OSM module.
 *
 * Teachers see only the bundles/sheets assigned to them and may only mark those.
 * Admins (non-teacher users) may evaluate any sheet in their school.
 */
class OsmEvaluateController extends Controller
{
    /** List the evaluation bundles available to the current user. */
    public function index(): View
    {
        $staff = $this->restrictedStaff();

        $sessions = OsmSession::query()
            ->with(['schoolClass', 'section', 'subject'])
            ->when($staff, fn ($q) => $q->whereHas('answerSheets', fn ($s) => $s->where('assigned_evaluator_id', $staff->id)))
            ->whereHas('answerSheets')
            ->orderByDesc('created_at')
            ->get();

        $bundles = $sessions->map(function (OsmSession $session) use ($staff) {
            $sheets = $session->answerSheets();
            if ($staff) {
                $sheets->where('assigned_evaluator_id', $staff->id);
            }

            $assigned = (clone $sheets)->count();
            $completed = (clone $sheets)->whereIn('status', ['evaluated', 'moderation', 'finalized'])->count();

            return [
                'session'   => $session,
                'assigned'  => $assigned,
                'completed' => $completed,
                'pending'   => $assigned - $completed,
            ];
        })->filter(fn ($b) => $b['assigned'] > 0)->values();

        return view('school.osm.evaluate.index', compact('bundles'));
    }

    /** Open a single answer sheet in the marking workspace. */
    public function start(OsmAnswerSheet $answerSheet)
    {
        $this->authorizeSheet($answerSheet);

        $session = $answerSheet->load('session')->session;

        // Don't let a finalized (moderated) paper be re-opened for marking, and
        // don't evaluate inside an archived session.
        if ($answerSheet->status === 'finalized' || $session->status === 'archived') {
            return redirect()->route('school.osm.evaluate.index')
                ->with('error', $answerSheet->status === 'finalized'
                    ? 'This paper is already finalized and can no longer be edited.'
                    : 'This session is archived — evaluation is closed.');
        }

        $session->load('questions');
        $answerSheet->load('pages');

        // Move to evaluating on first open (don't regress finalized sheets).
        if (in_array($answerSheet->status, ['pending', 'assigned'], true)) {
            $answerSheet->update(['status' => 'evaluating']);
        }

        $marks = $answerSheet->marks()->pluck('marks_awarded', 'osm_question_id');
        $comments = $answerSheet->marks()->pluck('comment', 'osm_question_id');

        // Next sheet in the same bundle for quick navigation.
        $staff = $this->restrictedStaff();
        $next = $session->answerSheets()
            ->when($staff, fn ($q) => $q->where('assigned_evaluator_id', $staff->id))
            ->whereIn('status', ['pending', 'assigned', 'evaluating'])
            ->where('id', '!=', $answerSheet->id)
            ->orderBy('id')
            ->first();

        return view('school.osm.evaluate.workspace', compact('session', 'answerSheet', 'marks', 'comments', 'next'));
    }

    /** AJAX: save (auto-save) one question's marks for a sheet. */
    public function saveMark(Request $request, OsmAnswerSheet $answerSheet): JsonResponse
    {
        $this->authorizeSheet($answerSheet);

        if ($answerSheet->status === 'finalized') {
            return response()->json(['ok' => false, 'message' => 'This paper is finalized and locked.'], 422);
        }

        $data = $request->validate([
            'osm_question_id' => ['required', 'integer'],
            'marks_awarded'   => ['nullable', 'numeric', 'min:0'],
            'comment'         => ['nullable', 'string', 'max:2000'],
        ]);

        // The question must belong to this sheet's session.
        $question = $answerSheet->session->questions()->find($data['osm_question_id']);
        if (!$question) {
            return response()->json(['ok' => false, 'message' => 'Unknown question.'], 422);
        }

        // Clamp to the question's allowed range.
        $awarded = $data['marks_awarded'];
        if ($awarded !== null) {
            $awarded = max((float) $question->min_marks, min((float) $awarded, (float) $question->max_marks));
        }

        $staff = $this->restrictedStaff();

        OsmMark::updateOrCreate(
            ['osm_answer_sheet_id' => $answerSheet->id, 'osm_question_id' => $question->id],
            [
                'school_id'     => $answerSheet->school_id,
                'marks_awarded' => $awarded,
                'comment'       => $data['comment'] ?? null,
                'evaluator_id'  => $staff?->id ?? $answerSheet->assigned_evaluator_id,
            ]
        );

        if ($answerSheet->status === 'assigned' || $answerSheet->status === 'pending') {
            $answerSheet->update(['status' => 'evaluating']);
        }

        $runningTotal = (float) $answerSheet->marks()->sum('marks_awarded');
        $markedCount = $answerSheet->marks()->whereNotNull('marks_awarded')->count();

        return response()->json([
            'ok'            => true,
            'awarded'       => $awarded,
            'running_total' => $runningTotal,
            'marked_count'  => $markedCount,
        ]);
    }

    /** Finalize a paper: require all compulsory questions marked, then sum + timestamp. */
    public function finishPaper(Request $request, OsmAnswerSheet $answerSheet): RedirectResponse
    {
        $this->authorizeSheet($answerSheet);

        if ($answerSheet->status === 'finalized') {
            return back()->with('error', 'This paper is already finalized.');
        }

        $session = $answerSheet->session;
        $compulsoryIds = $session->questions()->where('is_compulsory', true)->pluck('id');
        $markedIds = $answerSheet->marks()->whereNotNull('marks_awarded')->pluck('osm_question_id');

        $missing = $compulsoryIds->diff($markedIds);
        if ($missing->isNotEmpty()) {
            return back()->with('error', "Cannot finish — {$missing->count()} compulsory question(s) are still unmarked.");
        }

        $elapsed = (int) $request->input('elapsed_seconds', 0);

        DB::transaction(function () use ($answerSheet, $elapsed) {
            $answerSheet->update([
                'total_score'             => (float) $answerSheet->marks()->sum('marks_awarded'),
                'status'                  => 'evaluated',
                'evaluated_at'            => now(),
                'evaluation_time_seconds' => ($answerSheet->evaluation_time_seconds ?? 0) + max(0, $elapsed),
            ]);

            $this->refreshAssignment($answerSheet);
        });

        // Jump to the next pending sheet if one exists, else back to the bundle.
        if ($next = $this->nextSheet($answerSheet)) {
            return redirect()->route('school.osm.evaluate.start', $next)
                ->with('success', 'Paper finished. Loaded the next one.');
        }

        return redirect()->route('school.osm.evaluate.index')
            ->with('success', 'Paper finished — bundle complete.');
    }

    /** Flag a paper for re-scan / unfair means. */
    public function rejectPaper(Request $request, OsmAnswerSheet $answerSheet): RedirectResponse
    {
        $this->authorizeSheet($answerSheet);

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        $answerSheet->update([
            'status'        => 'rejected',
            'reject_reason' => $data['reject_reason'],
        ]);
        $this->refreshAssignment($answerSheet);

        return redirect()->route('school.osm.evaluate.index')
            ->with('success', 'Paper flagged. Admin can re-scan or review it.');
    }

    /* ====================  ANNOTATIONS (Phase 2)  ==================== */

    /** Allowed annotation types — mirrors the osm_annotations enum. */
    private const ANNOTATION_TYPES = ['tick', 'cross', 'underline', 'circle', 'text', 'highlight', 'stamp', 'pen'];

    /** AJAX: load all annotations for one page of a sheet (for the canvas overlay). */
    public function annotations(Request $request, OsmAnswerSheet $answerSheet): JsonResponse
    {
        $this->authorizeSheet($answerSheet);

        $pageNumber = max(1, (int) $request->query('page', 1));
        $page = $answerSheet->pages()->where('page_number', $pageNumber)->first();

        if (!$page) {
            return response()->json(['annotations' => []]);
        }

        $annotations = $page->annotations()
            ->get(['id', 'type', 'data', 'osm_question_id'])
            ->map(fn (OsmAnnotation $a) => [
                'type'            => $a->type,
                'data'            => $a->data,
                'osm_question_id' => $a->osm_question_id,
            ]);

        return response()->json(['annotations' => $annotations]);
    }

    /**
     * AJAX: replace the current user's annotations for one page (full-page sync,
     * debounced on the client). Coordinates arrive as percentages of the page.
     */
    public function saveAnnotations(Request $request, OsmAnswerSheet $answerSheet): JsonResponse
    {
        $this->authorizeSheet($answerSheet);

        if (!$answerSheet->session->allow_annotations) {
            return response()->json(['ok' => false, 'message' => 'Annotations are disabled for this session.'], 422);
        }

        $data = $request->validate([
            'page_number'              => ['required', 'integer', 'min:1'],
            'annotations'              => ['present', 'array'],
            'annotations.*.type'       => ['required', 'string', Rule::in(self::ANNOTATION_TYPES)],
            'annotations.*.data'       => ['required', 'array'],
            'annotations.*.osm_question_id' => ['nullable', 'integer'],
        ]);

        // Resolve (or lazily create) the page row.
        $page = $answerSheet->pages()->firstOrCreate(
            ['page_number' => $data['page_number']],
            ['school_id' => $answerSheet->school_id, 'source_type' => $answerSheet->is_pdf ? 'pdf_page' : 'image']
        );

        $userId = Auth::id();
        $validQuestionIds = $answerSheet->session->questions()->pluck('id')->flip();

        DB::transaction(function () use ($page, $data, $userId, $answerSheet, $validQuestionIds) {
            // Replace only this user's annotations for the page (keeps other authors').
            $page->annotations()->where('created_by', $userId)->delete();

            $now = now();
            $rows = [];
            foreach ($data['annotations'] as $a) {
                $qid = $a['osm_question_id'] ?? null;
                $rows[] = [
                    'school_id'                => $answerSheet->school_id,
                    'osm_answer_sheet_page_id' => $page->id,
                    'osm_question_id'          => ($qid && $validQuestionIds->has($qid)) ? $qid : null,
                    'type'                     => $a['type'],
                    'data'                     => json_encode($a['data']),
                    'created_by'               => $userId,
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ];
            }
            if ($rows) {
                OsmAnnotation::insert($rows);
            }
        });

        return response()->json(['ok' => true, 'saved' => count($data['annotations'])]);
    }

    // ------------------------------------------------------------------

    private function refreshAssignment(OsmAnswerSheet $answerSheet): void
    {
        if (!$answerSheet->assigned_evaluator_id) {
            return;
        }

        $session = $answerSheet->session;
        $base = $session->answerSheets()->where('assigned_evaluator_id', $answerSheet->assigned_evaluator_id);
        $assigned = (clone $base)->count();
        $completed = (clone $base)->whereIn('status', ['evaluated', 'moderation', 'finalized'])->count();

        OsmEvaluatorAssignment::where('osm_session_id', $session->id)
            ->where('staff_id', $answerSheet->assigned_evaluator_id)
            ->update([
                'completed_count' => $completed,
                'status'          => ($assigned > 0 && $completed >= $assigned) ? 'completed' : 'in_progress',
                'completed_at'    => ($assigned > 0 && $completed >= $assigned) ? now() : null,
            ]);
    }

    private function nextSheet(OsmAnswerSheet $answerSheet): ?OsmAnswerSheet
    {
        $staff = $this->restrictedStaff();

        return $answerSheet->session->answerSheets()
            ->when($staff, fn ($q) => $q->where('assigned_evaluator_id', $staff->id))
            ->whereIn('status', ['pending', 'assigned', 'evaluating'])
            ->where('id', '!=', $answerSheet->id)
            ->orderBy('id')
            ->first();
    }

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();

        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    /** A teacher may only touch sheets assigned to them; admins anything in-school. */
    private function authorizeSheet(OsmAnswerSheet $answerSheet): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return;
        }

        abort_unless((int) $answerSheet->assigned_evaluator_id === (int) $staff->id, 403,
            'This paper is not assigned to you.');
    }
}
