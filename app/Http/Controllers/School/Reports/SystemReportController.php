<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SystemReportController extends Controller
{
    /**
     * Display a filtered list of user login logs for the school.
     */
    public function loginReport(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        
        $query = LoginLog::with(['user'])->where('school_id', $schoolId)->latest('login_at');

        // Apply Filters
        if ($request->filled('user_type')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('user_type', $request->user_type);
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('login_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('login_at', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('user', function($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(50)->withQueryString();

        return view('school.reports.system.logins', compact('logs'));
    }

    /**
     * Internal proxy to resolve IP location to bypass Mixed Content (HTTPS/HTTP) blocks.
     */
    public function resolveIp($ip)
    {
        // Cache the result for 24 hours to avoid repetitive API hits
        return \Illuminate\Support\Facades\Cache::remember("ip_loc_{$ip}", 86400, function() use ($ip) {
            try {
                // Use Http client with a short timeout
                $response = \Illuminate\Support\Facades\Http::timeout(3)->get("http://ip-api.com/json/{$ip}");
                return $response->json();
            } catch (\Exception $e) {
                return ['status' => 'fail'];
            }
        });
    }

    /**
     * Export the filtered logs to CSV.
     */
    public function exportLogins(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $query = LoginLog::with(['user'])->where('school_id', $schoolId)->latest('login_at');

        // Apply same filters
        if ($request->filled('user_type')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('user_type', $request->user_type);
            });
        }
        if ($request->filled('start_date')) $query->whereDate('login_at', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('login_at', '<=', $request->end_date);
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('user', function($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                })->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $filename = "login_audit_report_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function() use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Date & Time', 'Name', 'Email', 'Role', 'IP Address', 'Browser', 'OS']);

            $count = 0;
            $query->chunk(500, function($logs) use ($handle, &$count) {
                foreach ($logs as $log) {
                    $ua = $log->user_agent;
                    $browser = 'Unknown';
                    $os = 'Unknown';
                    
                    if (strpos($ua, 'Windows') !== false) $os = 'Windows';
                    elseif (strpos($ua, 'Android') !== false) $os = 'Android';
                    elseif (strpos($ua, 'iPhone') !== false || strpos($ua, 'iPad') !== false) $os = 'iOS';
                    elseif (strpos($ua, 'Macintosh') !== false) $os = 'macOS';
                    elseif (strpos($ua, 'Linux') !== false) $os = 'Linux';

                    if (strpos($ua, 'Chrome') !== false) $browser = 'Chrome';
                    elseif (strpos($ua, 'Firefox') !== false) $browser = 'Firefox';
                    elseif (strpos($ua, 'Safari') !== false) $browser = 'Safari';
                    elseif (strpos($ua, 'Edge') !== false) $browser = 'Edge';

                    fputcsv($handle, [
                        ++$count,
                        $log->login_at ? $log->login_at->format('Y-m-d H:i:s') : 'N/A',
                        $log->user->name ?? 'Deleted User',
                        $log->user->email ?? 'N/A',
                        ucfirst(str_replace('_', ' ', $log->user->user_type ?? 'Unknown')),
                        $log->ip_address ?? '-',
                        $browser,
                        $os
                    ]);
                }
            });

            fclose($handle);
        }, $filename);
    }
}
