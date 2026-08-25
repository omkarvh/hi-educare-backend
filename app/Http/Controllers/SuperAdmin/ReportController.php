<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use App\Models\School;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\NotificationDeliverabilityLog;

class ReportController extends Controller
{
    /**
     * Display a filtered list of user login logs.
     */
    public function loginReport(Request $request)
    {
        $schools = School::orderBy('name')->get(['id', 'name']);
        
        $query = LoginLog::with(['user', 'school'])->latest('login_at');

        // Apply Filters
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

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

        return view('superadmin.reports.logins', compact('logs', 'schools'));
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
     * Clear User Login Logs.
     */
    public function clearLogins(Request $request)
    {
        $type = $request->input('clear_type');
        $query = LoginLog::query();

        switch ($type) {
            case '7_days':
                $query->where('login_at', '<', Carbon::now()->subDays(7));
                $message = 'Logs older than 7 days have been cleared.';
                break;
            case '30_days':
                $query->where('login_at', '<', Carbon::now()->subDays(30));
                $message = 'Logs older than 30 days have been cleared.';
                break;
            case 'current_month':
                $query->where('login_at', '<', Carbon::now()->startOfMonth());
                $message = 'Logs older than the current month have been cleared.';
                break;
            case 'all':
            default:
                // Delete all logs
                $message = 'All login logs have been cleared.';
                break;
        }

        $count = $query->delete();

        return redirect()->route('superadmin.reports.logins')
                         ->with('success', "{$count} records deleted. {$message}");
    }

    /**
     * Export the filtered login logs to CSV.
     */
    public function exportLogins(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $query = LoginLog::with(['user', 'school'])->latest('login_at');

        // Apply same filters as loginReport()
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('user_type')) {
            $query->whereHas('user', function ($q) use ($request) {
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
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $filename = "login_audit_report_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Date & Time', 'Name', 'Email', 'Role', 'School', 'IP Address', 'Browser', 'OS']);

            $count = 0;
            $query->chunk(500, function ($logs) use ($handle, &$count): void {
                foreach ($logs as $log) {
                    $ua = $log->user_agent ?? '';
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
                        $log->school->name ?? 'N/A',
                        $log->ip_address ?? '-',
                        $browser,
                        $os,
                    ]);
                }
            });

            fclose($handle);
        }, $filename);
    }

    /**
     * Display a filtered list of schools with usage KPIs.
     */
    public function schoolReport(Request $request)
    {
        $plans = \App\Models\Plan::all(['id', 'name']);
        
        $query = School::with(['plan'])
            ->withCount(['students', 'staff', 'schoolClasses', 'users'])
            // Sum only successful subscription orders
            ->withSum(['subscriptions as total_revenue' => function($q) {
                $q->join('subscription_orders', 'subscriptions.provider_payment_id', '=', 'subscription_orders.provider_payment_id')
                  ->where('subscription_orders.status', 'completed');
            }], 'subscription_orders.amount');

        // Apply Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }

        if ($request->filled('expiry')) {
            $now = Carbon::now();
            if ($request->expiry == 'expired') {
                $query->where('subscription_ends_at', '<', $now);
            } elseif ($request->expiry == 'soon_7') {
                $query->whereBetween('subscription_ends_at', [$now, $now->copy()->addDays(7)]);
            } elseif ($request->expiry == 'soon_30') {
                $query->whereBetween('subscription_ends_at', [$now, $now->copy()->addDays(30)]);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('school_code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $schools = $query->paginate(50)->withQueryString();

        return view('superadmin.reports.schools', compact('schools', 'plans'));
    }

    /**
     * Export the filtered school usage report to CSV.
     */
    public function exportSchools(Request $request)
    {
        $query = School::with(['plan'])
            ->withCount(['students', 'staff', 'schoolClasses'])
            ->withSum(['subscriptions as total_revenue' => function($q) {
                $q->join('subscription_orders', 'subscriptions.provider_payment_id', '=', 'subscription_orders.provider_payment_id')
                  ->where('subscription_orders.status', 'completed');
            }], 'subscription_orders.amount');

        // Apply same filters
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('plan_id')) $query->where('plan_id', $request->plan_id);
        if ($request->filled('expiry')) {
            $now = Carbon::now();
            if ($request->expiry == 'expired') $query->where('subscription_ends_at', '<', $now);
            elseif ($request->expiry == 'soon_7') $query->whereBetween('subscription_ends_at', [$now, $now->copy()->addDays(7)]);
            elseif ($request->expiry == 'soon_30') $query->whereBetween('subscription_ends_at', [$now, $now->copy()->addDays(30)]);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('school_code', 'like', "%{$search}%");
            });
        }

        $filename = "school_usage_report_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function() use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'School Name', 'Code', 'Plan', 'Students', 'Staff', 'Classes', 'Expiry Date', 'Status', 'Total Revenue']);

            $count = 0;
            $query->chunk(500, function($schools) use ($handle, &$count) {
                foreach ($schools as $school) {
                    fputcsv($handle, [
                        ++$count,
                        $school->name,
                        $school->school_code ?? 'N/A',
                        $school->plan->name ?? 'N/A',
                        $school->students_count,
                        $school->staff_count,
                        $school->school_classes_count,
                        $school->subscription_ends_at ? $school->subscription_ends_at->format('M d, Y') : 'N/A',
                        ucfirst($school->status),
                        number_format($school->total_revenue ?? 0, 2)
                    ]);
                }
            });

            fclose($handle);
        }, $filename);
    }

    /**
     * Display a filtered list of fee collections with currency and mode clustering.
     */
    public function feesReport(Request $request)
    {
        $schools = School::all(['id', 'name']);
        
        $query = \App\Models\FeeDeposit::with(['school', 'studentFee.student'])
            ->latest('payment_date');

        // Apply Filters
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', $request->payment_mode);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('payment_date', '>=', $request->start_date);
        } else {
            // Default to start of month to prevent heavy load
            $query->whereDate('payment_date', '>=', Carbon::now()->startOfMonth());
        }

        if ($request->filled('end_date')) {
            $query->whereDate('payment_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('receipt_no', 'like', "%{$search}%")
                  ->orWhere('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('studentFee.student', function($sq) use ($search) {
                      $sq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('admission_no', 'like', "%{$search}%");
                  });
            });
        }

        // Clone query for totals before pagination
        $totalQuery = clone $query;
        $deposits = $query->paginate(50)->withQueryString();

        // Multi-Currency Aggregation
        $currencyTotals = [];
        $modeTotals = [];

        $totalQuery->get()->each(function($deposit) use (&$currencyTotals, &$modeTotals) {
            $currency = $deposit->school->currency_symbol ?? '$';
            $mode = ucfirst($deposit->payment_mode ?? 'Unknown');
            
            $currencyTotals[$currency] = ($currencyTotals[$currency] ?? 0) + $deposit->amount;
            $modeTotals[$mode] = ($modeTotals[$mode] ?? 0) + $deposit->amount;
        });

        return view('superadmin.reports.fees', compact('deposits', 'schools', 'currencyTotals', 'modeTotals'));
    }

    /**
     * Export the filtered fee collections report to CSV.
     */
    public function exportFees(Request $request)
    {
        $query = \App\Models\FeeDeposit::with(['school', 'studentFee.student'])
            ->latest('payment_date');

        // Apply same filters
        if ($request->filled('school_id')) $query->where('school_id', $request->school_id);
        if ($request->filled('payment_mode')) $query->where('payment_mode', $request->payment_mode);
        if ($request->filled('start_date')) $query->whereDate('payment_date', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('payment_date', '<=', $request->end_date);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('receipt_no', 'like', "%{$search}%")
                  ->orWhereHas('studentFee.student', function($sq) use ($search) {
                      $sq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        $filename = "fee_collection_report_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function() use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Date', 'Receipt #', 'Student Name', 'School', 'Mode', 'Amount', 'Transaction ID']);

            $count = 0;
            $query->chunk(500, function($deposits) use ($handle, &$count) {
                foreach ($deposits as $deposit) {
                    fputcsv($handle, [
                        ++$count,
                        $deposit->payment_date->format('M d, Y'),
                        $deposit->receipt_no,
                        ($deposit->studentFee->student->first_name ?? 'N/A') . ' ' . ($deposit->studentFee->student->last_name ?? ''),
                        $deposit->school->name ?? 'N/A',
                        ucfirst($deposit->payment_mode),
                        number_format($deposit->amount, 2),
                        $deposit->transaction_id ?? '-'
                    ]);
                }
            });

            fclose($handle);
        }, $filename);
    }

    /**
     * Display the Global Attendance Trends dashboard.
     */
    public function attendanceReport(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->format('Y-m-d'));
        
        // 1. 30-Day Trend Data (Platform Wide)
        $trendData = [];
        $startDate = Carbon::parse($selectedDate)->subDays(30);

        $studentAttendanceTrend = \App\Models\StudentAttendance::select(\DB::raw('attendance_date, count(*) as count'))
            ->where('status', 'Present')
            ->whereBetween('attendance_date', [$startDate, $selectedDate])
            ->groupBy('attendance_date')
            ->pluck('count', 'attendance_date');

        for ($i = 30; $i >= 0; $i--) {
            $date = Carbon::parse($selectedDate)->subDays($i)->format('Y-m-d');
            $trendData[$date] = $studentAttendanceTrend[$date] ?? 0;
        }

        // 2. School-wise Breakdown for Selected Date
        $schools = School::withCount([
            'students' => fn($q) => $q->where('status', 'active'),
            'staff' => fn($q) => $q->where('status', 'active'),
        ])->get();

        $schoolStats = [];
        foreach ($schools as $school) {
            $studentPresent = \App\Models\StudentAttendance::where('school_id', $school->id)
                ->where('attendance_date', $selectedDate)
                ->where('status', 'Present')
                ->count();

            $staffPresent = \App\Models\StaffAttendance::where('school_id', $school->id)
                ->where('attendance_date', $selectedDate)
                ->where('status', 'Present')
                ->count();

            $totalActive = $school->students_count + $school->staff_count;
            $presentTotal = $studentPresent + $staffPresent;
            
            $percentage = $totalActive > 0 ? ($presentTotal / $totalActive) * 100 : 0;

            $schoolStats[] = [
                'name' => $school->name,
                'students_total' => $school->students_count,
                'students_present' => $studentPresent,
                'staff_total' => $school->staff_count,
                'staff_present' => $staffPresent,
                'percentage' => $percentage,
            ];
        }

        return view('superadmin.reports.attendance', compact('trendData', 'schoolStats', 'selectedDate'));
    }

    /**
     * Export attendance trends for a specific date.
     */
    public function exportAttendance(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->format('Y-m-d'));
        $schools = School::withCount(['students', 'staff'])->get();

        $filename = "attendance_report_" . $selectedDate . ".csv";

        return response()->streamDownload(function() use ($schools, $selectedDate) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['School Name', 'Total Students', 'Students Present', 'Total Staff', 'Staff Present', 'Attendance %']);

            foreach ($schools as $school) {
                $studentPresent = \App\Models\StudentAttendance::where('school_id', $school->id)
                    ->where('attendance_date', $selectedDate)->where('status', 'Present')->count();

                $staffPresent = \App\Models\StaffAttendance::where('school_id', $school->id)
                    ->where('attendance_date', $selectedDate)->where('status', 'Present')->count();

                $total = $school->students_count + $school->staff_count;
                $present = $studentPresent + $staffPresent;
                $percent = $total > 0 ? round(($present / $total) * 100, 2) : 0;

                fputcsv($handle, [
                    $school->name,
                    $school->students_count,
                    $studentPresent,
                    $school->staff_count,
                    $staffPresent,
                    $percent . '%'
                ]);
            }

            fclose($handle);
        }, $filename);
    }

    /**
     * Display the Global Engagement Audit dashboard.
     */
    public function engagementReport(Request $request)
    {
        $schools = School::withCount([
            'exams', // Lifetime
            'homework',
            'notices',
            'events',
            'broadcastLogs',
            // Last 30 Days Activity
            'exams as recent_exams_count' => fn($q) => $q->where('created_at', '>=', now()->subDays(30)),
            'homework as recent_homework_count' => fn($q) => $q->where('created_at', '>=', now()->subDays(30)),
            'broadcastLogs as recent_broadcasts_count' => fn($q) => $q->where('created_at', '>=', now()->subDays(30)),
            'libraryIssues',
            'inventoryItemIssues'
        ])->get();

        $auditData = $schools->map(function($school) {
            // Seriousness Score Logic: 
            // - Every module used contributes points.
            // - Academic (Exams/Homework) weighted higher.
            $score = 0;
            if ($school->exams_count > 0) $score += 20;
            if ($school->homework_count > 0) $score += 15;
            if ($school->broadcast_logs_count > 0) $score += 15;
            if ($school->notices_count > 0) $score += 10;
            if ($school->events_count > 0) $score += 10;
            if ($school->library_issues_count > 0) $score += 15;
            if ($school->inventory_item_issues_count > 0) $score += 15;

            // Activity Bonus (Recent usage)
            if ($school->recent_exams_count > 0 || $school->recent_homework_count > 0) $score += 10;

            $status = 'Basic';
            if ($score >= 80) $status = 'Deeply Integrated';
            elseif ($score >= 50) $status = 'Active';
            elseif ($score >= 30) $status = 'Onboarding';

            return [
                'school' => $school,
                'score' => $score,
                'status' => $status,
                'academic' => $school->exams_count + $school->homework_count,
                'communication' => $school->broadcast_logs_count + $school->notices_count,
                'logistics' => $school->library_issues_count + $school->inventory_item_issues_count + $school->events_count,
                'recent_activity' => $school->recent_exams_count + $school->recent_homework_count + $school->recent_broadcasts_count
            ];
        })->sortByDesc('score');

        return view('superadmin.reports.engagement', compact('auditData'));
    }

    /**
     * Export the Engagement Audit to CSV.
     */
    public function exportEngagement()
    {
        $schools = School::withCount(['exams', 'homework', 'notices', 'events', 'broadcastLogs', 'libraryIssues', 'inventoryItemIssues'])->get();
        $filename = "engagement_audit_" . date('Y-m-d') . ".csv";

        return response()->streamDownload(function() use ($schools) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['School Name', 'Exams', 'Homework', 'Notices', 'Events', 'Broadcasts', 'Library Issues', 'Inventory Issues', 'Integration Status']);

            foreach ($schools as $school) {
                // Calculate status for CSV
                $score = ($school->exams_count ? 20 : 0) + ($school->homework_count ? 15 : 0) + ($school->broadcast_logs_count ? 15 : 0);
                $status = ($score >= 50) ? 'High' : 'Low';

                fputcsv($handle, [
                    $school->name,
                    $school->exams_count,
                    $school->homework_count,
                    $school->notices_count,
                    $school->events_count,
                    $school->broadcast_logs_count,
                    $school->library_issues_count,
                    $school->inventory_item_issues_count,
                    $status
                ]);
            }

            fclose($handle);
        }, $filename);
    }

    /**
     * Display a filtered list of communication (notification) logs.
     */
    public function communicationsReport(Request $request)
    {
        $schools = School::orderBy('name')->get(['id', 'name']);
        
        $query = NotificationDeliverabilityLog::with(['school'])->latest('created_at');

        // Apply Filters
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        } else {
            // Default to start of month to prevent heavy load
            $query->whereDate('created_at', '>=', Carbon::now()->startOfMonth());
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('recipient_email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('message_content', 'like', "%{$search}%");
            });
        }

        // Clone query for totals before pagination
        $totalQuery = clone $query;
        $logs = $query->paginate(50)->withQueryString();

        // Totals and Metrics
        // We will just do group by channel and status to avoid loading thousands of models into memory
        $metricsQuery = clone $totalQuery;
        $metrics = $metricsQuery->reorder() // Remove the latest('created_at') from the original query
                                ->selectRaw('channel, status, count(*) as count')
                                ->groupBy('channel', 'status')
                                ->get();

        $summary = [
            'total_sent' => 0,
            'total_failed' => 0,
            'channels' => []
        ];

        foreach ($metrics as $metric) {
            if ($metric->status === 'sent') {
                $summary['total_sent'] += $metric->count;
            } else {
                $summary['total_failed'] += $metric->count;
            }

            if (!isset($summary['channels'][$metric->channel])) {
                $summary['channels'][$metric->channel] = 0;
            }
            $summary['channels'][$metric->channel] += $metric->count;
        }

        return view('superadmin.reports.communications', compact('logs', 'schools', 'summary'));
    }

    /**
     * Export the filtered communication logs to CSV.
     */
    public function exportCommunications(Request $request)
    {
        $query = NotificationDeliverabilityLog::with(['school'])->latest('created_at');

        // Apply same filters
        if ($request->filled('school_id')) $query->where('school_id', $request->school_id);
        if ($request->filled('channel')) $query->where('channel', $request->channel);
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('start_date')) $query->whereDate('created_at', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('created_at', '<=', $request->end_date);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('recipient_email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('message_content', 'like', "%{$search}%");
            });
        }

        $filename = "communications_report_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function() use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Date', 'School', 'Channel', 'Recipient', 'Status', 'Subject', 'Reason']);

            $count = 0;
            $query->chunk(500, function($logs) use ($handle, &$count) {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        ++$count,
                        $log->created_at->format('M d, Y H:i:s'),
                        $log->school->name ?? 'Platform',
                        strtoupper($log->channel),
                        $log->recipient_email,
                        ucfirst($log->status),
                        $log->subject ?? '-',
                        $log->reason ?? '-'
                    ]);
                }
            });

            fclose($handle);
        }, $filename);
    }
}
