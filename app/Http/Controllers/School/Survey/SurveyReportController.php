<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Http\Controllers\Controller;
use App\Models\Survey\Survey;
use App\Services\Survey\SurveyReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reporting for the Feedback & Surveys module (P1).
 *
 * The live results page aggregates the normalised answers on demand; "publish
 * report" freezes that aggregate into a survey_report_snapshots row and flips
 * the survey's report_visibility so the report can be shared. Capability is
 * gated by survey.report.view; row access by SurveyPolicy@view.
 */
class SurveyReportController extends Controller
{
    public function __construct(private readonly SurveyReportService $reports)
    {
    }

    public function show(Survey $survey): View
    {
        Gate::authorize('view', $survey);

        $report = $this->reports->build($survey);
        $latestSnapshot = $survey->reportSnapshots()->first();

        return view('school.survey.report', compact('survey', 'report', 'latestSnapshot'));
    }

    /**
     * Individual responses (not aggregated) — the raw material for triage. Each
     * response shows its answers and, for triagers, a "flag for follow-up" action.
     */
    public function responses(Survey $survey): View
    {
        Gate::authorize('view', $survey);

        $survey->load('questions');
        $responses = $survey->responses()
            ->with(['answers', 'respondent', 'feedbackActions'])
            ->latest('submitted_at')
            ->paginate(15);

        return view('school.survey.responses', compact('survey', 'responses'));
    }

    public function publish(Request $request, Survey $survey): RedirectResponse
    {
        Gate::authorize('close', $survey); // publish-report reuses the publish capability

        $payload = $this->reports->build($survey);

        $survey->reportSnapshots()->create([
            'generated_at' => now(),
            'payload'      => $payload,
            'published_by' => $request->user()->id,
            'is_public'    => false,
        ]);

        $survey->update([
            'report_visibility' => $request->input('visibility', 'respondents'),
        ]);

        return back()->with('success', 'Report published. A snapshot of the current results was saved.');
    }

    public function exportCsv(Survey $survey): StreamedResponse
    {
        Gate::authorize('view', $survey);

        $report = $this->reports->build($survey);
        $filename = 'survey-' . Str::slug($survey->title) . '-report.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Question', 'Type', 'Answered', 'Option / Value', 'Count', 'Percent']);

            foreach ($report['questions'] as $q) {
                if (!empty($q['distribution'])) {
                    foreach ($q['distribution'] as $row) {
                        fputcsv($out, [$q['prompt'], $q['type_label'], $q['answered'], $row['label'], $row['count'], $row['pct'] . '%']);
                    }
                    if (isset($q['average'])) {
                        fputcsv($out, [$q['prompt'], $q['type_label'], $q['answered'], 'Average', $q['average'], '']);
                    }
                } elseif (!empty($q['texts'])) {
                    foreach ($q['texts'] as $text) {
                        fputcsv($out, [$q['prompt'], $q['type_label'], $q['answered'], $text, '', '']);
                    }
                } elseif (!empty($q['values'])) {
                    foreach ($q['values'] as $value) {
                        fputcsv($out, [$q['prompt'], $q['type_label'], $q['answered'], $value, '', '']);
                    }
                } else {
                    fputcsv($out, [$q['prompt'], $q['type_label'], $q['answered'], '(no answers)', '', '']);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
