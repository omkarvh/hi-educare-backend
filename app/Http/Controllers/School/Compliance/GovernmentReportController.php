<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Services\Compliance\ComplianceRuleEngine;
use App\Services\Compliance\ReportRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One-click government reports (UDISE+ student/teacher/school) as validated,
 * schema-shaped CSV. Before a download the rule engine runs a fresh validation
 * of the relevant owner type — the pre-export gate: errors are surfaced and the
 * admin must confirm before exporting data with known problems.
 */
class GovernmentReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only('index');
        $this->middleware('permission:compliance.manage')->only('download');
    }

    public function index(ReportRegistry $registry, ComplianceRuleEngine $engine)
    {
        $school = Auth::user()->school;
        $reports = $registry->activeFor($school);

        // Fresh validation summary per owner type, to warn before export.
        $validation = [];
        foreach (['student', 'staff'] as $owner) {
            $findings = $engine->validate($school, $owner);
            $validation[$owner] = [
                'errors'   => $findings->where('severity', 'error')->count(),
                'warnings' => $findings->where('severity', 'warning')->count(),
            ];
        }

        return view('school.compliance.reports.index', [
            'reports'    => $reports,
            'validation' => $validation,
        ]);
    }

    public function download(Request $request, string $report, ReportRegistry $registry, ComplianceRuleEngine $engine): StreamedResponse|RedirectResponse
    {
        $school = Auth::user()->school;
        $builder = $registry->find($report);

        abort_if(!$builder || !in_array($builder, $registry->activeFor($school), true), 404);

        // Pre-export gate: block on unconfirmed ERRORS (warnings pass through).
        if (in_array($builder->appliesTo(), ['student', 'staff'], true) && !$request->boolean('confirm')) {
            $errors = $engine->validate($school, $builder->appliesTo())->where('severity', 'error')->count();
            if ($errors > 0) {
                return redirect()
                    ->route('school.compliance.reports.index')
                    ->with('error', "{$builder->label()} has {$errors} validation error(s). Fix them in the Data Validator, or use “Export anyway”.");
            }
        }

        $filename = $builder->filename($school);

        return response()->streamDownload(function () use ($builder, $school) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $builder->columns());
            foreach ($builder->rows($school) as $row) {
                fputcsv($out, array_map(fn ($v) => $v ?? '', $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
