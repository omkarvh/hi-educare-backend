<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Services\GatewayRegistry;
use Illuminate\Http\Request;

class GatewayController extends Controller
{
    public function index()
    {
        $mode = \App\Models\Setting::where('key', 'platform_payment_mode')->value('value') ?? 'sandbox';

        // Zone metadata: label + approximate centroid on the coverage map grid (60x28).
        $zoneMeta = [
            'north_america' => ['label' => 'North America', 'col' => 12, 'row' => 8],
            'latin_america' => ['label' => 'Latin America', 'col' => 19, 'row' => 20],
            'europe'        => ['label' => 'Europe',        'col' => 30, 'row' => 7],
            'africa'        => ['label' => 'Africa',        'col' => 31, 'row' => 16],
            'mena'          => ['label' => 'Middle East',   'col' => 36, 'row' => 11],
            'south_asia'    => ['label' => 'South Asia',    'col' => 41, 'row' => 12],
            'southeast_asia'=> ['label' => 'Southeast Asia','col' => 47, 'row' => 15],
            'global'        => ['label' => 'Global',        'col' => 0,  'row' => 0],
        ];

        $items = [];
        $zoneCounts = [];
        foreach (Gateway::where('type', 'payment')->withCount('schools')->orderBy('name')->get() as $gateway) {
            $schema = GatewayRegistry::schemaFor($gateway->name) ?? [];
            $zone = $this->zoneForRegion($schema['region'] ?? 'Global');

            $items[] = [
                'id'           => $gateway->id,
                'name'         => $gateway->name,
                'display_name' => $schema['display_name'] ?? $gateway->name,
                'region'       => $schema['region'] ?? 'Global',
                'zone'         => $zone,
                'zone_label'   => $zoneMeta[$zone]['label'] ?? 'Global',
                'flow'         => $schema['flow'] ?? 'redirect',
                'currencies'   => $schema['currencies'] ?? [],
                'countries'    => $schema['countries'] ?? [],
                'is_active'    => (bool) $gateway->is_active,
                'configured'   => $this->isConfigured($gateway, $mode),
                'schools_count'=> $gateway->schools_count,
                'initial'      => $this->initials($schema['display_name'] ?? $gateway->name),
                'logo'         => $this->logoUrl($gateway->name),
                'brand'        => $this->brandColor($schema['display_name'] ?? $gateway->name),
                'edit_url'     => route('superadmin.gateways.edit', $gateway->id),
                'show_url'     => route('superadmin.gateways.show', $gateway->id),
            ];
            if ($zone !== 'global') {
                $zoneCounts[$zone] = ($zoneCounts[$zone] ?? 0) + 1;
            }
        }

        // Order the grouped list roughly west-to-east, Global last.
        $zoneOrder = ['north_america', 'latin_america', 'europe', 'africa', 'mena', 'south_asia', 'southeast_asia', 'global'];
        $grouped = collect($items)->groupBy('zone')->sortBy(fn($g, $z) => array_search($z, $zoneOrder));

        $coverage = collect($zoneCounts)->map(fn($count, $zone) => array_merge($zoneMeta[$zone], ['key' => $zone, 'count' => $count]))->values();

        $stats = [
            'total'      => count($items),
            'zones'      => count($zoneCounts),
            'configured' => collect($items)->where('configured', true)->count(),
            'schools'    => \Illuminate\Support\Facades\DB::table('school_gateway')->distinct()->count('school_id'),
        ];

        return view('superadmin.gateways.index', [
            'grouped'  => $grouped,
            'zoneMeta' => $zoneMeta,
            'coverage' => $coverage,
            'stats'    => $stats,
            'mode'     => $mode,
        ]);
    }

    /** Map a gateway's declared region to a coarse world zone. */
    private function zoneForRegion(string $region): string
    {
        $r = strtolower($region);
        return match (true) {
            str_contains($r, 'crypto'), $r === 'global'                                  => 'global',
            str_contains($r, 'canada'), str_contains($r, 'us /')                          => 'north_america',
            str_contains($r, 'latin'), in_array($r, ['colombia', 'brazil', 'mexico'])     => 'latin_america',
            str_contains($r, 'europe'), $r === 'turkey', str_contains($r, 'cis')          => str_contains($r, 'turkey') ? 'mena' : 'europe',
            str_contains($r, 'africa'), in_array($r, ['kenya', 'nigeria'])                => 'africa',
            str_contains($r, 'mena'), str_contains($r, 'middle east'), $r === 'saudi arabia' => 'mena',
            in_array($r, ['india', 'pakistan', 'bangladesh', 'nepal', 'sri lanka'])       => 'south_asia',
            in_array($r, ['indonesia', 'malaysia', 'philippines', 'vietnam']), str_contains($r, 'southeast') => 'southeast_asia',
            default                                                                       => 'global',
        };
    }

