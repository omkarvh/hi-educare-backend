<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Cctv;

use App\Http\Controllers\Controller;
use App\Models\Cctv\CctvViewLog;
use App\Models\School\BiometricDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The CCTV access log — the answer to "who has been watching?".
 *
 * Gated by its own `cctv.logs.view` permission because the log is itself
 * sensitive: it reveals which staff member watched which room and for how long.
 *
 * Every viewer type appears here, admins included. An audit that exempts the
 * most privileged viewer is not an audit.
 */
class CctvLogController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = Auth::user()->school_id;

        $logs = CctvViewLog::query()
            ->where('school_id', $schoolId)
            ->with(['device', 'viewer', 'student'])
            ->when($request->filled('device_id'), fn ($q) => $q->where('device_id', $request->integer('device_id')))
            ->when($request->filled('viewer_type'), fn ($q) => $q->where('viewer_type', $request->string('viewer_type')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('started_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('started_at', '<=', $request->date('to')))
            ->latest('started_at')
            ->paginate(30)
            ->withQueryString();

        $cameras = BiometricDevice::query()
            ->where('school_id', $schoolId)
            ->cameras()
            ->orderBy('name')
            ->get(['id', 'name', 'location']);

        // Headline numbers for the last 7 days — enough for an admin to notice
        // "why were there 40 parent views of 5A yesterday?" without exporting.
        $since = now()->subDays(7);
        $summary = [
            'total'  => CctvViewLog::where('school_id', $schoolId)->where('started_at', '>=', $since)->count(),
            'parent' => CctvViewLog::where('school_id', $schoolId)->where('started_at', '>=', $since)
                ->where('viewer_type', CctvViewLog::VIEWER_PARENT)->count(),
            'open'   => CctvViewLog::where('school_id', $schoolId)->open()->count(),
        ];

        return view('school.cctv.logs', compact('logs', 'cameras', 'summary'));
    }
}
