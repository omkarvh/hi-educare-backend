<?php

declare(strict_types=1);

namespace App\Apps\Tools\FinancialAnalytics\Controllers;

use App\Http\Controllers\Controller;
use App\Models\FinancialYear;
use App\Scopes\SchoolScope;
use App\Services\Accounting\TallyExportService;
use Illuminate\Http\Request;

/**
 * Tally Export Hub — one-click, import-grade export of the General Ledger.
 * All generation is delegated to TallyExportService (the single exporter).
 */
class FAExportController extends Controller
{
    public function __construct(private TallyExportService $tally)
    {
    }

    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        [$startDate, $endDate, $types] = $this->params($request);

        $summary = $this->tally->summary($schoolId, $startDate, $endDate, $types);

        $financialYears = FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->orderByDesc('is_current')->orderByDesc('start_date')
            ->get();

        return view('apps.financial_analytics.export_hub', [
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'types'          => $types,
            'summary'        => $summary,
            'financialYears' => $financialYears,
        ]);
    }

    /** Download vouchers as Tally XML or CSV. */
    public function exportTally(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        [$startDate, $endDate, $types] = $this->params($request);
        $format = $request->get('format') === 'csv' ? 'csv' : 'xml';
        $company = auth()->user()->school->name ?? 'School';

        if ($format === 'csv') {
            $csv = $this->tally->vouchersCsv($schoolId, $startDate, $endDate, $types);
            return response($csv, 200, [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => 'attachment; filename="tally-vouchers-' . $startDate . '_to_' . $endDate . '.csv"',
            ]);
        }

        $xml = $this->tally->vouchersXml($schoolId, $startDate, $endDate, $types, $company);
        return response($xml, 200, [
            'Content-Type'        => 'application/xml',
            'Content-Disposition' => 'attachment; filename="tally-vouchers-' . $startDate . '_to_' . $endDate . '.xml"',
        ]);
    }

    /** Download the ledger master list as Tally XML (import this once, first). */
    public function exportMasters(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $company = auth()->user()->school->name ?? 'School';

        $xml = $this->tally->mastersXml($schoolId, $company);
        return response($xml, 200, [
            'Content-Type'        => 'application/xml',
            'Content-Disposition' => 'attachment; filename="tally-ledger-masters.xml"',
        ]);
    }

    /**
     * @return array{0:string,1:string,2:string[]}
     */
    private function params(Request $request): array
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate   = $request->get('end_date', date('Y-m-t'));

        $types = (array) $request->get('types', TallyExportService::DEFAULT_TYPES);
        $types = array_values(array_intersect($types, TallyExportService::DEFAULT_TYPES)) ?: TallyExportService::DEFAULT_TYPES;

        return [$startDate, $endDate, $types];
    }
}
