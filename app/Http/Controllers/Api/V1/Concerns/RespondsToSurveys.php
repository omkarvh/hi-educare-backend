<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\Survey\SurveyInvitation;
use App\Models\Survey\SurveyQuestion;
use App\Traits\ShapesSurveyAnswers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The app-side respondent flow for the Feedback & Surveys module, shared by the
 * staff and parent API controllers. Everything here is user-centric: a
 * respondent sees only the surveys they were invited to (survey_invitations.
 * user_id), so the exact same code serves any invited User — a staff member, a
 * teacher, or a parent/guardian.
 *
 * Mirrors the web School\Survey\SurveyResponseController, including anonymity:
 * for an anonymous survey neither respondent_id nor invitation_id is stored, so
 * answers can't be traced back; the invitation is still stamped responded_at.
 *
 * A host controller may override responseSource() to tag where a response came
 * from (e.g. 'staff_app' / 'parent_app').
 */
trait RespondsToSurveys
{
    use ShapesSurveyAnswers;

    /** Tag stored on the response meta so we know which app it came from. */
    protected function responseSource(): string
    {
        return 'app';
    }

    /**
     * "My surveys" — every invitation addressed to the signed-in user whose
     * survey is published. The app splits pending vs completed client-side.
     */
    public function index(Request $request): JsonResponse
    {
        $invitations = SurveyInvitation::with(['survey' => fn ($q) => $q->withCount(
            ['questions' => fn ($q2) => $q2->where('type', '!=', 'section_break')]
        )])
            ->where('user_id', $request->user()->id)
            ->whereHas('survey', fn ($q) => $q->live())
            ->latest()
            ->get()
            ->filter(fn (SurveyInvitation $i) => $i->survey !== null)
            ->map(fn (SurveyInvitation $i) => $this->summariseInvitation($i))
            ->values();

        return response()->json(['data' => $invitations]);
    }

    /**
     * The single "important" survey to prompt the signed-in user with on app
     * open — the most recent unanswered, still-open survey flagged force_popup,
     * or {data: null}. The nudge naturally stops once answered (responded_at set)
     * or the survey closes. Mirrors the notice popup endpoint.
     */
    public function popup(Request $request): JsonResponse
    {
        $invitation = SurveyInvitation::with(['survey' => fn ($q) => $q->withCount(
            ['questions' => fn ($q2) => $q2->where('type', '!=', 'section_break')]
        )])
            ->where('user_id', $request->user()->id)
            ->whereNull('responded_at')
            ->whereHas('survey', fn ($q) => $q->live()->where('force_popup', true))
            ->latest()
            ->get()
            ->first(fn (SurveyInvitation $i) => $i->survey !== null && $i->survey->isOpen());

        return response()->json([
            'data' => $invitation ? $this->summariseInvitation($invitation) : null,
        ]);
    }

    /** One survey to respond to, with its questions serialised for the app. */
    public function show(Request $request, string $token): JsonResponse
    {
        $invitation = $this->resolveInvitation($request, $token);
        $survey = $invitation->survey->load('questions');

        if (!$survey->isOpen()) {
            return response()->json(['message' => 'This survey is no longer open.'], 410);
        }

        if (!$invitation->opened_at) {
            $invitation->forceFill(['opened_at' => now()])->save();
        }

        return response()->json([
            'data' => [
                'token'             => $invitation->token,
                'already_responded' => $invitation->hasResponded(),
                'allow_resubmit'    => (bool) $survey->allow_resubmit,
                'is_open'           => true,
                'survey'            => [
                    'id'           => $survey->id,
                    'title'        => $survey->title,
                    'description'  => $survey->description,
                    'kind'         => $survey->kind->value,
                    'is_anonymous' => (bool) $survey->is_anonymous,
                ],
                'questions'         => $survey->questions
                    ->map(fn (SurveyQuestion $q) => $this->serialiseQuestion($q))
                    ->values(),
            ],
        ]);
    }

