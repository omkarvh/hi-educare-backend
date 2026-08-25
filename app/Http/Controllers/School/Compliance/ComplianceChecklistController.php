<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\ComplianceDocument;
use App\Services\Compliance\DocumentExpiryService;
use App\Services\Compliance\FieldLayerService;
use Illuminate\Support\Facades\Auth;

/**
 * The "are we inspection-ready?" view. Lists every document category the
 * installed packs expect and matches it against what is on file — present &
 * valid, expiring, expired, or missing. This is the most demo-able compliance
 * artifact for principals.
 */
class ComplianceChecklistController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view');
    }

    public function index(DocumentExpiryService $expiry, FieldLayerService $fields)
    {
        $school = Auth::user()->school;

        $schoolList = $expiry->checklist($school, ComplianceDocument::OWNER_SCHOOL);
        $staffList  = $expiry->checklist($school, ComplianceDocument::OWNER_STAFF);

        return view('school.compliance.checklist', [
            'hasPacks'   => count($fields->installedPacks($school)) > 0,
            'schoolList' => $schoolList,
            'staffList'  => $staffList,
            'summary'    => $this->summarise($schoolList),
        ]);
    }

    /** Readiness summary over the school-level checklist. */
    private function summarise($list): array
    {
        $total = $list->count();
        $ok = $list->whereIn('status', [ComplianceDocument::STATUS_VALID, ComplianceDocument::STATUS_NO_EXPIRY])->count();
        return [
            'total'    => $total,
            'ok'       => $ok,
            'missing'  => $list->where('status', 'missing')->count(),
            'expiring' => $list->where('status', ComplianceDocument::STATUS_EXPIRING)->count(),
            'expired'  => $list->where('status', ComplianceDocument::STATUS_EXPIRED)->count(),
            'percent'  => $total > 0 ? (int) round($ok / $total * 100) : 0,
        ];
    }
}