    /** True when the stored credentials satisfy the gateway's required runtime keys for the mode. */
    private function isConfigured(Gateway $gateway, string $mode): bool
    {
        try {
            $stored = $gateway->credentials ?? [];
        } catch (\Throwable $e) {
            return false;
        }
        $class = GatewayRegistry::classFor($gateway->name);
        if (!$class || !is_array($stored)) {
            return false;
        }
        $required = $class::requiredRuntimeKeys($mode);
        if (empty($required)) {
            return !empty(array_filter($stored, fn($v) => $v !== '' && $v !== null));
        }
        $runtime = $class::runtimeCredentials($stored, $mode);
        foreach ($required as $key) {
            if (empty($runtime[$key])) {
                return false;
            }
        }
        return true;
    }

    private function initials(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $name);
        $parts = preg_split('/\s+/', trim($clean));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return ucfirst(substr($clean, 0, 2));
    }

    /** Real brand logo URL if one is vendored in public/images/gateways, else null. */
    private function logoUrl(string $name): ?string
    {
        foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
            if (file_exists(public_path("images/gateways/{$name}.{$ext}"))) {
                return asset("images/gateways/{$name}.{$ext}");
            }
        }
        return null;
    }

    /**
     * Deterministic brand colour for the initial-avatar fallback so each
     * gateway has a distinct, stable identity (not a flat all-blue chip).
     *
     * @return array{bg:string,fg:string}
     */
    private function brandColor(string $name): array
    {
        $hue = crc32($name) % 360;
        return [
            'bg' => "hsl({$hue}, 60%, 94%)",
            'fg' => "hsl({$hue}, 52%, 40%)",
        ];
    }

    public function create()
    {
        $settings = \App\Models\Setting::pluck('value', 'key');
        $currentMode = $settings['platform_payment_mode'] ?? 'sandbox';

        // Offer the self-describing gateways that aren't in the DB yet.
        $existing = Gateway::pluck('name')->map(fn($n) => strtolower($n))->all();
        $available = collect(GatewayRegistry::all())
            ->reject(fn($schema, $name) => in_array(strtolower($name), $existing))
            ->all();

        return view('superadmin.gateways.create', compact('currentMode', 'available'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:gateways,name',
            'type' => 'required|in:payment,sms',
            'is_active' => 'required|boolean',
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string',
        ]);

        Gateway::create($request->all());

        return redirect()->route('superadmin.gateways.index')->with('success', 'Gateway created successfully.');
    }

    public function edit(Gateway $gateway)
    {
        try {
            // Check if we can decrypt credentials
            $test = $gateway->credentials;
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            // If decryption fails, reset credentials to empty array preventing view crash
            $gateway->credentials = [];
            session()->flash('error', 'Authentication keys could not be decrypted and have been reset. Please enter them again.');
        }

        $settings = \App\Models\Setting::pluck('value', 'key');
        $currentMode = $settings['platform_payment_mode'] ?? 'sandbox';

        // Self-describing schema for this gateway drives which fields to show.
        $schema = GatewayRegistry::schemaFor($gateway->name);

        return view('superadmin.gateways.edit', compact('gateway', 'currentMode', 'schema'));
    }

    /**
     * Drawer content for a single gateway (lazy-loaded by the console).
     * Read-only self-documentation (setup steps, webhook URL, field reference,
     * config status) plus the credential form. AJAX returns the partial;
     * a direct hit falls back to the full edit page.
     */
    public function show(Request $request, Gateway $gateway)
    {
        if (!$request->ajax()) {
            return redirect()->route('superadmin.gateways.edit', $gateway->id);
        }

        // Guard against un-decryptable legacy ciphertext (mirrors edit()).
        try {
            $stored = $gateway->credentials ?? [];
            if (!is_array($stored)) {
                $stored = [];
            }
        } catch (\Throwable $e) {
            $stored = [];
        }

        $mode   = \App\Models\Setting::where('key', 'platform_payment_mode')->value('value') ?? 'sandbox';
        $schema = GatewayRegistry::schemaFor($gateway->name);
        $class  = GatewayRegistry::classFor($gateway->name);

        // Which required runtime keys are present for the ACTIVE platform mode.
        $required = $class ? $class::requiredRuntimeKeys($mode) : [];
        $runtime  = $class ? $class::runtimeCredentials($stored, $mode) : [];
        $missing  = array_values(array_filter($required, fn($k) => empty($runtime[$k])));

        // Key-presence validation for BOTH modes (no external calls) — powers the Test tab.
        $validation = [];
        foreach (['live', 'sandbox'] as $m) {
            $req = $class ? $class::requiredRuntimeKeys($m) : [];
            $rt  = $class ? $class::runtimeCredentials($stored, $m) : [];
            $keys = [];
            foreach ($req as $k) {
                $keys[$k] = !empty($rt[$k]);
            }
            $validation[$m] = [
                'required' => $req,
                'keys'     => $keys,
                // No required keys (e.g. manual gateways) → configured if any field is set.
                'ok'       => empty($req)
                    ? !empty(array_filter($stored, fn($v) => $v !== '' && $v !== null))
                    : !in_array(false, $keys, true),
            ];
        }

        // Webhook target — identical to what the gateway drivers post to.
        $webhook = $schema['webhook'] ?? ['signature_header' => null, 'verify' => 'hmac'];
        $verifyLabels = [
            'hmac'          => 'HMAC signature',
            'response_hash' => 'Response hash',
            'header_equals' => 'Header match',
            'none'          => 'No signature verification',
        ];

        return view('superadmin.gateways._drawer', [
            'gateway'      => $gateway,
            'stored'       => $stored,
            'schema'       => $schema,
            'logo'         => $this->logoUrl($gateway->name),
            'brand'        => $this->brandColor($schema['display_name'] ?? $gateway->name),
            'mode'         => $mode,
            'configured'   => $this->isConfigured($gateway, $mode),
            'requiredKeys' => $required,
            'missingKeys'  => $missing,
            'webhookUrl'   => route('webhooks.handle', ['provider' => strtolower($gateway->name)]),
            'webhookMeta'  => $webhook,
            'verifyLabel'  => $verifyLabels[$webhook['verify'] ?? 'hmac'] ?? ucfirst($webhook['verify'] ?? 'hmac'),
            'validation'   => $validation,
        ]);
    }

    /**
     * Bulk activate / deactivate gateways. Only touches is_active — never
     * credentials — so it's safe against the encrypted cast.
     */
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids'       => 'required|array',
            'ids.*'     => 'integer|exists:gateways,id',
            'is_active' => 'required|boolean',
        ]);

        $active = $request->boolean('is_active');
        $count  = Gateway::whereIn('id', $data['ids'])->update(['is_active' => $active]);

        return back()->with('success', "{$count} gateway(s) " . ($active ? 'activated' : 'deactivated') . '.');
    }

    /**
     * Stream the gateway list as CSV (name, region, flow, configured, active, schools).
     */
    public function export()
    {
        $mode = \App\Models\Setting::where('key', 'platform_payment_mode')->value('value') ?? 'sandbox';
        $gateways = Gateway::where('type', 'payment')->withCount('schools')->orderBy('name')->get();

        $callback = function () use ($gateways, $mode) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Display name', 'Region', 'Flow', 'Currencies', 'Countries', "Configured ({$mode})", 'Status', 'Schools']);
            foreach ($gateways as $g) {
                $schema = GatewayRegistry::schemaFor($g->name) ?? [];
                fputcsv($out, [
                    $g->name,
                    $schema['display_name'] ?? $g->name,
                    $schema['region'] ?? 'Global',
                    $schema['flow'] ?? 'redirect',
                    implode(' ', $schema['currencies'] ?? []),
                    implode(' ', $schema['countries'] ?? []),
                    $this->isConfigured($g, $mode) ? 'yes' : 'no',
                    $g->is_active ? 'active' : 'inactive',
                    $g->schools_count,
                ]);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, 'payment-gateways-' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function update(Request $request, Gateway $gateway)
    {
        $request->validate([
            'name' => 'required|string|unique:gateways,name,' . $gateway->id,
            'type' => 'required|in:payment,sms',
            'is_active' => 'required|boolean',
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string',
        ]);

        try {
            $gateway->update($request->all());
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            // Old data is garbage. Force update using Query Builder + manual encryption.
            // We strip 'credentials' from $request->all() and handle it manually.
            $data = $request->except(['credentials', '_token', '_method']);

            // Manually encrypt the credentials in the EXACT format the model's
            // `encrypted:array` cast reads back: encryptString(json_encode(...)).
            // NOTE: Crypt::encrypt() (serialize=true) would write a PHP-serialized
            // body that the cast's json_decode(decryptString(...)) reads back as
            // null — silently wiping the credentials. Verified via tinker.
            $encryptedCredentials = \Illuminate\Support\Facades\Crypt::encryptString(
                json_encode($request->input('credentials') ?? [])
            );
            $data['credentials'] = $encryptedCredentials;
            $data['updated_at'] = now();

            \Illuminate\Support\Facades\DB::table('gateways')->where('id', $gateway->id)->update($data);
        }

        return redirect()->route('superadmin.gateways.index')->with('success', 'Gateway updated successfully.');
    }

    public function destroy(Gateway $gateway)
    {
        // You might want to add logic here to prevent deletion if the gateway is in use by a school
        $gateway->delete();
        return redirect()->route('superadmin.gateways.index')->with('success', 'Gateway deleted successfully.');
    }
}
