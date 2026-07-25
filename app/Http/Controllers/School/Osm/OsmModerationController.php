<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmAnswerSheet;
use App\Models\OsmModerationLog;
use App\Models\OsmSession;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Moderation workflow (Phase 3): a head examiner reviews evaluated papers and
 * either accepts them as-is or overrides individual question marks, with every
 * change written to osm_moderation_logs (and the audited OsmMark).
 *
 * Sessions opt in via `moderation_level` (0 = none, 1 = single moderator,
 * 2 = + chief examiner). Phase 3 implements a single moderation pass that
 * finalizes the paper; the schema (osm_moderation_logs.moderation_level) is
 * ready for a second pass without migration.
 */
class OsmModerationController extends Controller
{
    /** Statuses a paper can be in while it still needs / is in moderation. */
    private const REVIEWABLE = ['evaluated', 'moderation'];

    public function index(Request $request): View
    {
        $sessions = $this->moderatedSessions();

        $session = null;
        $sheets = collect();
        if ($request->filled('session_id')) {
            $session = OsmSession::with(['schoolClass', 'section', 'subject'])->findOrFail($request->integer('session_id'));
            $this->authorizeSession($session);

            $sheets = $session->answerSheets()
                ->with(['student:id,first_name,middle_name,last_name,roll_no,admission_no', 'assignedEvaluator.user'])
                ->whereIn('status', ['evaluated', 'moderation', 'finalized'])
                ->orderBy('id')
                ->get();
        }

        return view('school.osm.moderation.index', compact('sessions', 'session', 'sheets'));
    }

    public function review(OsmAnswerSheet $answerSheet): View
    {
        $session = $answerSheet->session;
        $this->authorizeSession($session);
        abort_if($session->moderation_level < 1, 404, 'Moderation is not enabled for this session.');

        $session->load('questions');
        $answerSheet->load(['student', 'assignedEvaluator.user']);
        $marks = $answerSheet->marks()->get()->keyBy('osm_question_id');
        $logs = $answerSheet->moderationLogs()->with('moderator.user')->latest()->get();

        return view('school.osm.moderation.review', compact('session', 'answerSheet', 'marks', 'logs'));
    }

    /** Accept the evaluator's marks unchanged and finalize. */
    public function approve(OsmAnswerSheet $answerSheet): RedirectResponse
    {
        $session = $answerSheet->session;
        $this->authorizeSession($session);
        abort_if($session->moderation_level < 1, 404);
        abort_unless(in_array($answerSheet->status, self::REVIEWABLE, true), 422, 'This paper is not awaiting moderation.');

        $this->finalize($answerSheet);

        return $this->afterReview($answerSheet, 'Paper approved and finalized.');
    }

    /** Override one or more question marks (logged) and finalize. */
    public function override(Request $request, OsmAnswerSheet $answerSheet): RedirectResponse
    {
        $session = $answerSheet->session;
        $this->authorizeSession($session);
        abort_if($session->moderation_level < 1, 404);

        $data = $request->validate([
            'reason'   => ['required', 'string', 'max:500'],
            'marks'    => ['required', 'array'],
            'marks.*'  => ['nullable', 'numeric', 'min:0'],
        ]);

        $staffId = optional($this->restrictedStaff())->id;
        $questions = $session->questions()->get()->keyBy('id');
        $changed = 0;

        DB::transaction(function () use ($answerSheet, $data, $questions, $staffId, &$changed) {
            foreach ($data['marks'] as $questionId => $value) {
                $question = $questions->get((int) $questionId);
                if (!$question || $value === null || $value === '') {
                    continue;
                }

                $revised = max((float) $question->min_marks, min((float) $value, (float) $question->max_marks));
                $mark = $answerSheet->marks()->firstOrNew(['osm_question_id' => $question->id]);
                $original = $mark->marks_awarded;

                if ((float) $original === (float) $revised) {
                    continue; // no change
                }

                OsmModerationLog::create([
                    'school_id'           => $answerSheet->school_id,
                    'osm_answer_sheet_id' => $answerSheet->id,
                    'osm_question_id'     => $question->id,
                    'moderation_level'    => 1,
                    'original_marks'      => $original,
                    'revised_marks'       => $revised,
                    'moderator_id'        => $staffId,
                    'reason'              => $data['reason'],
                ]);

                $mark->school_id = $answerSheet->school_id;
                $mark->marks_awarded = $revised;
                $mark->save();
                $changed++;
            }

            $this->finalize($answerSheet);
        });

        return $this->afterReview($answerSheet, $changed > 0
            ? "Overrode {$changed} mark(s) and finalized the paper."
            : 'No marks changed — paper finalized.');
    }

    // ------------------------------------------------------------------

    /** Recompute the total, set status finalized, and complete the session if done. */
    private function finalize(OsmAnswerSheet $answerSheet): void
    {
        $answerSheet->update([
            'total_score' => (float) $answerSheet->marks()->sum('marks_awarded'),
            'status'      => 'finalized',
        ]);

        $session = $answerSheet->session;
        $outstanding = $session->answerSheets()
            ->whereNotIn('status', ['finalized', 'rejected'])
            ->exists();

        if (!$outstanding && $session->status !== 'completed') {
            $session->update(['status' => 'completed']);
        } elseif ($session->status === 'evaluating') {
            $session->update(['status' => 'moderation']);
        }
    }

    /** Jump to the next reviewable paper, else back to the queue. */
    private function afterReview(OsmAnswerSheet $answerSheet, string $message): RedirectResponse
    {
        $next = $answerSheet->session->answerSheets()
            ->whereIn('status', self::REVIEWABLE)
            ->where('id', '!=', $answerSheet->id)
            ->orderBy('id')
            ->first();

        if ($next) {
            return redirect()->route('school.osm.moderation.review', $next)->with('success', $message . ' Loaded the next paper.');
        }

        return redirect()->route('school.osm.moderation.index', ['session_id' => $answerSheet->osm_session_id])
            ->with('success', $message . ' Queue complete.');
    }

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();

        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    private function moderatedSessions()
    {
        $query = OsmSession::with('subject')
            ->where('moderation_level', '>=', 1)
            ->withCount(['answerSheets as pending_moderation_count' => fn ($q) => $q->whereIn('status', self::REVIEWABLE)])
            ->orderByDesc('created_at')
            ->limit(100);

        if ($staff = $this->restrictedStaff()) {
            $sectionIds = $staff->getAllottedSectionIds();
            $classIds = $staff->getAllottedClassIds();
            $query->where(function ($q) use ($sectionIds, $classIds) {
                $q->whereIn('school_class_id', $classIds)->orWhereIn('section_id', $sectionIds);
            });
        }

        return $query->get();
    }

    private function authorizeSession(OsmSession $session): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return;
        }
        $allowed = ($session->section_id && $staff->getAllottedSectionIds()->contains($session->section_id))
            || ($session->school_class_id && $staff->getAllottedClassIds()->contains($session->school_class_id));

        abort_unless($allowed, 403, 'This session is outside your allotted classes.');
    }
}
