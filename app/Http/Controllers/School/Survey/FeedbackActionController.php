<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Enums\Survey\FeedbackPriority;
use App\Enums\Survey\FeedbackStatus;
use App\Http\Controllers\Controller;
use App\Models\Survey\FeedbackAction;
use App\Models\Survey\Survey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Triage / feedback management (P2).
 *
 * A "feedback action" is a piece of feedback someone decided to act on — flagged
 * from a specific response or created standalone as a theme. This controller is
 * the board where those get a status, an owner, a priority and notes, closing
 * the loop from "we heard you" to "we did something". Capability is gated by the
 * feedback.triage permission on the routes; tenant isolation by BelongsToSchool.
 */
class FeedbackActionController extends Controller
{
    public function index(Request $request): View
    {
        $actions = FeedbackAction::query()
            ->with(['survey', 'assignee'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->assigned_to))
            ->when($request->boolean('open_only'), fn ($q) => $q->open())
            // Open items first, then most urgent, then newest.
            ->orderByRaw("FIELD(status,'new','reviewed','in_progress','actioned','dismissed')")
            ->orderByRaw("FIELD(priority,'urgent','high','normal','low')")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('school.survey.feedback.index', [
            'actions'    => $actions,
            'statuses'   => FeedbackStatus::options(),
            'priorities' => FeedbackPriority::options(),
            'assignees'  => $this->assignableUsers(),
            'counts'     => $this->boardCounts(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'survey_id'   => ['nullable', Rule::exists('surveys', 'id')->where('school_id', auth()->user()->school_id)],
            'response_id' => ['nullable', 'integer'],
            'title'       => ['required', 'string', 'max:255'],
            'priority'    => ['nullable', Rule::in(array_keys(FeedbackPriority::options()))],
        ]);

        // Guard: the response must belong to the given survey (and thus this school).
        if (!empty($data['response_id'])) {
            $belongs = Survey::where('id', $data['survey_id'] ?? 0)
                ->whereHas('responses', fn ($q) => $q->where('id', $data['response_id']))
                ->exists();
            abort_unless($belongs, 403, 'That response does not belong to this survey.');
        }

        $action = FeedbackAction::create([
            'survey_id'   => $data['survey_id'] ?? null,
            'response_id' => $data['response_id'] ?? null,
            'title'       => $data['title'],
            'priority'    => $data['priority'] ?? FeedbackPriority::Normal->value,
            'status'      => FeedbackStatus::New->value,
            'created_by'  => $request->user()->id,
        ]);

        return redirect()
            ->route('school.feedback.show', $action)
            ->with('success', 'Flagged for follow-up. Assign an owner and set a status.');
    }

    public function show(FeedbackAction $feedback): View
    {
        $feedback->load(['survey', 'assignee', 'creator', 'response.answers']);
        $questions = $feedback->response && $feedback->survey
            ? $feedback->survey->questions()->orderBy('order')->get()
            : collect();

        return view('school.survey.feedback.show', [
            'action'     => $feedback,
            'questions'  => $questions,
            'statuses'   => FeedbackStatus::options(),
            'priorities' => FeedbackPriority::options(),
            'assignees'  => $this->assignableUsers(),
        ]);
    }

    public function update(Request $request, FeedbackAction $feedback): RedirectResponse
    {
        $data = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'status'         => ['required', Rule::in(array_keys(FeedbackStatus::options()))],
            'priority'       => ['required', Rule::in(array_keys(FeedbackPriority::options()))],
            'assigned_to'    => ['nullable', Rule::exists('users', 'id')->where('school_id', auth()->user()->school_id)],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'tags'           => ['nullable', 'string', 'max:500'],
        ]);

        $status = FeedbackStatus::from($data['status']);

        $feedback->update([
            'title'          => $data['title'],
            'status'         => $status->value,
            'priority'       => $data['priority'],
            'assigned_to'    => $data['assigned_to'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            'tags'           => $this->parseTags($data['tags'] ?? null),
            // Stamp/clear resolution as the status crosses the resolved boundary.
            'resolved_at'    => $status->isResolved() ? ($feedback->resolved_at ?? now()) : null,
        ]);

        return back()->with('success', 'Feedback action updated.');
    }

    public function destroy(FeedbackAction $feedback): RedirectResponse
    {
        $feedback->delete();

        return redirect()
            ->route('school.feedback.index')
            ->with('success', 'Feedback action removed.');
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /** Staff-side users who can own a feedback action (excludes parents/students). */
    private function assignableUsers()
    {
        return User::whereHas('roles', fn ($q) => $q->whereNotIn('name', ['parent', 'student']))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return array<string, int> */
    private function boardCounts(): array
    {
        return [
            'open'     => FeedbackAction::open()->count(),
            'urgent'   => FeedbackAction::open()->where('priority', FeedbackPriority::Urgent->value)->count(),
            'mine'     => FeedbackAction::open()->where('assigned_to', auth()->id())->count(),
        ];
    }

    /** @return array<int, string>|null */
    private function parseTags(?string $raw): ?array
    {
        if (!$raw) {
            return null;
        }

        $tags = collect(explode(',', $raw))->map(fn ($t) => trim($t))->filter()->unique()->values()->all();

        return $tags ?: null;
    }
}
