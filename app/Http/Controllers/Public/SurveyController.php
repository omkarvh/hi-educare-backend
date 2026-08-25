<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Survey\Survey;
use App\Traits\ShapesSurveyAnswers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Public (no-login) survey responding for external audiences (P3-B).
 *
 * Reached only via a survey's globally-unique public_token, which resolves the
 * survey — and thus its school — without any auth/tenant context (queries run
 * with global scopes removed). Public responses never carry a respondent or an
 * invitation. Light abuse controls: route-level rate limiting + an optional
 * one-response-per-device cookie. Not a substitute for CAPTCHA; adequate for
 * casual public feedback.
 */
class SurveyController extends Controller
{
    use ShapesSurveyAnswers;

    public function show(Request $request, string $token): View
    {
        $survey = $this->resolvePublicSurvey($token);

        if ($survey->onePerDevice() && $request->cookie($this->cookieName($survey))) {
            return view('public.survey.done', ['survey' => $survey, 'alreadyDone' => true]);
        }

        return view('public.survey.show', ['survey' => $survey]);
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $survey = $this->resolvePublicSurvey($token);

        if ($survey->onePerDevice() && $request->cookie($this->cookieName($survey))) {
            return redirect()->route('public.survey.done', $token);
        }

        $answers = $this->validateAndShapeAnswers($request, $survey);

        DB::transaction(function () use ($survey, $answers, $request) {
            $response = $survey->responses()->create([
                'invitation_id' => null,
                'respondent_id' => null,   // public responses are always unattributed
                'cycle_key'     => app(\App\Services\Survey\SurveyPublisher::class)->currentCycleKey($survey),
                'submitted_at'  => now(),
                'meta'          => [
                    'source' => 'public',
                    'device' => hash('sha256', $request->ip() . '|' . $request->userAgent()),
                ],
            ]);

            foreach ($answers as $questionId => $payload) {
                $response->answers()->create(array_merge(['question_id' => $questionId], $payload));
            }
        });

        $response = redirect()->route('public.survey.done', $token);

        // Remember this device for a year so the link can't be trivially re-submitted.
        if ($survey->onePerDevice()) {
            $response->withCookie(Cookie::make($this->cookieName($survey), '1', 60 * 24 * 365));
        }

        return $response;
    }

    public function done(string $token): View
    {
        $survey = $this->resolvePublicSurvey($token, requireOpen: false);

        return view('public.survey.done', ['survey' => $survey, 'alreadyDone' => false]);
    }

    // ── internals ─────────────────────────────────────────────────────────────

    private function resolvePublicSurvey(string $token, bool $requireOpen = true): Survey
    {
        $survey = Survey::withoutGlobalScopes()
            ->with('questions', 'school')
            ->where('public_token', $token)
            ->firstOrFail();

        abort_unless($survey->hasPublicChannel(), 404);
        if ($requireOpen) {
            abort_unless($survey->isOpen(), 410, 'This survey is no longer open.');
        }

        return $survey;
    }

    private function cookieName(Survey $survey): string
    {
        return 'sv_' . $survey->public_token;
    }
}
