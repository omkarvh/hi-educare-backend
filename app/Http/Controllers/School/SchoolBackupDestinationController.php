<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolBackupDestination;
use App\Services\TelegramService;
use App\Support\ErrorId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * School-side CRUD + connection test for per-school off-site backup destinations.
 *
 * @see docs/per-school-offsite-backup-plan.md (Phase 3)
 *
 * Route group already gates `permission:system.backup.manage` + `demo_block`, so no
 * per-action authorization is needed here (the base Controller has no AuthorizesRequests
 * trait — see the controller-authorize convention).
 *
 * Route-model binding of {destination} is auto-scoped to the current school by the
 * BelongsToSchool global scope, so a school can never touch another school's row.
 */
class SchoolBackupDestinationController extends Controller
{
    /** Secret fields, per driver, that may be submitted blank on edit to keep the stored value. */
    private const SECRET_FIELDS = [
        'r2'       => ['r2_secret_access_key' => 'secret_access_key'],
        'b2'       => ['b2_application_key'   => 'application_key'],
        'telegram' => ['tg_bot_token'         => 'bot_token'],
    ];

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $dest = new SchoolBackupDestination();
        $dest->driver         = $data['driver'];
        $dest->label          = $data['label'];
        $dest->retention_keep = $data['retention_keep'];
        $dest->enabled        = $request->boolean('enabled');
        $dest->config         = $this->buildConfig($data['driver'], $request); // school_id auto-filled by trait
        $dest->save();

