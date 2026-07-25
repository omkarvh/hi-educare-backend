<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Services\Meeting\MeetingManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Per-school Live Class provider configuration.
 *
 * Schema-driven, mirroring the payment-gateway settings screen: the catalog and
 * each provider's credential fields come from the provider's own schema(), so
 * new providers (Zoom, Meet, ...) appear here automatically with no view changes.
 */
class LiveClassSettingsController extends Controller
{
    public function __construct(private readonly MeetingManager $manager)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('live_class.settings');
        $school = Auth::user()->school;

        $catalog = $this->manager->catalog();

        // School's saved config per provider key: is_active, is_default, decrypted creds.
        $configured = [];
        $rows = DB::table('school_meeting_provider as smp')
            ->join('meeting_providers as mp', 'mp.id', '=', 'smp.meeting_provider_id')
            ->where('smp.school_id', $school->id)
            ->get(['mp.key', 'smp.is_active', 'smp.is_default', 'smp.credentials']);

        foreach ($rows as $row) {
            $configured[$row->key] = [
                'is_active'   => (bool) $row->is_active,
                'is_default'  => (bool) $row->is_default,
                'credentials' => $this->decrypt($row->credentials),
            ];
        }

        $defaultKey = $this->manager->defaultKeyForSchool($school);
        $globalJitsiConfigured = ! empty(config('services.jitsi.app_id')) && ! empty(config('services.jitsi.secret'));

        $data = compact('catalog', 'configured', 'defaultKey', 'globalJitsiConfigured');

        // AJAX (slide-in drawer) → return just the provider cards.
        if ($request->ajax()) {
            return view('school.study-center.live-classes._settings_body', $data);
        }

        return view('school.study-center.live-classes.settings', $data);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('live_class.settings');
        $school = Auth::user()->school;

        $validated = $request->validate([
            'provider_key' => 'required|string',
            'is_active'    => 'required|boolean',
            'is_default'   => 'nullable|boolean',
            'credentials'  => 'nullable|array',
            'credentials.*' => 'nullable|string|max:4000',
        ]);

        $key = $this->manager->canonicalKey($validated['provider_key']);
        $providerClass = $this->manager->providerClass($key);
        if (! $providerClass) {
            return back()->with('error', 'Unknown meeting provider.');
        }

        $providerRow = DB::table('meeting_providers')->where('key', $key)->first();
        if (! $providerRow) {
            return back()->with('error', 'This provider is not available.');
        }

        $isActive = (bool) $validated['is_active'];
        $isDefault = (bool) ($validated['is_default'] ?? false);

        // Merge posted creds over existing so blank fields (notably passwords)
        // never wipe stored secrets.
        $existing = $this->existingCredentials($school->id, $providerRow->id);
        $posted = $validated['credentials'] ?? [];
        $merged = $existing;
        foreach ($posted as $field => $value) {
            if ($value !== null && $value !== '') {
                $merged[$field] = $value;
            }
        }

        // Schema-driven required-field validation only when the provider is being enabled.
        if ($isActive) {
            $schema = $providerClass::schema();
            $errors = [];
            foreach ($schema['fields'] ?? [] as $field) {
                if (! empty($field['required']) && empty($merged[$field['key']] ?? null)) {
                    $errors["credentials.{$field['key']}"] = "{$field['label']} is required to enable {$schema['display_name']}.";
                }
            }
            if ($errors) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => reset($errors), 'errors' => collect($errors)->map(fn ($e) => [$e])->all()], 422);
                }

                return back()->withErrors($errors)->withInput();
            }
        }

        DB::transaction(function () use ($school, $providerRow, $isActive, $isDefault, $merged) {
            // A default must be active; if this one becomes default, clear the others.
            $effectiveDefault = $isActive && $isDefault;

            DB::table('school_meeting_provider')->updateOrInsert(
                ['school_id' => $school->id, 'meeting_provider_id' => $providerRow->id],
                [
                    'credentials' => $merged === [] ? null : Crypt::encryptString(json_encode($merged)),
                    'is_active'   => $isActive,
                    'is_default'  => $effectiveDefault,
                    'updated_at'  => now(),
                    'created_at'  => now(),
                ]
            );

            if ($effectiveDefault) {
                DB::table('school_meeting_provider')
                    ->where('school_id', $school->id)
                    ->where('meeting_provider_id', '!=', $providerRow->id)
                    ->update(['is_default' => false, 'updated_at' => now()]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => 'Live class provider settings saved.']);
        }

        return redirect()->route('school.study-center.live-classes.settings')
            ->with('success', 'Live class provider settings saved.');
    }

    /**
     * @return array<string,mixed>
     */
    private function existingCredentials(int $schoolId, int $providerId): array
    {
        $raw = DB::table('school_meeting_provider')
            ->where('school_id', $schoolId)
            ->where('meeting_provider_id', $providerId)
            ->value('credentials');

        return $this->decrypt($raw);
    }

    /**
     * @return array<string,mixed>
     */
    private function decrypt(?string $raw): array
    {
        if (! $raw) {
            return [];
        }
        try {
            $decoded = json_decode(Crypt::decryptString($raw), true);
        } catch (\Throwable $e) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
