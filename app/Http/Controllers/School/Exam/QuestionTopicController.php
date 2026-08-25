<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Chapters and topics for the question bank.
 *
 * Until this existed a topic could only be created as a side effect of a CSV
 * bulk upload (QuestionImportService::resolveTopic), so a school that authored
 * its questions in the form had an empty picker and no way to fill it. That was
 * not a cosmetic gap: `AdaptivePracticeService` only steps the ladder for a
 * question with a topic, and `topicMastery()` ignores untagged questions
 * entirely — so with no topics the mastery report is permanently empty and
 * "practise my weak topics" has nothing to offer.
 *
 * Three levels, matching the model: chapter → topic → sub-topic. Deeper is
 * refused — see QuestionTopic::MAX_DEPTH for why the cap exists.
 */
class QuestionTopicController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', QuestionBank::class);

        $subjectId = $request->integer('subject_id') ?: null;

        // Question counts come from one grouped query rather than a count per
        // row — a bank of any size makes the naive version a page of queries.
        $counts = QuestionBank::query()
            ->whereNotNull('question_topic_id')
            ->select('question_topic_id', DB::raw('COUNT(*) as total'))
            ->groupBy('question_topic_id')
            ->pluck('total', 'question_topic_id');

        // `children.children` is the whole three-level tree in two extra
        // queries, not one per row.
        $chapters = QuestionTopic::with(['children.children', 'subject'])
            ->chapters()
            ->forSubject($subjectId)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return view('school.exam.question_topic.index', [
            'chapters'   => $chapters,
            'counts'     => $counts,
            'subjects'   => Subject::orderBy('name')->get(),
            'subjectId'  => $subjectId,
            // Flat list for the reassign picker on the delete dialog.
            // `parent.parent` so a sub-topic shows its full path — two
            // sub-topics called "Introduction" are otherwise indistinguishable.
            'allTopics'  => QuestionTopic::with('parent.parent')->orderBy('name')->get(),
        ]);
    }

    /**
     * Create a chapter or a topic.
     *
     * Answers JSON as well as a redirect because the question form's inline
     * "+ New topic" posts here — tagging a question should never make an author
     * abandon a half-filled form to go and create the topic first.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', QuestionBank::class);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'parent_id'  => ['nullable', 'integer', 'exists:question_topics,id'],
            'name'       => ['required', 'string', 'max:150'],
            'position'   => ['nullable', 'integer', 'min:0'],
        ]);

        // A child inherits its parent's subject: a chapter in Maths cannot hold
        // a topic filed under Science, and the picker groups by subject.
        //
        // This runs BEFORE the duplicate check, not after: the add-topic dialog
        // sends a placeholder subject_id only to satisfy the required rule, so
        // checking for a clash first would look for the name under the wrong
        // subject and never find one.
        if (!empty($validated['parent_id'])) {
            $parent = QuestionTopic::findOrFail($validated['parent_id']);

            if ($parent->depth() >= QuestionTopic::MAX_DEPTH) {
                return $this->respond(
                    $request,
                    error: 'Topics nest three levels deep at most — chapter, topic, sub-topic.'
                );
            }

            $validated['subject_id'] = $parent->subject_id;
        }

        if ($clash = $this->duplicate($validated)) {
            return $this->respond(
                $request,
                error: "\"{$clash->name}\" already exists here.",
                topic: $clash
            );
        }

        $topic = QuestionTopic::create($validated + [
            'school_id' => Auth::user()->school_id,
            'code'      => Str::slug($validated['name']) . '-' . Str::lower(Str::random(4)),
        ]);

        // fullName() only walks ancestors that are loaded, and the inline add
        // sends this label straight back into the picker.
        return $this->respond($request, success: 'Topic added.', topic: $topic->load('parent.parent'));
    }

    public function update(Request $request, QuestionTopic $question_topic): RedirectResponse
    {
        Gate::authorize('create', QuestionBank::class);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $question_topic->update($validated);

        return back()->with('success', 'Topic renamed.');
    }

    /**
     * Delete, but never silently strand questions.
     *
     * A topic with questions still tagged to it is refused: nulling those tags
     * would drop every one of those questions out of the mastery report and the
     * topic heatmap with no warning, and the author would have no way to know
     * which questions had lost their tag. Reassign first — that is what the
     * dialog offers.
     */
    public function destroy(Request $request, QuestionTopic $question_topic): RedirectResponse
    {
        Gate::authorize('create', QuestionBank::class);

        $ids = $question_topic->selfAndDescendantIds();
        $tagged = QuestionBank::whereIn('question_topic_id', $ids)->count();

        if ($tagged > 0) {
            return back()->with(
                'error',
                "{$tagged} " . Str::plural('question', $tagged) . " still " .
                ($tagged === 1 ? 'uses' : 'use') . " \"{$question_topic->name}\". " .
                'Move them to another topic first, then delete it.'
            );
        }

        // Descendants first, deepest last is irrelevant here — one whereIn over
        // the whole sub-tree. The rows are soft-deleted, so the DB's cascade
        // never fires and sub-topics left behind would point at a parent that
        // no longer lists them.
        QuestionTopic::whereIn('id', array_diff($ids, [$question_topic->id]))->delete();
        $question_topic->delete();

        return back()->with('success', 'Topic deleted.');
    }

    /**
     * Move every question tagged to one topic onto another, so the first can be
     * deleted (or simply to merge a duplicate that an import created).
     */
    public function reassign(Request $request, QuestionTopic $question_topic): RedirectResponse
    {
        Gate::authorize('create', QuestionBank::class);

        $ids = $question_topic->selfAndDescendantIds();

        $validated = $request->validate([
            'target_id' => [
                'required',
                'integer',
                Rule::exists('question_topics', 'id')->where('school_id', Auth::user()->school_id),
                // Not itself and not one of its own descendants: moving a
                // chapter's questions into its own sub-topic would report a
                // move, change nothing that lets the chapter be deleted, and
                // leave the author retrying the same dead end.
                Rule::notIn($ids),
            ],
        ]);

        $moved = QuestionBank::whereIn('question_topic_id', $ids)
            ->update(['question_topic_id' => $validated['target_id']]);

        $target = QuestionTopic::find($validated['target_id']);

        return back()->with(
            'success',
            "{$moved} " . Str::plural('question', $moved) . " moved to \"{$target->name}\"."
        );
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /**
     * The same name under the same parent in the same subject. Guards against
     * an author re-creating a topic the importer already made.
     */
    private function duplicate(array $validated): ?QuestionTopic
    {
        return QuestionTopic::with('parent.parent')
            ->where('subject_id', $validated['subject_id'])
            ->where('name', $validated['name'])
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->first();
    }

    /**
     * One reply for two callers: the topics page posts a form, the question
     * form's inline add posts JSON and needs the new row back to select it.
     *
     * NOTE the return type covers both — a bare RedirectResponse hint here
     * would 500 every inline add, and `php -l` would not catch it.
     */
    private function respond(
        Request $request,
        ?string $success = null,
        ?string $error = null,
        ?QuestionTopic $topic = null
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $error ?? $success,
                'ok'      => $error === null,
                'topic'   => $topic ? [
                    'id'    => $topic->id,
                    'name'  => $topic->fullName(),
                ] : null,
            ], $error && !$topic ? 422 : 200);
        }

        return $error
            ? back()->with('error', $error)->withInput()
            : back()->with('success', $success);
    }
}
