<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\MediaMigrationRun;
use App\Services\EnvWriter;
use App\Services\MediaMigrator;
use App\Services\SystemCompatibility;
use App\Support\ErrorId;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Infrastructure Center — guided .env editor, cloud bucket connection, and
 * (later) media migration. Root-admin gated. Every .env write goes through
 * EnvWriter (atomic + .env.backup); every user-facing failure through ErrorId.
 */
class InfrastructureController extends Controller
{
    /** Sent for a secret field whose value the operator did NOT change. */
    private const SECRET_UNCHANGED = '__UNCHANGED__';

    public function index(): View
    {
        $schema = (array) config('env_editor.groups', []);
        $current = EnvWriter::parse();

        // Build display groups with current (masked) values.
        $managedKeys = [];
        $groups = [];
        foreach ($schema as $groupKey => $group) {
            $fields = [];
            foreach ($group['keys'] as $envKey => $field) {
                $managedKeys[] = $envKey;
                $raw = $current[$envKey] ?? '';
                $isSecret = ($field['secret'] ?? false) === true;
                $fields[$envKey] = $field + [
                    'value' => $isSecret ? '' : $raw,
                    'has_value' => $raw !== '',
                ];
            }
            $group['fields'] = $fields;
            $group['capability_ok'] = isset($group['capability'])
                ? SystemCompatibility::supports($group['capability'])
                : true;
            $groups[$groupKey] = $group;
        }

        // Anything in .env we don't manage — show read-only so nothing hides.
        $unmanaged = [];
        foreach ($current as $key => $value) {
            if (!in_array($key, $managedKeys, true)) {
                $unmanaged[$key] = $this->maskUnmanaged($key, $value);
            }
        }
        ksort($unmanaged);

        // Latest migration run (if any) for the Migration tab.
        $latestRun = null;
        try {
            $run = MediaMigrationRun::latest('id')->first();
            $latestRun = $run ? app(MediaMigrator::class)->status($run) : null;
        } catch (\Throwable $e) {
            // Table may not be migrated yet — the tab shows a "run migration" hint.
        }

        return view('superadmin.infrastructure', [
            'groups' => $groups,
            'unmanaged' => $unmanaged,
            'envWritable' => EnvWriter::isWritable(),
            'hasBackup' => file_exists(app()->environmentFilePath() . '.backup'),
            'cloudSupported' => SystemCompatibility::supports('cloud_storage'),
            'redisSupported' => SystemCompatibility::supports('redis'),
            'activeDisk' => config('filesystems.default'),
            'publicIsCloud' => config('filesystems.disks.public.driver') === 's3',
            'cloudConfigured' => (bool) config('filesystems.disks.public_cloud.bucket'),
            'latestRun' => $latestRun,
        ]);
    }

    /**
     * Persist edited .env values for a single group (validated against schema).
     */
    public function saveEnv(Request $request): JsonResponse
    {
        $groupKey = (string) $request->input('group');
        $group = config('env_editor.groups.' . $groupKey);

        if (!is_array($group)) {
            return response()->json(['success' => false, 'message' => 'Unknown settings group.'], 422);
        }

        if (!EnvWriter::isWritable()) {
            return response()->json([
                'success' => false,
                'message' => 'The .env file is not writable by the web server. Set it to 644 and its folder to 755.',
            ], 422);
        }

        // Validate each managed key against its schema rule.
        $rules = [];
        foreach ($group['keys'] as $envKey => $field) {
            $rules['values.' . $envKey] = $field['rules'] ?? 'nullable|string|max:1000';
        }
        $validated = $request->validate($rules);
        $submitted = $validated['values'] ?? [];

        $pairs = [];
        $updated = [];
        foreach ($group['keys'] as $envKey => $field) {
            if (!array_key_exists($envKey, $submitted)) {
                continue;
            }
            $value = $submitted[$envKey];

            // Unchanged secret → skip so a blank submit never wipes a secret.
            if (($field['secret'] ?? false) && $value === self::SECRET_UNCHANGED) {
                continue;
            }

            $pairs[$envKey] = $this->formatEnvValue((string) ($value ?? ''), $field);
            $updated[] = $envKey;
        }

        if (empty($pairs)) {
            return response()->json(['success' => false, 'message' => 'No changes to save.'], 422);
        }

        if (!EnvWriter::set($pairs)) {
            return response()->json([
                'success' => false,
                'message' => 'Could not write to .env. No changes were applied.',
            ], 422);
        }

        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            ErrorId::report('config:clear after env save', $e);
        }