        return back()->with('success', 'Off-site backup destination added.');
    }

    public function update(Request $request, SchoolBackupDestination $destination): RedirectResponse
    {
        $data = $this->validated($request, $destination);

        $destination->driver         = $data['driver'];
        $destination->label          = $data['label'];
        $destination->retention_keep = $data['retention_keep'];
        $destination->enabled        = $request->boolean('enabled');
        $destination->config         = $this->buildConfig($data['driver'], $request, $destination->config);
        $destination->save();

        return back()->with('success', 'Off-site backup destination updated.');
    }

    public function destroy(SchoolBackupDestination $destination): RedirectResponse
    {
        $destination->delete();

        return back()->with('success', 'Off-site backup destination removed.');
    }

    /**
     * Live connection test with the SUBMITTED credentials (secrets fall back to the stored
     * value via the __UNCHANGED__ / blank-on-edit rule). Returns JSON for the drawer.
     */
    public function test(Request $request): JsonResponse
    {
        $driver = $request->input('driver');
        if (! in_array($driver, ['r2', 'b2', 'telegram'], true)) {
            return response()->json(['ok' => false, 'message' => 'Choose a provider first.']);
        }

        // Merge with an existing row's stored secrets when editing.
        $existing = null;
        if ($request->filled('id')) {
            $existing = SchoolBackupDestination::find($request->input('id'))?->config;
        }

        try {
            $config = $this->buildConfig($driver, $request, $existing);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Please fill in all required fields.']);
        }

        return $driver === 'telegram'
            ? $this->testTelegram($config)
            : $this->testS3($driver, $config);
    }

    // ---------------------------------------------------------------------
    // Connection probes
    // ---------------------------------------------------------------------

    private function testS3(string $driver, array $config): JsonResponse
    {
        // A transient (unsaved) model just to reuse the disk-building + endpoint logic.
        $dest = new SchoolBackupDestination();
        $dest->driver = $driver;
        $dest->config = $config;

        try {
            $disk  = $dest->buildDisk();
            $probe = $dest->remotePrefix() . '.pw-offsite-probe-' . time() . '.txt';

            $disk->put($probe, 'projectworlds-offsite-probe');
            $read = $disk->get($probe);
            $disk->delete($probe);

            if ($read !== 'projectworlds-offsite-probe') {
                return response()->json(['ok' => false, 'message' => 'Wrote a test file but read back unexpected content. Check the bucket.']);
            }

            return response()->json(['ok' => true, 'message' => 'Connection successful — wrote, read, and deleted a test file in your bucket.']);
        } catch (\Throwable $e) {
            $id = ErrorId::report("Off-site backup test ({$driver})", $e);

            return response()->json([
                'ok'      => false,
                'message' => 'Could not connect. Check the endpoint, bucket name, and keys. (Ref: ERR-' . $id . ')',
            ]);
        }
    }

    private function testTelegram(array $config): JsonResponse
    {
        $telegram = app(TelegramService::class);
        $token    = $config['bot_token'] ?? '';
        $chatId   = $config['chat_id'] ?? '';

        $check = $telegram->validateBotToken($token);
        if (! $check['ok']) {
            return response()->json(['ok' => false, 'message' => 'Invalid bot token: ' . ($check['error'] ?? 'unknown error') . '.']);
        }

        $sent = $telegram->sendMessage($token, $chatId, '✅ Test message from your school backup — Telegram is connected.');
        if (! $sent) {
            return response()->json([
                'ok'      => false,
                'message' => 'Bot token is valid (@' . $check['bot_username'] . ') but the test message failed. Check the chat ID and that the chat has started the bot.',
            ]);
        }

        return response()->json(['ok' => true, 'message' => 'Connected — a test message was sent by @' . $check['bot_username'] . '.']);
    }

    // ---------------------------------------------------------------------
    // Validation + config assembly
    // ---------------------------------------------------------------------

    private function validated(Request $request, ?SchoolBackupDestination $existing = null): array
    {
        $driver  = $request->input('driver');
        $editing = $existing !== null;

        $rules = [
            'driver'         => ['required', Rule::in(['r2', 'b2', 'telegram'])],
            'label'          => ['required', 'string', 'max:120'],
            'retention_keep' => ['required', 'integer', 'min:1', 'max:365'],
        ];

        // Secret rules relax to "nullable" when editing (blank = keep existing).
        $req = $editing ? 'nullable' : 'required';

        $rules += match ($driver) {
            'r2' => [
                'r2_endpoint'          => ['required', 'string', 'max:255'],
                'r2_access_key_id'     => ['required', 'string', 'max:255'],
                'r2_secret_access_key' => [$req, 'string', 'max:255'],
                'r2_bucket'            => ['required', 'string', 'max:255'],
                'r2_prefix'            => ['nullable', 'string', 'max:255'],
            ],
            'b2' => [
                'b2_key_id'          => ['required', 'string', 'max:255'],
                'b2_application_key' => [$req, 'string', 'max:255'],
                'b2_bucket'          => ['required', 'string', 'max:255'],
                'b2_endpoint'        => ['required', 'string', 'max:255'],
                'b2_region'          => ['required', 'string', 'max:120'],
                'b2_prefix'          => ['nullable', 'string', 'max:255'],
            ],
            'telegram' => [
                'tg_bot_token' => [$req, 'string', 'max:255'],
                'tg_chat_id'   => ['required', 'string', 'max:120'],
            ],
            default => [],
        };

        return $request->validate($rules);
    }

    /**
     * Assemble the encrypted config array from the driver-prefixed form inputs. On edit,
     * a blank secret keeps the stored value.
     */
    private function buildConfig(string $driver, Request $request, ?array $existing = null): array
    {
        $keepSecret = function (string $field, string $key) use ($request, $existing) {
            $submitted = $request->input($field);
            if ($existing !== null && ($submitted === null || $submitted === '')) {
                return $existing[$key] ?? null; // blank on edit → keep stored secret
            }
            return $submitted;
        };

        return match ($driver) {
            'r2' => array_filter([
                'endpoint'          => $this->cleanR2Endpoint($request->input('r2_endpoint')),
                'access_key_id'     => trim((string) $request->input('r2_access_key_id')),
                'secret_access_key' => $keepSecret('r2_secret_access_key', 'secret_access_key'),
                'bucket'            => $this->cleanBucket($request->input('r2_bucket')),
                'prefix'            => $request->input('r2_prefix'),
            ], fn ($v) => $v !== null && $v !== ''),

            'b2' => array_filter([
                'key_id'          => trim((string) $request->input('b2_key_id')),
                'application_key' => $keepSecret('b2_application_key', 'application_key'),
                'bucket'          => $this->cleanBucket($request->input('b2_bucket')),
                'endpoint'        => trim((string) $request->input('b2_endpoint')),
                'region'          => trim((string) $request->input('b2_region')),
                'prefix'          => $request->input('b2_prefix'),
            ], fn ($v) => $v !== null && $v !== ''),

            'telegram' => array_filter([
                'bot_token' => $keepSecret('tg_bot_token', 'bot_token'),
                'chat_id'   => $request->input('tg_chat_id'),
            ], fn ($v) => $v !== null && $v !== ''),

            default => [],
        };
    }

    /**
     * Normalise the R2 S3 API endpoint. Accepts the full endpoint URL (how Cloudflare
     * shows it), a bare 32-hex account id, or a URL with a trailing /bucket path — and
     * always returns a clean "https://<id>.r2.cloudflarestorage.com".
     */
    private function cleanR2Endpoint(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Bare account id → build the endpoint.
        if (preg_match('~^[a-f0-9]{32}$~i', $value)) {
            return 'https://' . strtolower($value) . '.r2.cloudflarestorage.com';
        }
        // Any URL containing the account host → normalise to scheme+host (drop /bucket path).
        if (preg_match('~([a-f0-9]{32})\.r2\.cloudflarestorage\.com~i', $value, $m)) {
            return 'https://' . strtolower($m[1]) . '.r2.cloudflarestorage.com';
        }

        // Fallback: keep whatever URL they gave (ensure scheme, drop trailing slash).
        if (! preg_match('~^https?://~i', $value)) {
            $value = 'https://' . $value;
        }

        return rtrim($value, '/');
    }

    /**
     * Tolerate a pasted bucket URL: keep only the bucket NAME, never a full URL/path.
     */
    private function cleanBucket(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim(preg_replace('~^https?://~i', '', trim($value)));

        if (str_contains($value, '/')) {
            $parts = array_values(array_filter(explode('/', $value), fn ($p) => $p !== ''));
            $value = end($parts) ?: $value;
        }

        return $value;
    }
}
