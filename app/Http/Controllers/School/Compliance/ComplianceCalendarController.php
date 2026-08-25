<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\ComplianceDocument;
use App\Services\Compliance\ComplianceProfileService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Compliance calendar — upcoming statutory dates in one place: document expiries,
 * affiliation validity and recurring statutory windows (UDISE freeze, SARAS/OASIS).
 * Reuses existing data — no new table.
 */
class ComplianceCalendarController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view');
    }

    public function index(ComplianceProfileService $profiles)
    {
        $school = Auth::user()->school;
        $today = Carbon::today();
        $events = [];

        // 1. Document expiries (from ~30 days past to future).
        $docs = ComplianceDocument::where('school_id', $school->id)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', $today->copy()->subDays(30))
            ->orderBy('expiry_date')->get();
        foreach ($docs as $doc) {
            $events[] = [
                'date'   => $doc->expiry_date,
                'label'  => $doc->title . ' expires',
                'type'   => 'Document',
                'status' => $doc->status,
            ];
        }

        // 2. Affiliation validity.
        $profile = $profiles->forSchool($school);
        if ($profile->affiliation_valid_to) {
            $events[] = [
                'date'   => $profile->affiliation_valid_to,
                'label'  => 'CBSE affiliation validity ends',
                'type'   => 'Affiliation',
                'status' => $profile->affiliation_valid_to->isPast() ? 'expired' : 'upcoming',
            ];
        }

        // 3. Recurring statutory dates → next occurrence.
        foreach (config('compliance.statutory_dates', []) as $sd) {
            $next = Carbon::create($today->year, $sd['month'], $sd['day']);
            if ($next->lt($today)) {
                $next->addYear();
            }
            $events[] = [
                'date'   => $next,
                'label'  => $sd['label'],
                'type'   => 'Statutory',
                'status' => 'upcoming',
            ];
        }

        usort($events, fn ($a, $b) => $a['date'] <=> $b['date']);

        return view('school.compliance.calendar', [
            'events' => $events,
            'today'  => $today,
        ]);
    }
}