        // Security alert — key NAMES only, never values (values may be secrets).
        try {
            app(\App\Services\Alerts\AlertService::class)->sendQueued(
                \App\Services\Alerts\AlertService::CATEGORY_SECURITY,
                "⚙️ <b>.env changed from panel</b>\n\n"
                    . '🔑 <b>Keys:</b> ' . e(implode(', ', $updated)) . "\n"
                    . '👤 <b>By:</b> ' . e(auth()->user()->name ?? 'unknown') . "\n"
                    . '🌐 <b>IP:</b> ' . (request()->ip() ?? 'unknown') . "\n"
                    . '🕐 ' . now()->format('d M Y, h:i A')
            );
        } catch (\Throwable $e) {
            ErrorId::report('env-change alert', $e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Saved ' . implode(', ', $updated) . '. Changes take effect immediately.',
            'updated' => $updated,
        ]);
    }

    /**
     * Restore the previous .env from the rolling backup.
     */
    public function revertEnv(): JsonResponse
    {
        if (!EnvWriter::revert()) {
            return response()->json(['success' => false, 'message' => 'No backup available to restore.'], 422);
        }

        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            ErrorId::report('config:clear after env revert', $e);
        }

        return response()->json(['success' => true, 'message' => 'Previous .env restored from backup.']);
    }

    /**
     * Live connection test using the SUBMITTED values (not saved) so the
     * operator validates credentials before persisting them.
     */
    public function testConnection(Request $request, string $grp): JsonResponse
    {
        $values = (array) $request->input('values', []);

        try {
            return response()->json(match ($grp) {
                'db' => $this->testDatabase($values),
                'redis' => $this->testRedis($values),
                'mail' => $this->testMail($values),
                's3' => $this->testS3($values),
                default => ['success' => false, 'message' => 'Unknown test type.'],
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => ErrorId::userMessage('the connection test', $e),
            ]);
        }
    }

    // =====================================================================
    //  Connection tests
    // =====================================================================

    /** @param array<string,string> $v */
    private function testDatabase(array $v): array
    {
        $conn = $v['DB_CONNECTION'] ?? config('database.default');
        $config = [
            'driver' => $conn === 'mariadb' ? 'mariadb' : $conn,
            'host' => $v['DB_HOST'] ?? '127.0.0.1',
            'port' => $v['DB_PORT'] ?? '3306',
            'database' => $v['DB_DATABASE'] ?? '',
            'username' => $v['DB_USERNAME'] ?? '',
            'password' => $this->secretOrCurrent($v['DB_PASSWORD'] ?? '', 'database.connections.' . config('database.default') . '.password'),
        ];

        // Use a throwaway named connection so we never disturb the live one.
        config(['database.connections.__env_test' => array_merge(
            config('database.connections.' . config('database.default'), []),
            $config
        )]);
        DB::purge('__env_test');

        try {
            DB::connection('__env_test')->getPdo();
            $name = DB::connection('__env_test')->getDatabaseName();
            return ['success' => true, 'message' => "Connected to database \"{$name}\"."];
        } finally {
            DB::purge('__env_test');
        }
    }

    /** @param array<string,string> $v */
    private function testRedis(array $v): array
    {
        if (!SystemCompatibility::supports('redis')) {
            return ['success' => false, 'message' => 'Redis support is not installed on this server (needs the phpredis extension or predis package).'];
        }

        $host = $v['REDIS_HOST'] ?? '127.0.0.1';
        $port = (int) ($v['REDIS_PORT'] ?? 6379);
        $password = $this->secretOrCurrent($v['REDIS_PASSWORD'] ?? '', 'database.redis.default.password');
        $password = ($password === '' || $password === 'null') ? null : $password;

        if (extension_loaded('redis')) {
            $redis = new \Redis();
            if (!@$redis->connect($host, $port, 2.0)) {
                return ['success' => false, 'message' => "Could not reach Redis at {$host}:{$port}."];
            }
            if ($password !== null) {
                $redis->auth($password);
            }
            $pong = $redis->ping();
            $redis->close();
            return ['success' => true, 'message' => 'Redis responded to PING.'];
        }

        // predis fallback
        $client = new \Predis\Client(['host' => $host, 'port' => $port, 'password' => $password, 'timeout' => 2.0]);
        $client->connect();
        $client->ping();
        return ['success' => true, 'message' => 'Redis responded to PING.'];
    }

    /** @param array<string,string> $v */
    private function testMail(array $v): array
    {
        $host = $v['MAIL_HOST'] ?? '';
        $port = (int) ($v['MAIL_PORT'] ?? 587);
        if ($host === '') {
            return ['success' => false, 'message' => 'Enter a mail host first.'];
        }

        // TCP-level reachability check — a full SMTP auth handshake would need
        // Symfony Mailer wiring; reaching the port catches the common
        // "wrong host/port/firewall" support cases without sending mail.
        $errno = 0;
        $errstr = '';
        $sock = @fsockopen($host, $port, $errno, $errstr, 5);
        if ($sock === false) {
            return ['success' => false, 'message' => "Could not reach mail server {$host}:{$port} ({$errstr})."];
        }
        fclose($sock);
        return ['success' => true, 'message' => "Reached mail server {$host}:{$port}. (Credentials are verified on first real send.)"];
    }

    /** @param array<string,string> $v */
    private function testS3(array $v): array
    {
        if (!SystemCompatibility::supports('cloud_storage')) {
            return ['success' => false, 'message' => 'Cloud storage support is not installed on this server. Contact support to enable it.'];
        }

        $config = [
            'driver' => 's3',
            'key' => $v['PUBLIC_CLOUD_KEY'] ?? '',
            'secret' => $this->secretOrCurrent($v['PUBLIC_CLOUD_SECRET'] ?? '', 'filesystems.disks.public_cloud.secret'),
            'region' => $v['PUBLIC_CLOUD_REGION'] ?? 'auto',
            'bucket' => $v['PUBLIC_CLOUD_BUCKET'] ?? '',
            'endpoint' => ($v['PUBLIC_CLOUD_ENDPOINT'] ?? '') ?: null,
            'use_path_style_endpoint' => ($v['PUBLIC_CLOUD_PATH_STYLE'] ?? 'true') === 'true',
            'throw' => true,
        ];

        if ($config['bucket'] === '' || $config['key'] === '') {
            return ['success' => false, 'message' => 'Bucket name and access key are required.'];
        }

        $disk = Storage::build($config);
        $probe = '__healthcheck/' . Str::random(12) . '.txt';
        $disk->put($probe, 'ok');
        $read = $disk->get($probe);
        $disk->delete($probe);

        if ($read !== 'ok') {
            return ['success' => false, 'message' => 'Wrote to the bucket but read back unexpected data.'];
        }
        return ['success' => true, 'message' => 'Bucket connected: write → read → delete succeeded.'];
    }

    // =====================================================================
    //  Media migration (chunked, resumable, JS-polled)
    // =====================================================================

    /**
     * Enumerate the source disk into the ledger and return the run status.
     */
    public function migratePlan(Request $request, MediaMigrator $migrator): JsonResponse
    {
        $source = (string) $request->input('source_disk', 'public');
        $dest = (string) $request->input('dest_disk', 'public_cloud');

        if (!SystemCompatibility::supports('cloud_storage')) {
            return response()->json(['success' => false, 'message' => 'Cloud storage support is not installed on this server.'], 422);
        }
        if (!config('filesystems.disks.' . $dest . '.bucket')) {
            return response()->json(['success' => false, 'message' => 'Connect and save a cloud bucket in the Cloud Storage tab first.'], 422);
        }

        try {
            $run = $migrator->plan($source, $dest);
            return response()->json($migrator->status($run));
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => ErrorId::userMessage('planning the migration', $e)], 500);
        }
    }

    /**
     * Copy the next batch. Called repeatedly by the browser until complete.
     */
    public function migrateStep(Request $request, MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => false, 'message' => 'No migration run found. Plan one first.'], 422);
        }

        try {
            return response()->json($migrator->step($run, 25));
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => ErrorId::userMessage('copying files', $e)], 500);
        }
    }

    public function migrateStatus(MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => true, 'state' => 'none']);
        }
        return response()->json($migrator->status($run));
    }

    public function migrateCutover(MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => false, 'message' => 'No migration run found.'], 422);
        }
        return response()->json($migrator->cutover($run));
    }

    public function migrateRollback(MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => false, 'message' => 'No migration run found.'], 422);
        }
        return response()->json($migrator->rollback($run));
    }

    /**
     * Discard the current run so a fresh plan can start (does not touch files).
     */
    public function migrateReset(): JsonResponse
    {
        $run = MediaMigrationRun::latest('id')->first();
        if ($run) {
            $run->delete(); // cascade removes items
        }
        return response()->json(['success' => true, 'message' => 'Migration run cleared. You can plan a new one.']);
    }

    /**
     * Compare local vs cloud and build a reconcile run.
     */
    public function reconcilePlan(Request $request, MediaMigrator $migrator): JsonResponse
    {
        $source = (string) $request->input('source_disk', 'public');
        $dest = (string) $request->input('dest_disk', 'public_cloud');

        if (!SystemCompatibility::supports('cloud_storage')) {
            return response()->json(['success' => false, 'message' => 'Cloud storage support is not installed on this server.'], 422);
        }
        if (!config('filesystems.disks.' . $dest . '.bucket')) {
            return response()->json(['success' => false, 'message' => 'Connect and save a cloud bucket in the Cloud Storage tab first.'], 422);
        }

        try {
            $run = $migrator->reconcile($source, $dest);
            return response()->json($this->reconcilePayload($migrator, $run));
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => ErrorId::userMessage('comparing storage', $e)], 500);
        }
    }

    public function reconcileStatus(MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => true, 'state' => 'none']);
        }
        return response()->json($this->reconcilePayload($migrator, $run));
    }

    public function resolveConflicts(Request $request, MediaMigrator $migrator): JsonResponse
    {
        $run = $this->activeRun();
        if (!$run) {
            return response()->json(['success' => false, 'message' => 'No reconcile run found.'], 422);
        }
        $policy = (string) $request->input('policy', 'skip');
        return response()->json($migrator->resolveConflicts($run, $policy));
    }

    /** Status + reconcile summary bundle. */
    private function reconcilePayload(MediaMigrator $migrator, MediaMigrationRun $run): array
    {
        return $migrator->status($run) + ['summary' => $migrator->reconcileSummary($run)];
    }

    private function activeRun(): ?MediaMigrationRun
    {
        return MediaMigrationRun::latest('id')->first();
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    /**
     * A secret field submitted as UNCHANGED resolves to the current config
     * value so a test uses the real stored secret without exposing it.
     */
    private function secretOrCurrent(string $submitted, string $configKey): string
    {
        if ($submitted === self::SECRET_UNCHANGED || $submitted === '') {
            return (string) config($configKey, '');
        }
        return $submitted;
    }

    /**
     * Format a value for writing to .env: bools as literal true/false, values
     * containing whitespace or #/quotes get wrapped in double quotes.
     *
     * @param array<string,mixed> $field
     */
    private function formatEnvValue(string $value, array $field): string
    {
        if (($field['type'] ?? '') === 'bool') {
            return $value === 'true' ? 'true' : 'false';
        }

        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s"#\'=]/', $value)) {
            return '"' . str_replace('"', '\"', $value) . '"';
        }
        return $value;
    }

    /**
     * Mask obviously-secret unmanaged keys so we never render a raw secret we
     * happen not to manage.
     */
    private function maskUnmanaged(string $key, string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match('/(SECRET|PASSWORD|TOKEN|KEY)/i', $key)) {
            return str_repeat('•', min(strlen($value), 12));
        }
        return $value;
    }
}
