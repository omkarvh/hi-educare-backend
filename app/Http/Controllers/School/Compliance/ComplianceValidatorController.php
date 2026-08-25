<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\ComplianceRuleResult;
use App\Models\ComplianceRuleWaiver;
use App\Services\Compliance\ComplianceActionService;
use App\Services\Compliance\ComplianceRuleEngine;
use App\Services\Compliance\RuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Data Validator — a TRIAGE QUEUE over the deterministic rule engine, not just
 * a findings dump. Findings can be filtered by rule and severity, searched,
 * exported for a data-entry clerk, and individually accepted with a written
 * reason when the exception is legitimate.
 *
 * Waived findings stay visible on their own tab (so nothing is silently hidden)
 * but stop counting toward the readiness score.
 */
class ComplianceValidatorController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only(['index', 'export']);
        $this->middleware('permission:compliance.manage')->only(['run', 'waive', 'unwaive']);
    }

    public function index(Request $request, RuleRegistry $rules, ComplianceRuleEngine $engine)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->ownerType($request->query('owner_type'));

        $severity = in_array($request->query('severity'), ['error', 'warning'], true)
            ? $request->query('severity') : null;
        $ruleKey  = $request->query('rule') ?: null;
        $search   = trim((string) $request->query('q', ''));
        $showWaived = $request->query('view') === 'waived';

        $base = fn () => ComplianceRuleResult::where('school_id', $school->id)
            ->where('applies_to', $ownerType);

        $query = $base()
            ->where('is_waived', $showWaived)
            ->when($severity, fn ($q) => $q->where('severity', $severity))
            ->when($ruleKey, fn ($q) => $q->where('rule_key', $ruleKey))
            ->when($search, fn ($q) => $q->where('record_label', 'like', "%{$search}%"))
            ->orderByRaw("FIELD(severity,'error','warning')")
            ->orderBy('record_label');

        $results = $query->paginate(50)->withQueryString();

        // Counts are of OPEN findings — the waived tab has its own total.
        $counts = [
            'error'   => (clone $base())->where('is_waived', false)->where('severity', 'error')->count(),
            'warning' => (clone $base())->where('is_waived', false)->where('severity', 'warning')->count(),
            'waived'  => (clone $base())->where('is_waived', true)->count(),
        ];

        // Per-rule breakdown drives the filter chips, so the officer can work
        // one rule at a time instead of scrolling a mixed list.
        $byRule = (clone $base())->where('is_waived', $showWaived)
            ->selectRaw('rule_key, count(*) as c')
            ->groupBy('rule_key')->pluck('c', 'rule_key');

        $activeRules = $rules->activeFor($school, $ownerType);
        $ruleLabels  = collect($activeRules)->mapWithKeys(fn ($r) => [$r->key() => $r->label()])->all();

        $lastRun = $engine->lastRun($school, $ownerType);

        return view('school.compliance.validator.index', [
            'ownerType'   => $ownerType,
            'results'     => $results,
            'counts'      => $counts,
            'lastRun'     => $lastRun,
            'activeRules' => $activeRules,
            'ruleLabels'  => $ruleLabels,
            'byRule'      => $byRule,
            'severity'    => $severity,
            'ruleKey'     => $ruleKey,
            'search'      => $search,
            'showWaived'  => $showWaived,
        ]);
    }

    public function run(Request $request, ComplianceRuleEngine $engine, ComplianceActionService $actions)
    {
        $school    = Auth::user()->school;
        $ownerType = $this->ownerType($request->input('owner_type'));

        $summary = $engine->runAndStore($school, $ownerType);

        // The dashboard action queue is derived from these counts — drop its
        // cache so the officer sees the effect of the run immediately.
        $actions->forget($school);

        $msg = $summary['total'] === 0
            ? 'Validation passed — no issues found.'
            : "Validation complete: {$summary['errors']} error(s), {$summary['warnings']} warning(s).";

        return redirect()
            ->route('school.compliance.validator.index', ['owner_type' => $ownerType])
            ->with($summary['total'] === 0 ? 'success' : 'warning', $msg);
    }

    /** Accept a finding as a legitimate exception, with a written reason. */
    public function waive(Request $request, ComplianceRuleEngine $engine, ComplianceActionService $actions)
    {
        $school = Auth::user()->school;

        $data = $request->validate([
            'result_id'  => 'required|integer',
            'reason'     => 'required|string|max:500',
            'expires_on' => 'nullable|date|after:today',
        ]);

        $result = ComplianceRuleResult::where('school_id', $school->id)
            ->where('id', $data['result_id'])->firstOrFail();

        ComplianceRuleWaiver::updateOrCreate(
            [
                'school_id'  => $school->id,
                'applies_to' => $result->applies_to,
                'record_id'  => $result->record_id,
                'rule_key'   => $result->rule_key,
            ],
            [
                'reason'     => $data['reason'],
                'waived_by'  => Auth::id(),
                'waived_at'  => now(),
                'expires_on' => $data['expires_on'] ?? null,
            ]
        );

        $result->update(['is_waived' => true]);
        $actions->forget($school);

        return back()->with('success', 'Finding accepted as an exception.');
    }

    /** Reopen a previously accepted finding. */
    public function unwaive(Request $request, ComplianceActionService $actions)
    {
        $school = Auth::user()->school;

        $data = $request->validate(['result_id' => 'required|integer']);

        $result = ComplianceRuleResult::where('school_id', $school->id)
            ->where('id', $data['result_id'])->firstOrFail();

        ComplianceRuleWaiver::where('school_id', $school->id)
            ->where('applies_to', $result->applies_to)
            ->where('record_id', $result->record_id)
            ->where('rule_key', $result->rule_key)
            ->delete();

        $result->update(['is_waived' => false]);
        $actions->forget($school);

        return back()->with('success', 'Exception removed — the finding is open again.');
    }

    /**
     * Export the CURRENT filtered findings as CSV — the worklist you hand to
     * whoever is going to fix the data.
     */
    public function export(Request $request): StreamedResponse
    {
        $school    = Auth::user()->school;
        $ownerType = $this->ownerType($request->query('owner_type'));

        $severity = in_array($request->query('severity'), ['error', 'warning'], true)
            ? $request->query('severity') : null;
        $ruleKey  = $request->query('rule') ?: null;
        $search   = trim((string) $request->query('q', ''));
        $showWaived = $request->query('view') === 'waived';

        $query = ComplianceRuleResult::where('school_id', $school->id)
            ->where('applies_to', $ownerType)
            ->where('is_waived', $showWaived)
            ->when($severity, fn ($q) => $q->where('severity', $severity))
            ->when($ruleKey, fn ($q) => $q->where('rule_key', $ruleKey))
            ->when($search, fn ($q) => $q->where('record_label', 'like', "%{$search}%"))
            ->orderByRaw("FIELD(severity,'error','warning')")
            ->orderBy('record_label');

        $filename = 'compliance_findings_' . $ownerType . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['record_id', 'record', 'severity', 'check', 'issue']);

            $query->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $r) {
                    fputcsv($out, [
                        $r->record_id,
                        $r->record_label,
                        $r->severity,
                        $r->rule_key,
                        $r->message,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ownerType(?string $value): string
    {
        return in_array($value, ['student', 'staff'], true) ? $value : 'student';
    }
}
