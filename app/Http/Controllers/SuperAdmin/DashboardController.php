<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\Staff;
use App\Models\SubscriptionOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        // A Group/Branch admin gets a completely different screen: their own
        // branches side by side, with no platform revenue, server metrics or
        // error log — none of which is theirs to see.
        if (auth()->user()?->is_restricted_admin) {
            return $this->branchDashboard();
        }

        // NOTE: the cache key MUST be per-user. gatherDashboardData() runs
        // school-scoped queries, so a single shared key let whichever admin
        // loaded first publish their view of the platform to everyone else.
        $data = Cache::remember($this->cacheKey('data'), 600, function () {
            return $this->gatherDashboardData();
        });

        // Server/DB metrics refresh every minute — the information_schema
        // size query is too slow to run on every dashboard load.
        $metrics = Cache::remember('superadmin_dashboard_server_metrics_root', 60, function () {
            $serverStats = $this->getServerStats();
            return [
                'serverStats' => $serverStats,
                'dbStats' => $this->getDatabaseAnalytics(),
                'capacityStats' => $this->getCapacityEstimates($serverStats),
            ];
        });
        $data['serverStats'] = $metrics['serverStats'];
        $data['dbStats'] = $metrics['dbStats'];
        $data['capacityStats'] = $metrics['capacityStats'];
        $data['liveProtocol'] = $this->getLiveProtocol();
        $data['recentErrors'] = $this->getRecentErrors();

        // Pending Actions
        $data['pendingOrders'] = SubscriptionOrder::with(['school:id,name', 'plan:id,name'])
            ->where('status', 'pending')->latest()->take(6)->get();
        $data['pendingOrdersCount'] = SubscriptionOrder::where('status', 'pending')->count();

        return view('superadmin.dashboard', $data);
    }

    /**
     * Dashboard caches are per-user because every underlying query runs through
     * SchoolScope. Two superadmins with different school assignments must never
     * share a cache entry.
     */
    private function cacheKey(string $suffix): string
    {
        return 'superadmin_dashboard_' . $suffix . '_u' . auth()->id();
    }

    /**
     * The Group/Branch admin dashboard: one row per assigned school, plus the
     * combined roll-up across all of them.
     */
    private function branchDashboard()
    {
        $data = Cache::remember($this->cacheKey('branch'), 300, function () {
            return $this->gatherBranchData();
        });

        return view('superadmin.dashboard-branch', $data);
    }

    /**
     * Per-branch metrics for the schools this admin manages.
     *
     * Every model touched here carries SchoolScope, so the queries are already
     * limited to the assigned schools — the explicit school_id filters below
     * are per-branch breakdowns, not the security boundary.
     */
    private function gatherBranchData()
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $schools = School::withCount([
            'students' => fn ($q) => $q->where('status', 'active'),
            'staff'    => fn ($q) => $q->where('status', 'active'),
        ])->orderBy('name')->get();

        $schoolIds = $schools->pluck('id');

        // Fee collected this month, grouped in one query rather than per school.
        $collectedByBranch = \App\Models\FeeDeposit::whereIn('school_id', $schoolIds)
            ->whereDate('payment_date', '>=', $monthStart)
            ->groupBy('school_id')
            ->selectRaw('school_id, SUM(amount) as total')
            ->pluck('total', 'school_id');

        // Today's student attendance, again as a single grouped query. Counting
        // marked rows separately lets the UI tell "nobody turned up" apart from
        // "attendance hasn't been taken yet" — otherwise every morning shows 0%.
        $attendanceByBranch = \App\Models\StudentAttendance::whereIn('school_id', $schoolIds)
            ->whereDate('attendance_date', $today)
            ->groupBy('school_id')
            ->selectRaw("school_id, COUNT(*) as marked, SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present")
            ->get()
            ->keyBy('school_id');

        $branches = $schools->map(function ($school) use ($collectedByBranch, $attendanceByBranch) {
            $students = $school->students_count;
            $row      = $attendanceByBranch[$school->id] ?? null;
            $marked   = (int) ($row->marked ?? 0);
            $present  = (int) ($row->present ?? 0);

            return [
                'id'               => $school->id,
                'name'             => $school->name,
                'status'           => $school->status,
                'currency'         => $school->currency_symbol ?? '',
                'students'         => $students,
                'staff'            => $school->staff_count,
                'present'          => $present,
                'attendance_taken' => $marked > 0,
                'attendance_pct'   => ($marked > 0 && $students > 0)
                    ? round(($present / $students) * 100)
                    : null,
                'collected_month'  => (float) ($collectedByBranch[$school->id] ?? 0),
                'expires_at'       => $school->subscription_ends_at,
            ];
        });

        return [
            'branches'       => $branches,
            'totalBranches'  => $branches->count(),
            'totalStudents'  => $branches->sum('students'),
            'totalStaff'     => $branches->sum('staff'),
            'totalCollected' => $branches->sum('collected_month'),
            // Mixed currencies across branches can't be summed honestly — only
            // show a combined figure when every branch shares one symbol.
            'sharedCurrency' => $branches->pluck('currency')->unique()->count() === 1
                ? ($branches->first()['currency'] ?? '')
                : null,
            'attendanceToday' => $branches->sum('present'),
            'recentLogins'   => LoginLog::with(['user', 'school'])
                ->latest('login_at')->take(10)->get(),
        ];
    }

    private function gatherDashboardData()
    {
        $totalSchools = School::count();
        $totalStudents = Student::count();
        $totalStaff = Staff::count();
        $totalUsers = User::where('user_type', '!=', 'superadmin')->count();

        $onlineUsers = $this->getOnlineUserCount();

        $totalRevenue = SubscriptionOrder::where('status', 'successful')->sum('amount');
        $monthlyRevenue = SubscriptionOrder::where('status', 'successful')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        // Revenue Trend (Last 6 Months)
        $revenueTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $amount = SubscriptionOrder::where('status', 'successful')
                ->whereMonth('created_at', $month->month)
                ->whereYear('created_at', $month->year)
                ->sum('amount');
            $revenueTrend[] = ['month' => $month->format('M'), 'amount' => $amount];
        }

        // MRR month-over-month delta from the trend series (last = current month,
        // second-to-last = previous). Null when there is no base to compare against.
        $prevMonthRevenue = $revenueTrend[4]['amount'] ?? 0;
        $mrrDelta = $prevMonthRevenue > 0
            ? (int) round((($monthlyRevenue - $prevMonthRevenue) / $prevMonthRevenue) * 100)
            : null;

        // Active vs Inactive Subscriptions Profile
        $activeSubs = School::where('status', 'active')->count();
        $inactiveSubs = School::where('status', '!=', 'active')->count();

        // Platform Insights (Top 10 lists)
        $topSchoolsByUser = School::withCount('users')->orderBy('users_count', 'desc')->take(10)->get(['id', 'name', 'email', 'phone', 'users_count']);
        $newestSchools = School::orderBy('created_at', 'desc')->take(10)->get(['id', 'name', 'email', 'phone', 'created_at', 'status']);
        $expiringSchools = School::whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '>', now())
            ->orderBy('subscription_ends_at', 'asc')
            ->take(10)
            ->get(['id', 'name', 'email', 'phone', 'subscription_ends_at']);

        return [
            'totalSchools' => $totalSchools,
            'totalStudents' => $totalStudents,
            'totalStaff' => $totalStaff,
            'totalUsers' => $totalUsers,
            'onlineUsers' => $onlineUsers,
            'totalRevenue' => $totalRevenue,
            'monthlyRevenue' => $monthlyRevenue,
            'mrrDelta' => $mrrDelta,
            'revenueTrend' => $revenueTrend,
            'activeSubs' => $activeSubs,
            'inactiveSubs' => $inactiveSubs,
            'topSchoolsByUser' => $topSchoolsByUser,
            'newestSchools' => $newestSchools,
            'expiringSchools' => $expiringSchools,
        ];
    }

    private function getLiveProtocol()
    {
        // Combine latest creations into a timeline
        $schools = School::latest()->take(5)->get()->map(function($item) {
            return [
                'type' => 'school', 
                'title' => 'New School Registered', 
                'desc' => $item->name, 
                'time' => $item->created_at, 
                'time_label' => $item->created_at->format('M d, Y - h:i A'),
                'color' => 'success', 
                'icon' => 'fas fa-university'
            ];
        });
        
        $orders = SubscriptionOrder::latest()->take(5)->get()->map(function($item) {
            $statusColor = $item->status === 'successful' ? 'success' : ($item->status === 'failed' ? 'danger' : 'warning');
            return [
                'type' => 'payment', 
                'title' => 'Subscription Payment', 
                'desc' => platform_currency_symbol() . "{$item->amount} ({$item->status})",
                'time' => $item->created_at, 
                'time_label' => $item->created_at->format('M d, Y - h:i A'),
                'color' => $statusColor, 
                'icon' => 'fas fa-money-bill'
            ];
        });

        $users = User::where('user_type', 'school_admin')->latest()->take(5)->get()->map(function($item) {
            return [
                'type' => 'user', 
                'title' => 'New Admin Created', 
                'desc' => $item->email, 
                'time' => $item->created_at, 
                'time_label' => $item->created_at->format('M d, Y - h:i A'),
                'color' => 'info', 
                'icon' => 'fas fa-user-plus'
            ];
        });

        $logins = LoginLog::with('user')->latest()->take(10)->get()->map(function($item) {
            $userName = $item->user?->name ?? 'Unknown User';
            $userType = $item->user?->user_type ?? 'User';
            $roleLabel = ucfirst(str_replace('_', ' ', $userType));

            return [
                'type' => 'login', 
                'title' => 'User Logged In', 
                'desc' => "{$userName} ({$roleLabel})", 
                'time' => $item->login_at, 
                'time_label' => $item->login_at?->format('M d, Y - h:i A') ?? 'N/A',
                'color' => 'primary', 
                'icon' => 'fas fa-key'
            ];
        });

        $protocol = $schools->concat($orders)->concat($users)->concat($logins)->sortByDesc('time')->take(10)->values();
        return $protocol;
    }

    public function getLiveActivity()
    {
        return response()->json([
            'status' => 'success',
            'onlineUsers' => $this->getOnlineUserCount(),
            'liveProtocol' => $this->getLiveProtocol()
        ]);
    }

    private function getOnlineUserCount()
    {
        $onlineUsers = 0;
        $driver = config('session.driver');
        if ($driver === 'database') {
            try {
                $onlineUsers = DB::table('sessions')->where('last_activity', '>', now()->subMinutes(5)->getTimestamp())->count();
            } catch (\Throwable $e) {}
        } elseif ($driver === 'redis' || config('cache.default') === 'redis') {
            try {
                $onlineUsers = \Illuminate\Support\Facades\Redis::zcount('online_users', time() - 300, '+inf');
            } catch (\Throwable $e) {}
        }
        return $onlineUsers;
    }

    private function getRecentErrors()
    {
        // Tail-read only: log files grow to hundreds of MB in production,
        // so never load the whole file. Cached to keep dashboard loads cheap.
        return Cache::remember('superadmin.dashboard.recent_errors', 60, function () {
            $logFile = $this->latestLogFile();
            if ($logFile === null) {
                return [];
            }

            $tail = $this->tailFile($logFile, 64 * 1024);
            if ($tail === '') {
                return [];
            }

            // Split into log entries: each starts with "[YYYY-MM-DD HH:MM:SS]".
            // The first fragment may be a truncated entry — drop it.
            $entries = preg_split('/^(?=\[\d{4}-\d{2}-\d{2}[^\]]*\])/m', $tail, -1, PREG_SPLIT_NO_EMPTY);
            if (!empty($entries) && !preg_match('/^\[\d{4}-\d{2}-\d{2}/', $entries[0])) {
                array_shift($entries);
            }

            $errors = [];
            foreach (array_reverse($entries) as $entry) {
                if (!preg_match('/^\[([^\]]+)\]\s+\w+\.ERROR:\s*(.*)$/m', $entry, $matches)) {
                    continue;
                }

                $message = trim($matches[2]);
                // Strip the JSON context blob if the message runs into it
                $bracePos = strpos($message, ' {"');
                if ($bracePos !== false) {
                    $message = substr($message, 0, $bracePos);
                }

                $errors[] = [
                    'time' => $matches[1],
                    'type' => Str::limit(Str::before($message, ':'), 30),
                    'message' => Str::limit($message, 80),
                ];

                if (count($errors) >= 5) {
                    break;
                }
            }

            return $errors;
        });
    }

    /**
     * Find the most recently modified Laravel log file
     * (supports both the single and daily channels).
     */
    private function latestLogFile(): ?string
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        $files = array_filter($files, fn ($f) => is_readable($f) && filesize($f) > 0);
        if (empty($files)) {
            return null;
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return $files[0];
    }

    /**
     * Read at most $bytes from the end of a file without loading the rest.
     */
    private function tailFile(string $path, int $bytes): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }

        try {
            $size = filesize($path);
            if ($size === false || $size === 0) {
                return '';
            }

            $offset = max(0, $size - $bytes);
            fseek($handle, $offset);

            return (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }
    }

    private function getServerStats()
    {
        $diskTotal = disk_total_space(base_path());
        $diskFree = disk_free_space(base_path());
        $diskUsed = $diskTotal - $diskFree;
        $diskUsagePercent = ($diskTotal > 0) ? round(($diskUsed / $diskTotal) * 100) : 0;

        $memoryUsagePercent = 0;
        $totalRamGB = 'N/A';
        
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'LIN' && @is_readable('/proc/meminfo')) {
            try {
                $meminfo = file_get_contents('/proc/meminfo');
                preg_match('/MemTotal:\s+(\d+)/', $meminfo, $total_matches);
                preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $available_matches);
                
                if (isset($total_matches[1]) && isset($available_matches[1])) {
                    $memTotal = (float)$total_matches[1];
                    $memAvailable = (float)$available_matches[1];
                    $memUsed = $memTotal - $memAvailable;
                    $memoryUsagePercent = ($memTotal > 0) ? round(($memUsed / $memTotal) * 100) : 0;
                    $totalRamGB = round($memTotal / 1024 / 1024, 1) . ' GB';
                }
            } catch (\Exception $e) {}
        }

        return [
            'diskUsage' => $diskUsagePercent,
            'diskTotal' => round($diskTotal / (1024**3), 2) . ' GB',
            'diskUsed' => round($diskUsed / (1024**3), 2) . ' GB',
            'memoryUsage' => $memoryUsagePercent,
            'totalRam' => $totalRamGB,
        ];
    }

    private function getDatabaseAnalytics()
    {
        try {
            $dbName = DB::connection()->getDatabaseName();
            $sizeQuery = DB::select("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = ?", [$dbName]);
            return [
                'status' => 'online',
                'size_mb' => $sizeQuery[0]->size_mb ?? 0,
                'name' => $dbName
            ];
        } catch (\Exception $e) {
            return ['status' => 'offline', 'size_mb' => 0, 'name' => 'Disconnected'];
        }
    }

    private function getCapacityEstimates($serverStats)
    {
        $mbPerRequest = 30; // standard laravel req
        $rawRam = (float) $serverStats['totalRam'];
        if ($rawRam <= 0) $rawRam = 2.0; 
        
        $totalRamMb = $rawRam * 1024;
        $availableRamForApp = max(0, $totalRamMb - 500);
        $maxSafeRps = round($availableRamForApp / $mbPerRequest);
        
        return [
            'max_rps' => $maxSafeRps,
            'load_factor' => ($serverStats['memoryUsage'] > 85) ? 'Critical' : (($serverStats['memoryUsage'] > 60) ? 'Moderate' : 'Optimal'),
        ];
    }
}
