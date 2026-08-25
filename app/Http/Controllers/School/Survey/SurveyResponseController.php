<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Http\Controllers\Controller;
use App\Models\Survey\SurveyInvitation;
use App\Traits\ShapesSurveyAnswers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Respondent side of the Feedback & Surveys module (P0, authenticated/internal).
 *
 * A respondent reaches a survey through their invitation token. Anonymity is
 * honoured at write time: for an anonymous survey neither respondent_id nor
 * invitation_id is stored on the response, so the answers cannot be joined back
 * to the person — the invitation is still stamped responded_at for dedupe.
 *
 * The token entry point is deliberately reusable: P3 lifts the auth requirement
 * to serve the same page as a public link.
 */
class SurveyResponseController extends Controller
{
    use ShapesSurveyAnswers;

    /** "My surveys" — pending + completed invitations for the signed-in user. */
    public function mine(Request $request): View
    {
        $invitations = SurveyInvitation::with('survey')
            ->where('user_id', $request->user()->id)
            ->whereHas('survey', fn ($q) => $q->live())
            ->latest()
            ->get()
            ->filter(fn (SurveyInvitation $i) => $i->survey && $i->survey->isOpen());

        return view('school.survey.mine', ['invitations' => $invitations]);
    }

    public function show(Request $request, string $token): View
    {
        $invitation = $this->resolveInvitation($request, $token);
        $survey = $invitation->survey->load('questions');

        abort_unless($survey->isOpen(), 410, 'This survey is no longer open.');

        if ($invitation->hasResponded() && !$survey->allow_resubmit) {
            return view('school.survey.done', ['survey' => $survey, 'alreadyDone' => true]);
        }

        // Stamp "opened" once for response-rate analytics.
        if (!$invitation->opened_at) {
            $invitation->forceFill(['opened_at' => now()])->save();
        }

        return view('school.survey.respond', compact('survey', 'invitation'));
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->resolveInvitation($request, $token);
        $survey = $invitation->survey->load('questions');

        abort_unless($survey->isOpen(), 410, 'This survey is no longer open.');

        if ($invitation->hasResponded() && !$survey->allow_resubmit) {
            return redirect()->route('school.survey.done', ['token' => $token]);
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
                // Anonymous: sever both links so answers can't be traced back.
                'invitation_id' => $anonymous ? null : $invitation->id,
                'respondent_id' => $anonymous ? null : $request->user()->id,
                'cycle_key'     => $invitation->cycle_key,
                'submitted_at'  => now(),
                'meta'          => ['locale' => app()->getLocale()],
            ]);

            foreach ($answers as $questionId => $payload) {
                $response->answers()->create(array_merge(['question_id' => $questionId], $payload));
            }

            // Dedupe is tracked on the invitation regardless of anonymity.
            $invitation->forceFill(['responded_at' => now()])->save();
        });

        return redirect()->route('school.survey.done', ['token' => $token]);
    }

    public function done(Request $request, string $token): View
    {
        $invitation = $this->resolveInvitation($request, $token);

        return view('school.survey.done', [
            'survey'      => $invitation->survey,
            'alreadyDone' => false,
        ]);
    }

    // ── internals ─────────────────────────────────────────────────────────────

    private function resolveInvitation(Request $request, string $token): SurveyInvitation
    {
        $invitation = SurveyInvitation::with('survey')->where('token', $token)->firstOrFail();

        // P0 is internal-only: the invitation must belong to the signed-in user.
        abort_unless(
            $invitation->user_id === $request->user()->id,
            403,
            'This survey invitation is not addressed to you.'
        );

        abort_if($invitation->survey === null, 404);

        return $invitation;
    }
}
