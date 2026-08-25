<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Attendance;

use App\Http\Controllers\Controller;
use App\Models\QrScanAudit;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read-only evidence viewer for the QR scanner's audit trail (`qr_scan_audits`).
 *
 * Every scan decision the staff-app scanner made — accepted AND denied — is here
 * with who scanned, on what device, from where. This is what a dispute ("was the
 * child at school that morning?", "who marked this?") is answered from, so it is a
 * dedicated, filterable, exportable screen rather than buried in the punch report.
 * School-scoped automatically via QrScanAudit's BelongsToSchool.
 */
class QrScanAuditController extends Controller
{
    /** Machine reason → human label for the denied column. */
    private const REASONS = [
        'cannot_self_mark'      => 'Blocked: own card',
        'staff_not_allowed'     => 'Blocked: staff marking',
        'out_of_scope'          => 'Blocked: out of scope',
        'mock_location'         => 'Blocked: fake GPS',
        'location_required'     => 'Blocked: no location',
        'campus_not_configured' => 'Blocked: campus not set',
        'off_campus'            => 'Blocked: off campus',
        'stale_scan'            => 'Blocked: stale/late scan',
    ];

    public function index(Request $request): \Illuminate\View\View
    {
        [$from, $to, $outcome, $targetType, $reason, $search] = $this->filters($request);

        $query = $this->baseQuery($from, $to, $outcome, $targetType, $reason, $search);

        $summary = [
            'total'    => (clone $query)->count(),
            'accepted' => (clone $query)->where('outcome', 'accepted')->count(),
            'denied'   => (clone $query)->where('outcome', 'denied')->count(),
            'mock'     => (clone $query)->where('is_mocked', true)->count(),
            'offcampus'=> (clone $query)->where('reason', 'off_campus')->count(),
            'selfmark' => (clone $query)->where('reason', 'cannot_self_mark')->count(),
        ];

        $audits = $query->orderByDesc('created_at')->paginate(50)->withQueryString();

        $this->hydrateNames($audits->getCollection());

        return view('school.attendance.qr.audit', [
            'audits'     => $audits,
            'summary'    => $summary,
            'from'       => $from->format('Y-m-d'),
            'to'         => $to->format('Y-m-d'),
            'outcome'    => $outcome,
            'targetType' => $targetType,
            'reason'     => $reason,
            'search'     => $search,
            'reasons'    => self::REASONS,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$from, $to, $outcome, $targetType, $reason, $search] = $this->filters($request);

        $rows = $this->baseQuery($from, $to, $outcome, $targetType, $reason, $search)
            ->orderByDesc('created_at')->get();
        $this->hydrateNames($rows);

        $filename = 'qr_scan_audit_' . $from->format('Ymd') . '_to_' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Time', 'Outcome', 'Result / Reason', 'Operator', 'Target', 'Type', 'Mode', 'Device', 'IP', 'Latitude', 'Longitude', 'Mock GPS', 'Scanned At']);
            foreach ($rows as $r) {
                fputcsv($handle, [
                    optional($r->created_at)->format('Y-m-d H:i:s'),
                    ucfirst($r->outcome),
                    $r->outcome === 'denied' ? (self::REASONS[$r->reason] ?? $r->reason) : $r->result,
                    $r->operator_name ?? ('#' . $r->operator_id),
                    $r->target_name ?? ($r->target_id ? '#' . $r->target_id : '—'),
                    ucfirst((string) $r->target_type),
                    $r->scan_mode,
                    $r->device_uuid,
                    $r->ip,
                    $r->latitude,
                    $r->longitude,
                    $r->is_mocked ? 'YES' : 'no',
                    optional($r->scanned_at)->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Retention purge — delete audit rows OLDER than a chosen window. Deliberately
     * NOT a wipe-all: this is an evidence trail, so recent decisions can never be
     * cleared (the minimum window is 30 days) and the purge itself is logged. Admin
     * only (route gated on qr_attendance.audit) and school-scoped by BelongsToSchool.
     */
    public function purge(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'older_than_days' => 'required|integer|in:30,90,180,365',
        ]);

        $days   = (int) $validated['older_than_days'];
        $cutoff = Carbon::now()->subDays($days);

        $query = QrScanAudit::where('created_at', '<', $cutoff);
        $count = (clone $query)->count();
        $query->delete();

        // Meta-audit: who cleared what, so a purge is itself accountable.
        Log::channel(config('logging.default'))->warning('qr_scan_audit.purged', [
            'school_id'       => (int) Auth::user()->school_id,
            'operator_id'     => (int) Auth::user()->id,
            'older_than_days' => $days,
            'cutoff'          => $cutoff->toIso8601String(),
            'deleted'         => $count,
        ]);

        return back()->with('status', "Cleared {$count} audit " . Str::plural('record', $count) . " older than {$days} days.");
    }

    /**
     * Full wipe — delete EVERY audit row for this school. Separate from the retention
     * purge and clearly labelled "test data": intended for setup/testing, not routine
     * use. Requires an explicit confirmation checkbox, is admin-only and logged.
     */
    public function wipe(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['confirm' => 'accepted']);

        $count = QrScanAudit::query()->count(); // school-scoped by BelongsToSchool
        QrScanAudit::query()->delete();

        Log::channel(config('logging.default'))->warning('qr_scan_audit.wiped', [
            'school_id'   => (int) Auth::user()->school_id,
            'operator_id' => (int) Auth::user()->id,
            'deleted'     => $count,
        ]);

        return back()->with('status', "Deleted ALL {$count} scan audit " . Str::plural('record', $count) . '.');
    }

    // ── helpers ────────────────────────────────────────────────────────────────

    /** @return array{0:Carbon,1:Carbon,2:string,3:string,4:?string,5:?string} */
    private function filters(Request $request): array
    {
        $from = $request->filled('date_from')
            ? Carbon::parse($request->get('date_from'))->startOfDay()
            : Carbon::today()->subDays(7)->startOfDay();
        $to = $request->filled('date_to')
            ? Carbon::parse($request->get('date_to'))->endOfDay()
            : Carbon::today()->endOfDay();

        $outcome    = in_array($request->get('outcome'), ['accepted', 'denied'], true) ? $request->get('outcome') : 'all';
        $targetType = in_array($request->get('target_type'), ['student', 'staff'], true) ? $request->get('target_type') : 'all';
        $reason     = $request->filled('reason') && isset(self::REASONS[$request->get('reason')]) ? $request->get('reason') : null;
        $search     = $request->filled('search') ? trim((string) $request->get('search')) : null;

        return [$from, $to, $outcome, $targetType, $reason, $search];
    }

    private function baseQuery(Carbon $from, Carbon $to, string $outcome, string $targetType, ?string $reason, ?string $search)
    {
        $query = QrScanAudit::query()
            ->whereBetween('created_at', [$from, $to]);

        if ($outcome !== 'all') {
            $query->where('outcome', $outcome);
        }
        if ($targetType !== 'all') {
            $query->where('target_type', $targetType);
        }
        if ($reason) {
            $query->where('reason', $reason);
        }
        if ($search) {
            // Operator name, or a numeric target id, or a device uuid fragment.
            $operatorIds = User::where('name', 'like', "%{$search}%")->pluck('id');
            $query->where(function ($q) use ($search, $operatorIds) {
                $q->whereIn('operator_id', $operatorIds)
                    ->orWhere('device_uuid', 'like', "%{$search}%");
                if (ctype_digit($search)) {
                    $q->orWhere('target_id', (int) $search);
                }
            });
        }

        return $query;
    }

    /** Batch-resolve operator + target display names onto the rows (no N+1). */
    private function hydrateNames($rows): void
    {
        $operatorIds = $rows->pluck('operator_id')->filter()->unique()->all();
        $operators = User::whereIn('id', $operatorIds)->pluck('name', 'id');

        $studentIds = $rows->where('target_type', 'student')->pluck('target_id')->filter()->unique()->all();
        $staffIds   = $rows->where('target_type', 'staff')->pluck('target_id')->filter()->unique()->all();

        $students = Student::whereIn('id', $studentIds)->get()->keyBy('id');
        $staff    = Staff::whereIn('id', $staffIds)->with('user')->get()->keyBy('id');

        foreach ($rows as $r) {
            $r->operator_name = $operators[$r->operator_id] ?? null;
            if ($r->target_type === 'student') {
                $r->target_name = optional($students->get($r->target_id))->full_name;
            } elseif ($r->target_type === 'staff') {
                $r->target_name = optional(optional($staff->get($r->target_id))->user)->name;
            } else {
                $r->target_name = null;
            }
        }
    }
}
