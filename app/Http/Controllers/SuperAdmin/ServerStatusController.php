<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\EnvWriter;
use App\Services\ServerMetrics;
use App\Support\ErrorId;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class ServerStatusController extends Controller
{
    /**
     * Display the server health status page for the platform owner.
     *
     * @return View
     */
    public function index(ServerMetrics $metricsService): View
    {
        $checkResults = null;

        try {
            // Check if class exists safely without use statement crashing the file
            if (class_exists(\Spatie\Health\ResultStores\ResultStore::class) && app()->bound(\Spatie\Health\ResultStores\ResultStore::class)) {
                $resultStore = app(\Spatie\Health\ResultStores\ResultStore::class);
                $checkResults = $resultStore->latestResults();
            }
        } catch (\Throwable $e) {
            $checkResults = null;
        }

        // Check if the public storage link is genuinely in place. Junction-aware:
        // is_link()/file_exists() misreport a Windows junction (see SystemCompatibility).
        $storageIsLinked = \App\Services\SystemCompatibility::storageLinkState() === 'linked';

        // Server + DB metrics come from the shared ServerMetrics service (cached
        // 60s) so the Server Health page reads exactly the same numbers.
        $bundle = $metricsService->cachedBundle();
        $serverStats = $bundle['serverStats'];
        $dbStats = $bundle['dbStats'];
        $capacityStats = $metricsService->capacityEstimates($serverStats);

        // Get updater info (PHP limits, version)
        $updaterInfo = $this->getUpdaterInfo();

        // Note: the .env editor moved to the Server Settings page (Infrastructure
        // controller) — the guided editor there is the single source of truth.
        return view('superadmin.server-status', [
            'checkResults' => $checkResults,
            'checkError' => $checkResults === null ? 'Health Check system is not configured or failed to load.' : null,
            'storageIsLinked' => $storageIsLinked,
            'serverStats' => $serverStats,
            'dbStats' => $dbStats,
            'capacityStats' => $capacityStats,
            'updaterInfo' => $updaterInfo,
        ]);
    }

    /**
     * Get basic server stats (CPU, RAM, Disk).
     * Adapted for broad compatibility.
     */
    private function getServerStats()
    {
        // 1. Disk Usage
        $diskTotal = disk_total_space(base_path());
        $diskFree = disk_free_space(base_path());
        $diskUsed = $diskTotal - $diskFree;
        $diskUsagePercent = ($diskTotal > 0) ? round(($diskUsed / $diskTotal) * 100) : 0;

        // 2. RAM Usage — null means "not measurable on this server".
        //    Never substitute a fake number: it feeds the capacity estimator
        //    and misleading figures become support tickets.
        $memoryUsagePercent = null;
        $totalRamGB = null;

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'LIN' && @is_readable('/proc/meminfo')) {
            try {
                $meminfo = file_get_contents('/proc/meminfo');
                preg_match('/MemTotal:\s+(\d+)/', $meminfo, $total_matches);
                preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $available_matches);

                if (isset($total_matches[1]) && isset($available_matches[1])) {
                    $memTotal = (float)$total_matches[1];
                    $memAvailable = (float)$available_matches[1];
                    $memUsed = $memTotal - $memAvailable;
                    $memoryUsagePercent = ($memTotal > 0) ? round(($memUsed / $memTotal) * 100) : null;
                    $totalRamGB = round($memTotal / 1024 / 1024, 1) . ' GB';
                }
            } catch (\Exception $e) { /* Ignore */ }
        } elseif (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $win = $this->getWindowsMemoryStats();
            if ($win !== null) {
                $memoryUsagePercent = $win['percent'];
                $totalRamGB = $win['total_gb'] . ' GB';
            }
        }

        // 3. CPU Load — sys_getloadavg() is a load average, not a percentage.
        $cpuLoad = null;
        if (function_exists('sys_getloadavg')) {
            $load = @sys_getloadavg();
            if (is_array($load) && isset($load[0])) {
                $cpuLoad = round($load[0], 2) . ' (1m avg)';
            }
        }

        // 4. Installed Extensions
        $extensions = get_loaded_extensions();
        sort($extensions);

        return [
            'diskUsage' => $diskUsagePercent,
            'diskTotal' => round($diskTotal / (1024**3), 2) . ' GB',
            'diskUsed' => round($diskUsed / (1024**3), 2) . ' GB',
            'memoryUsage' => $memoryUsagePercent,
            'totalRam' => $totalRamGB ?? 'N/A',
            'cpuLoad' => $cpuLoad ?? 'Not measurable',
            'phpVersion' => phpversion(),
            'extensions' => $extensions,
        ];
    }

    /**
     * RAM stats on Windows via CIM (dev machines / Windows hosting).
     * Returns null when shell access is unavailable — callers must treat
     * that as "not measurable", not zero.
     *
     * @return array{percent: int, total_gb: float}|null
     */
    private function getWindowsMemoryStats(): ?array
    {
        if (!function_exists('shell_exec')) {
            return null;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('shell_exec', $disabled, true)) {
            return null;
        }

        try {
            $json = @shell_exec('powershell -NoProfile -Command "Get-CimInstance Win32_OperatingSystem | Select-Object TotalVisibleMemorySize,FreePhysicalMemory | ConvertTo-Json"');
            $data = json_decode((string) $json, true);

            if (!is_array($data) || empty($data['TotalVisibleMemorySize'])) {
                return null;
            }

            $totalKb = (float) $data['TotalVisibleMemorySize'];
            $freeKb = (float) ($data['FreePhysicalMemory'] ?? 0);

            return [
                'percent' => (int) round((($totalKb - $freeKb) / $totalKb) * 100),
                'total_gb' => round($totalKb / 1024 / 1024, 1),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Retrieve deep analytics directly from MySQL Information Schema.
     */
    private function getDatabaseAnalytics()
    {
        try {
            $dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
            
            // 1. Get raw sizes in MB
            $sizeQuery = \Illuminate\Support\Facades\DB::select("
                SELECT 
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ", [$dbName]);

            // 2. Get total rows
            $rowsQuery = \Illuminate\Support\Facades\DB::select("
                SELECT SUM(table_rows) AS total_rows 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ", [$dbName]);

            // 3. Version info
            $versionResult = \Illuminate\Support\Facades\DB::select("SELECT VERSION() AS version");
            $version = $versionResult[0]->version ?? 'Unknown';

            $sizeMb = $sizeQuery[0]->size_mb ?? 0;
            $totalRows = $rowsQuery[0]->total_rows ?? 0;
            
            return [
                'status' => 'online',
                'size_mb' => $sizeMb,
                'total_rows' => $totalRows,
                'version' => $version,
                'name' => $dbName
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'offline',
                'size_mb' => 0,
                'total_rows' => 0,
                'version' => 'N/A',
                'name' => 'Disconnected'
            ];
        }
    }

    /**
     * Compute estimated traffic ceilings using Laravel heuristics.
     */
    private function getCapacityEstimates($serverStats)
    {
        // Default base heuristic: 30MB of RAM needed per heavy Laravel request.
        $mbPerRequest = 30;

        // Parse total RAM from the server stats (e.g. "4.1 GB")
        $rawRam = (float) $serverStats['totalRam'];
        if ($rawRam <= 0) {
            // RAM not measurable — refuse to estimate rather than invent
            // numbers customers will treat as a guarantee.
            return ['available' => false];
        }

        $totalRamMb = $rawRam * 1024;
        
        // Assume OS / DB / Web server takes a fixed 500MB baseline
        $availableRamForApp = max(0, $totalRamMb - 500);

        // Theoretical Max Requests Per Second (RPS) based purely on RAM bottleneck
        $maxSafeRps = round($availableRamForApp / $mbPerRequest);

        // Concurrent users = people interacting with the site. Not all click at the same second.
        // Assuming average user clicks a page once every 10 seconds.
        $maxConcurrentUsers = $maxSafeRps * 10;

        // Calculate load penalty
        $currentRamUsage = (float) ($serverStats['memoryUsage'] ?? 0); // %
        $loadFactor = ($currentRamUsage > 85) ? 'Critical - System Struggling' : (($currentRamUsage > 60) ? 'Moderate Load' : 'Optimal Capacity');

        return [
            'available' => true,
            'total_ram_mb' => $totalRamMb,
            'max_rps' => $maxSafeRps,
            'max_concurrent_users' => $maxConcurrentUsers,
            'load_factor' => $loadFactor,
            'current_ram_percent' => $currentRamUsage,
            'free_ram_percent' => 100 - $currentRamUsage,
            'request_cost_mb' => $mbPerRequest
        ];
    }

    /**
     * Attempt to create the storage symbolic link via an Artisan command.
     */
    public function createStorageLink(): RedirectResponse
    {
        $state = \App\Services\SystemCompatibility::storageLinkState();

        if ($state === 'linked') {
            return back()->with('warning', 'The storage link already exists. No action was taken.');
        }

        try {
            // A ghost folder must be cleared first, otherwise storage:link fails
            // because the path already exists. clearStoragePath() is junction-safe.
            if ($state === 'ghost') {
                \App\Services\SystemCompatibility::clearStoragePath();
            }

            Artisan::call('storage:link');
            $output = Artisan::output();
            return back()->with('success', "Storage link command executed successfully. Output: {$output}");
        } catch (\Exception $e) {
            return back()->with('error', ErrorId::userMessage('creating the storage link', $e) . ' Tip: check file permissions or ask your host to enable the symlink() function.');
        }
    }

    /**
     * Clear application caches via Artisan.
     */
    public function clearCache(): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');
            return back()->with('success', 'Application cache cleared successfully!');
        } catch (\Exception $e) {
            return back()->with('error', ErrorId::userMessage('clearing the application cache', $e));
        }
    }

    /**
     * Clear config cache specifically.
     */
    public function clearConfig(): RedirectResponse
    {
        try {
            Artisan::call('config:clear');
            return back()->with('success', 'Config cache cleared successfully!');
        } catch (\Exception $e) {
            return back()->with('error', ErrorId::userMessage('clearing the config cache', $e));
        }
    }

    /**
     * Run the scheduler manually (for testing).
     */
    public function runScheduler(): RedirectResponse
    {
        try {
            Artisan::call('schedule:run');
            $output = Artisan::output();
            if (empty($output)) {
                $output = "No pending scheduled commands were found to run.";
            }
            return back()->with('success', "Scheduler executed. Output: " . $output);
        } catch (\Exception $e) {
            return back()->with('error', ErrorId::userMessage('running the scheduler', $e));
        }
    }
    /**
     * Run the biometric attendance processing job manually.
     */
    public function processBiometric(): RedirectResponse
    {
        try {
            Artisan::call('attendance:process-biometric');
            $output = Artisan::output();
            return back()->with('success', "Biometric processing finished. Output: " . $output);
        } catch (\Exception $e) {
            return back()->with('error', ErrorId::userMessage('processing biometric data', $e));
        }
    }

    /**
     * Execute a deep system diagnostic for the 1-Click Troubleshooter.
     * Optionally shares anonymous deployment data with ProjectWorlds CRM.
     */
    public function runDiagnostics(Request $request): JsonResponse
    {
        $shareAnalytics = $request->boolean('share_analytics', false);
        $diagnostics = [];

        // 1. Environment Security Checks (Read physical file to bypass 'php artisan serve' caching anomalies)
        $envFile = app()->environmentFilePath();
        $envContent = file_exists($envFile) ? file_get_contents($envFile) : '';

        $isProduction = preg_match('/^APP_ENV=production$/m', $envContent);
        $isDebugOff = preg_match('/^APP_DEBUG=(false|0)$/mi', $envContent);

        $diagnostics[] = [
            'category' => 'System Performance & Security',
            'name' => 'Server Mode (Production)',
            'status' => $isProduction ? 'pass' : 'fail',
            'message' => $isProduction ? 'System is running at full speed in Production mode.' : 'DANGER: Your system assumes it is still in "Development" mode. This makes the entire application run much slower and risks exposing backend server secrets to regular users.',
            'fix_text' => 'We can automatically switch your server to Production mode.',
            'action_url' => route('superadmin.server-status.autofix', ['type' => 'env_production']),
            'action_btn' => 'Fix: Switch to Production'
        ];

        $diagnostics[] = [
            'category' => 'System Performance & Security',
            'name' => 'Error Display (Debug Mode)',
            'status' => $isDebugOff ? 'pass' : 'fail',
            'message' => $isDebugOff ? 'Error hiding is securely enabled.' : 'DANGER: Debug mode is turned ON. If a page crashes, it will print database passwords and hidden code to the public screen!',
            'fix_text' => 'We can automatically turn off Debug mode for your safety.',
            'action_url' => route('superadmin.server-status.autofix', ['type' => 'env_debug']),
            'action_btn' => 'Fix: Turn OFF Debug Mode'
        ];

        // 2. URL Configuration Check (Read physical file)
        $expectedUrl = config('app.url');
        if (preg_match('/^APP_URL=(.*?)$/mi', $envContent, $matches)) {
            $expectedUrl = trim(trim($matches[1]), "\"'");
        }
        
        $actualUrl = request()->getSchemeAndHttpHost();
        $cleanedExpected = rtrim($expectedUrl, '/');
        $urlMatch = strtolower($cleanedExpected) === strtolower($actualUrl);

        $diagnostics[] = [
            'category' => 'System Performance & Security',
            'name' => 'Website Link Configuration',
            'status' => $urlMatch ? 'pass' : 'warning',
            'message' => $urlMatch ? "Your website address knows its real identity ($actualUrl)." : "CONFUSION: Your server thinks its address is '{$expectedUrl}', but you are actually visiting from '{$actualUrl}'. This means WhatsApp messages, payment gateways, and uploaded Logos will break because the system gives out the wrong web links.",
            'fix_text' => "We can automatically teach the system its true identity: $actualUrl",
            'action_url' => route('superadmin.server-status.autofix', ['type' => 'env_url', 'val' => urlencode($actualUrl)]),
            'action_btn' => 'Fix: Update System Domain'
        ];

        // 3. Database Connectivity
        try {
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
            
            $diagnostics[] = [
                'category' => 'Database Health',
                'name' => 'Database Connection',
                'status' => 'pass',
                'message' => "Successfully connected to your data ($dbName).",
                'fix_text' => null, 'action_url' => null, 'action_btn' => null
            ];
        } catch (\Exception $e) {
            $errorId = ErrorId::report('diagnostics database connection check', $e);
            $diagnostics[] = [
                'category' => 'Database Health',
                'name' => 'Database Connection',
                'status' => 'fail',
                'message' => 'CRITICAL: The software cannot talk to the Database. Nothing will work. (Error ID: ERR-' . $errorId . ')',
                'fix_text' => 'You must type the correct Database Username and Password into the .env file. We cannot auto-fix this.',
                'action_url' => null, 'action_btn' => null
            ];
        }

        // 4. File Permissions & GHOST Storage Detection (junction-aware — a
        //    Windows junction is a valid link even though is_link() returns false).
        $storageState = \App\Services\SystemCompatibility::storageLinkState();

        if ($storageState === 'missing') {
            $status = 'fail';
            $msg = 'BROKEN IMAGE LINKS: Your uploaded files (Logos, Certificates, Homework attachments) are locked inside the server and cannot be viewed by the public.';
            $btn = 'Fix: Create Storage Link';
        } elseif ($storageState === 'ghost') {
            $status = 'fail';
            $msg = 'GHOST FOLDER DETECTED: A fake "storage" folder exists in your public directory. This happens when you upload files via ZIP/cPanel incorrectly. The software thinks it is connected, but it is actually a dead end. Logos and images will fail to upload correctly.';
            $btn = 'Fix: Destroy Fake Folder & Relink';
        } else {
            $status = 'pass';
            $msg = 'File Storage is perfectly connected. Images and uploads will display correctly.';
            $btn = null;
        }

        $diagnostics[] = [
            'category' => 'File Uploads & Folders',
            'name' => 'Media Storage Connection',
            'status' => $status,
            'message' => $msg,
            'fix_text' => $status === 'fail' ? 'We can forcefully fix the upload bridge.' : null,
            'action_url' => $status === 'fail' ? route('superadmin.server-status.relink-storage') : null,
            'action_btn' => $btn
        ];

        // Background Check Permissions
        $storageWritable = is_writable(storage_path());
        $diagnostics[] = [
            'category' => 'File Uploads & Folders',
            'name' => 'Folder Write Permissions',
            'status' => $storageWritable ? 'pass' : 'fail',
            'message' => $storageWritable ? 'The system has permission to save files.' : 'CRASH WARNING: Your server is blocking the application from saving any files (invoices, images, cache). You must grant 775 permissions to your main `storage` folder.',
            'fix_text' => null, 'action_url' => null, 'action_btn' => null
        ];

        // 5. Critical PHP Extensions
        $requiredExtensions = ['gd', 'zip', 'pdo_mysql', 'curl'];
        $missingExtensions = [];
        foreach ($requiredExtensions as $ext) {
            if (!extension_loaded($ext)) {
                $missingExtensions[] = $ext;
            }
        }
        
        $diagnostics[] = [
            'category' => 'Hosting Configuration',
            'name' => 'Missing Server Features',
            'status' => empty($missingExtensions) ? 'pass' : 'fail',
            'message' => empty($missingExtensions) ? 'Your hosting server has all required tools installed.' : 'MISSING SOFTWARE: Your hosting company has not enabled: ' . implode(', ', $missingExtensions) . '. Check cPanel "Select PHP Version" and check these boxes.',
            'fix_text' => null, 'action_url' => null, 'action_btn' => null
        ];

        // 6. Queue System Check 
        try {
            if (config('queue.default') === 'database') {
                $failedJobsCount = \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
                $pendingJobsCount = \Illuminate\Support\Facades\DB::table('jobs')->count();
                
                $diagnostics[] = [
                    'category' => 'Background Tasks (Emails & WhatsApp)',
                    'name' => 'Failed Tasks Archive',
                    'status' => $failedJobsCount > 1 ? 'warning' : 'pass',
                    'message' => $failedJobsCount > 0 ? "You have $failedJobsCount background tasks (like WhatsApp or Emails) that completely failed and crashed." : 'No crashed tasks. Background system is running smoothly.',
                    'fix_text' => $failedJobsCount > 0 ? 'We can wipe the dead tasks from memory so they stop cluttering your database.' : null,
                    'action_url' => $failedJobsCount > 0 ? route('superadmin.server-status.autofix', ['type' => 'flush_failed']) : null,
                    'action_btn' => $failedJobsCount > 0 ? 'Fix: Delete Failed Tasks' : null
                ];

                $diagnostics[] = [
                    'category' => 'Background Tasks (Emails & WhatsApp)',
                    'name' => 'Pending Traffic Jam',
                    'status' => $pendingJobsCount > 50 ? 'warning' : 'pass',
                    'message' => $pendingJobsCount === 0 ? "No delay. Everything is being sent instantly." : "DANGER: There is a massive traffic jam. $pendingJobsCount messages/tasks are stuck waiting to send. Your Background Queue Worker is definitely dead or turned off in cPanel.",
                    'fix_text' => null, 'action_url' => null, 'action_btn' => null
                ];
            }
        } catch (\Exception $e) {}

        // =====================================================================
        // DEPLOYMENT TRACKING (Only when user consents)
        // =====================================================================
        $trackingStatus = 'skipped';
        $reportId = null;
        $versionStatus = null;
        $latestVersion = null;

        if ($shareAnalytics) {
            $deploymentData = $this->collectDeploymentData();
            $this->logConsent($request, $deploymentData['installation_fingerprint']);

            $trackingResponse = $this->sendToTrackingServer($deploymentData);
            if ($trackingResponse !== null) {
                $trackingStatus = 'sent';
                $reportId = $trackingResponse['report_id'] ?? null;
                $versionStatus = $trackingResponse['version_status'] ?? null;
                $latestVersion = $trackingResponse['latest_version'] ?? null;
            } else {
                $trackingStatus = 'failed';
            }
        }

        return response()->json([
            'success' => true,
            'timestamp' => now()->format('h:i:s A'),
            'diagnostics' => $diagnostics,
            'tracking_status' => $trackingStatus,
            'report_id' => $reportId,
            'version_status' => $versionStatus,
            'latest_version' => $latestVersion,
        ]);
    }

    /**
     * Collect anonymous deployment telemetry for the tracking server.
     *
     * @return array<string, mixed>
     */
    private function collectDeploymentData(): array
    {
        $dbName = '';
        $dbEngine = 'unknown';
        $dbSizeMb = 0;
        $dbTotalRows = 0;

        try {
            $dbName = \Illuminate\Support\Facades\DB::getDatabaseName();
            $versionResult = \Illuminate\Support\Facades\DB::select("SELECT VERSION() AS version");
            $dbEngine = $versionResult[0]->version ?? 'unknown';

            $sizeResult = \Illuminate\Support\Facades\DB::select("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ", [$dbName]);
            $dbSizeMb = (float) ($sizeResult[0]->size ?? 0);

            $rowsResult = \Illuminate\Support\Facades\DB::select("
                SELECT SUM(table_rows) AS total 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ", [$dbName]);
            $dbTotalRows = (int) ($rowsResult[0]->total ?? 0);
        } catch (\Exception $e) {
            Log::info('Deployment data: DB stats collection failed', ['error' => $e->getMessage()]);
        }

        $schoolsCount = 0;
        $usersCount = 0;
        try {
            $schoolsCount = \App\Models\School::count();
            $usersCount = \App\Models\User::count();
        } catch (\Exception $e) {
            Log::info('Deployment data: Count stats failed', ['error' => $e->getMessage()]);
        }

        $diskTotal = disk_total_space(base_path());
        $diskFree = disk_free_space(base_path());
        $diskUsedPercent = ($diskTotal > 0) ? round((1 - $diskFree / $diskTotal) * 100, 1) : 0;

        $installDate = null;
        try {
            $firstMigration = \Illuminate\Support\Facades\DB::table('migrations')
                ->orderBy('batch')->orderBy('migration')->first();
            if ($firstMigration) {
                $installDate = date('Y-m-d', strtotime($firstMigration->migration));
            }
        } catch (\Exception $e) {}

        return [
            'installation_fingerprint' => $this->getInstallationFingerprint(),
            'domain' => request()->getHost(),
            'full_url' => config('app.url'),
            'version' => config('app.version', '2.9.7'),
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
            'server_ip' => request()->server('SERVER_ADDR'),
            'database' => [
                'engine' => $dbEngine,
                'name' => $dbName,
                'size_mb' => $dbSizeMb,
                'total_rows' => $dbTotalRows,
            ],
            'schools_count' => $schoolsCount,
            'users_count' => $usersCount,
            'disk_usage' => [
                'total_gb' => round($diskTotal / 1024 / 1024 / 1024, 2),
                'free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
                'used_percent' => $diskUsedPercent,
            ],
            'installed_at' => $installDate,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Send deployment telemetry to the ProjectWorlds CRM via Sanctum Bearer token.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    private function sendToTrackingServer(array $data): ?array
    {
        $apiUrl = config('services.tracking.url');

        if (empty($apiUrl)) {
            return null;
        }

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)
                ->withHeaders([
                    'X-ERP-Version' => $data['version'] ?? 'unknown',
                    'Accept' => 'application/json',
                ])
                ->post($apiUrl, $data);

            if ($response->successful()) {
                return $response->json();
            }

            Log::info('Tracking server returned non-success', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Exception $e) {
            // Silently fail — never break the user's diagnostics
            Log::info('Tracking server unreachable', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Create a unique, anonymous fingerprint for this installation.
     * Based on domain + database name for consistent identification.
     */
    private function getInstallationFingerprint(): string
    {
        $domain = request()->getHost();
        $dbName = '';
        try {
            $dbName = \Illuminate\Support\Facades\DB::getDatabaseName();
        } catch (\Exception $e) {}

        return hash('sha256', $domain . $dbName);
    }

    /**
     * Log diagnostic consent for GDPR/CCPA compliance.
     */
    private function logConsent(Request $request, string $fingerprint): void
    {
        try {
            \Illuminate\Support\Facades\DB::table('diagnostics_consent_logs')->insert([
                'installation_fingerprint' => $fingerprint,
                'consent_given' => true,
                'consent_version' => $request->input('consent_version', '1.0'),
                'ip_address' => $request->ip() ?? '0.0.0.0',
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log diagnostics consent', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Powerful routine to destroy Ghost folders and cleanly relink storage.
     */
    public function relinkStorage()
    {
        // If it's already a valid link (POSIX symlink or Windows junction),
        // there's nothing to destroy — rebuilding would needlessly churn it.
        if (\App\Services\SystemCompatibility::storageLinkState() === 'linked') {
            return response()->json(['success' => true, 'message' => 'Upload bridge is already connected.']);
        }

        // Clear whatever occupies the path. clearStoragePath() removes a
        // junction/symlink AS A LINK (never recurses), so it can't delete the
        // real uploaded files inside storage/app/public.
        \App\Services\SystemCompatibility::clearStoragePath();

        try {
            Artisan::call('storage:link');
            return response()->json(['success' => true, 'message' => 'Upload bridge successfully rebuilt!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => ErrorId::userMessage('rebuilding the storage link', $e)]);
        }
    }

    /**
     * Handles specific automatic environment/artisan fixes requested via AJAX.
     */
    public function autoFix($type)
    {
        try {
            if ($type === 'flush_failed') {
                Artisan::call('queue:flush');
                return response()->json(['success' => true, 'message' => 'Failed tasks successfully wiped.']);
            }

            if ($type === 'env_production' || $type === 'env_debug' || $type === 'env_url') {
                $pairs = [];

                if ($type === 'env_production') {
                    $pairs['APP_ENV'] = 'production';
                } elseif ($type === 'env_debug') {
                    $pairs['APP_DEBUG'] = 'false';
                } elseif ($type === 'env_url') {
                    $url = urldecode((string) request()->query('val'));
                    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
                        return response()->json(['success' => false, 'message' => 'The provided URL is not valid.'], 422);
                    }
                    $pairs['APP_URL'] = rtrim($url, '/');
                }

                if (!EnvWriter::set($pairs)) {
                    return response()->json(['success' => false, 'message' => 'Could not write to the .env file. Your server might be blocking write access.'], 422);
                }

                Artisan::call('config:clear');

                return response()->json(['success' => true, 'message' => 'Server settings saved successfully.']);
            }

            return response()->json(['success' => false, 'message' => 'Unknown fix type.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => ErrorId::userMessage('applying the automatic fix', $e)]);
        }
    }

    // =========================================================================
    //  ENVIRONMENT CONFIGURATION EDITOR
    // =========================================================================

    /**
     * Read the physical .env file and extract key values for the editor.
     *
     * @return array<string, string>
     */
    private function getEnvValues(): array
    {
        $envFile = app()->environmentFilePath();
        $envContent = file_exists($envFile) ? file_get_contents($envFile) : '';

        $keys = ['APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'DEMO_MODE'];
        $values = [];

        foreach ($keys as $key) {
            if (preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $envContent, $matches)) {
                $val = trim($matches[1]);
                // Strip surrounding quotes
                $val = trim($val, "\"'");
                $values[$key] = $val;
            } else {
                $values[$key] = '';
            }
        }

        return $values;
    }

    /**
     * Update specific .env values from the environment editor form.
     */
    public function updateEnvValues(Request $request): JsonResponse
    {
        $request->validate([
            'APP_NAME'  => 'nullable|string|max:255',
            'APP_ENV'   => 'nullable|in:local,production,staging',
            'APP_DEBUG' => 'nullable|string|in:true,false',
            'APP_URL'   => 'nullable|url|max:500',
            'DEMO_MODE' => 'nullable|string|in:true,false',
            'APP_TIMEZONE' => 'nullable|string|max:100',
        ]);

        if (!EnvWriter::isWritable()) {
            return response()->json([
                'success' => false,
                'message' => 'The .env file does not exist or is not writable by the web server.'
            ], 422);
        }

        $pairs = [];
        $allowed = ['APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'DEMO_MODE', 'APP_TIMEZONE'];

        foreach ($allowed as $key) {
            if (!$request->has($key)) {
                continue;
            }

            $newValue = $request->input($key, '');

            // Wrap APP_NAME in quotes if it contains spaces
            if ($key === 'APP_NAME' && str_contains($newValue, ' ')) {
                $newValue = "'" . str_replace("'", "", $newValue) . "'";
            }

            $pairs[$key] = $newValue;
        }

        if (empty($pairs)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid configuration keys were submitted.'
            ], 422);
        }

        $updatedKeys = array_keys($pairs);

        if (!EnvWriter::set($pairs)) {
            return response()->json([
                'success' => false,
                'message' => 'Could not write to the .env file. No changes were applied.'
            ], 422);
        }

        // Clear cached config so changes take effect
        try {
            Artisan::call('config:clear');
        } catch (\Exception $e) {
            Log::warning('Failed to clear config cache after .env update: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Environment updated: ' . implode(', ', $updatedKeys),
            'updated' => $updatedKeys,
        ]);
    }

    // =========================================================================
    //  UPDATER INFO (used by the server-status Blade view)
    // =========================================================================

    /**
     * Get PHP upload limits and version info for the updater card.
     *
     * @return array<string, mixed>
     */
    private function getUpdaterInfo(): array
    {
        $parseSize = function (string $size): int {
            $size = trim($size);
            $unit = strtolower(substr($size, -1));
            $value = (int) $size;
            return match ($unit) {
                'g' => $value * 1024 * 1024 * 1024,
                'm' => $value * 1024 * 1024,
                'k' => $value * 1024,
                default => $value,
            };
        };

        $uploadMax = ini_get('upload_max_filesize') ?: '2M';
        $postMax = ini_get('post_max_size') ?: '8M';
        $maxExec = (int) ini_get('max_execution_time');
        $effectiveMax = min($parseSize($uploadMax), $parseSize($postMax));

        return [
            'upload_max_filesize' => $uploadMax,
            'post_max_size'       => $postMax,
            'max_execution_time'  => $maxExec,
            'effective_max_bytes' => $effectiveMax,
            'effective_max_mb'    => round($effectiveMax / 1024 / 1024, 1),
            'app_version'         => config('app.version', '1.0.0'),
            'zip_extension'       => extension_loaded('zip'),
        ];
    }
}