    /** Submit answers. Idempotent when allow_resubmit is false. */
    public function respond(Request $request, string $token): JsonResponse
    {
        $invitation = $this->resolveInvitation($request, $token);
        $survey = $invitation->survey->load('questions');

        if (!$survey->isOpen()) {
            return response()->json(['message' => 'This survey is no longer open.'], 410);
        }

        if ($invitation->hasResponded() && !$survey->allow_resubmit) {
            return response()->json(['message' => 'You have already responded to this survey.'], 422);
        }

        $answers = $this->validateAndShapeAnswers($request, $survey);

        DB::transaction(function () use ($survey, $invitation, $answers, $request) {
            $anonymous = $survey->is_anonymous;

            // Resubmit → replace the prior response so analytics aren't double-counted.
            // Only reachable for identified surveys (anonymous surveys disallow
            // resubmit), so the invitation is a safe key. Answers cascade on delete.
            if (!$anonymous && $invitation->hasResponded()) {
                $survey->responses()->where('invitation_id', $invitation->id)->delete();
            }

            $response = $survey->responses()->create([
                'invitation_id' => $anonymous ? null : $invitation->id,
                'respondent_id' => $anonymous ? null : $request->user()->id,
                'cycle_key'     => $invitation->cycle_key,
                'submitted_at'  => now(),
                'meta'          => ['locale' => app()->getLocale(), 'source' => $this->responseSource()],
            ]);

            foreach ($answers as $questionId => $payload) {
                $response->answers()->create(array_merge(['question_id' => $questionId], $payload));
            }

            $invitation->forceFill(['responded_at' => now()])->save();
        });

        return response()->json([
            'message' => 'Thank you — your response has been recorded.',
            'data'    => ['done' => true],
        ]);
    }

    // ── serialisation ─────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    protected function summariseInvitation(SurveyInvitation $invitation): array
    {
        $survey = $invitation->survey;

        return [
            'token'          => $invitation->token,
            'responded'      => $invitation->hasResponded(),
            'responded_at'   => optional($invitation->responded_at)->toIso8601String(),
            'survey'         => [
                'id'             => $survey->id,
                'title'          => $survey->title,
                'description'    => $survey->description,
                'kind'           => $survey->kind->value,
                'is_anonymous'   => (bool) $survey->is_anonymous,
                'is_open'        => $survey->isOpen(),
                'question_count' => (int) ($survey->questions_count ?? 0),
                'closes_at'      => optional($survey->closes_at)->toIso8601String(),
            ],
        ];
    }

    /**
     * Shape a question for the app: choice types carry {choices}, rating carries
     * a {scale} block, section headings pass through as layout-only.
     *
     * @return array<string, mixed>
     */
    protected function serialiseQuestion(SurveyQuestion $question): array
    {
        $base = [
            'id'          => $question->id,
            'type'        => $question->type->value,
            'prompt'      => $question->prompt,
            'help_text'   => $question->help_text,
            'is_required' => (bool) $question->is_required,
        ];

        if (\App\Enums\Survey\QuestionType::Rating === $question->type) {
            $base['scale'] = [
                'min'       => $question->scaleMin(),
                'max'       => $question->scaleMax(),
                'min_label' => $question->options['min_label'] ?? null,
                'max_label' => $question->options['max_label'] ?? null,
            ];
        }

        if ($question->type->needsOptions()) {
            $base['choices'] = $question->choices();
        }

        return $base;
    }

    // ── internals ─────────────────────────────────────────────────────────────

    protected function resolveInvitation(Request $request, string $token): SurveyInvitation
    {
        $invitation = SurveyInvitation::with('survey')->where('token', $token)->firstOrFail();

        abort_unless(
            $invitation->user_id === $request->user()->id,
            403,
            'This survey invitation is not addressed to you.'
        );

        abort_if($invitation->survey === null, 404);

        return $invitation;
    }
}
