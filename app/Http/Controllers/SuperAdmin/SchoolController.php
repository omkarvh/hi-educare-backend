<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Models\FeeDeposit;
use App\Models\Event;
use App\Models\OnboardingTemplate;
use App\Services\Onboarding\SchoolProvisioningServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use App\Services\Tenancy\SchoolDataMap;


class SchoolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, SchoolDataMap $map)
    {
        // Dynamically compute total scoped rows from ALL tenant tables (those with
        // a school_id column) via SchoolDataMap. Uses a UNION-ALL derived table
        // joined once — O(n-tables) total — instead of per-row correlated subqueries.
        // Dependent tables (linked via FK chain, no school_id) are excluded here;
        // the per-school Data Explorer has the fully-resolved count.
        $tenantTables = $map->tenantTables();
        $unionParts = array_map(
            fn(string $t) => "SELECT `school_id`, COUNT(*) AS `cnt` FROM `{$t}` GROUP BY `school_id`",
            $tenantTables
        );
        $unionSql = implode(' UNION ALL ', $unionParts);

        $query = School::query()
            ->with('plan')
            ->select('schools.*')
            ->selectRaw('COALESCE(`_rc`.`total_rows`, 0) AS `total_rows`')
            ->leftJoin(
                DB::raw("(SELECT `school_id`, SUM(`cnt`) AS `total_rows` FROM ({$unionSql}) AS `_u` GROUP BY `school_id`) AS `_rc`"),
                '_rc.school_id', '=', 'schools.id'
            );

        // --- Status tab (also a virtual "expiring" tab: subscription ends within 30 days) ---
        $status = $request->query('status');
        if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
            $query->where('status', $status);
        } elseif ($status === 'expiring') {
            $query->whereNotNull('subscription_ends_at')
                  ->whereBetween('subscription_ends_at', [now(), now()->copy()->addDays(30)]);
        } else {
            $status = 'all';
        }

        // --- Plan filter ---
        if ($request->filled('plan')) {
            $query->where('plan_id', $request->query('plan'));
        }

        // --- Registered date range (presets) ---
        match ($request->query('registered')) {
            '7d'   => $query->where('created_at', '>=', now()->subDays(7)),
            '30d'  => $query->where('created_at', '>=', now()->subDays(30)),
            '90d'  => $query->where('created_at', '>=', now()->subDays(90)),
            'year' => $query->where('created_at', '>=', now()->subYear()),
            default => null,
        };

        // --- Free-text search on name / email ---
        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            });
        }

        // --- Sort (default: most DB rows first so heavy-usage schools surface) ---
        match ($request->query('sort')) {
            'newest'    => $query->latest(),
            'oldest'    => $query->oldest(),
            'name_asc'  => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'expiry'    => $query->orderByRaw('subscription_ends_at IS NULL, subscription_ends_at ASC'),
            default     => $query->orderByDesc('total_rows'),
        };

        $schools = $query->paginate(15)->withQueryString();

        // --- Tab counts (independent of the active tab / search) ---
        $counts = [
            'all'       => School::count(),
            'active'    => School::where('status', 'active')->count(),
            'inactive'  => School::where('status', 'inactive')->count(),
            'suspended' => School::where('status', 'suspended')->count(),
            'expiring'  => School::whereNotNull('subscription_ends_at')
                                ->whereBetween('subscription_ends_at', [now(), now()->copy()->addDays(30)])
                                ->count(),
        ];

        $plans = Plan::orderBy('name')->get(['id', 'name']);

        return view('superadmin.schools.index', compact('schools', 'counts', 'plans', 'status'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $plans = Plan::all();
        if ($plans->isEmpty()) {
            return redirect()->route('superadmin.plans.create')->with('error', 'Please create a subscription plan before adding a school.');
        }

        // Active onboarding templates to optionally pre-seed the new school.
        $onboardingTemplates = OnboardingTemplate::active()
            ->withCount('items')
            ->orderBy('country_code')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('superadmin.schools.create', compact('plans', 'onboardingTemplates'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_phone' => ['nullable', 'string', 'max:25'],
            'custom_subscription_ends_at' => ['nullable', 'date'],
            // Check uniqueness in BOTH 'users' table AND 'schools' table
            'admin_email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                'unique:schools,email'
            ],

            'plan_id' => ['required', 'exists:plans,id'],
            'subscription_type' => ['required', 'in:monthly,yearly'],
            'onboarding_template_id' => ['nullable', 'exists:onboarding_templates,id'],
        ]);

        // =========================================================================
        // THE FIX STARTS HERE
        // =========================================================================

        // 1. Generate a plain-text password.
        $plainPassword = Str::random(10);

        // 2. Generate Unique Slug
        // We use Str::slug to create a URL-friendly version of the name.
        // Then we ensure it's unique by checking the database.
        $originalSlug = Str::slug($request->school_name);
        $slug = $originalSlug;
        $count = 1;
        while (School::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$count}";
            $count++;
        }

        $subscription_ends_at = $request->custom_subscription_ends_at
            ? Carbon::parse($request->custom_subscription_ends_at)
            : (($request->subscription_type === 'monthly')
                ? now()->addMonth()
                : now()->addYear());

        $school = School::create([
            'name' => $request->school_name,
            'slug' => $slug, // <--- Add the slug here
            'email' => $request->admin_email,
            'phone' => $request->admin_phone,
            'status' => 'active',
            'plan_id' => $request->plan_id,
            'subscription_ends_at' => $subscription_ends_at,
            'online_fee_payment_enabled' => false,
            'sms_notifications_enabled' => false,
            // Platform-SMTP email is on for new schools by default (basic channel);
            // the superadmin can switch it off from the school edit page.
            'mail_notifications_enabled' => true,
            // AUTO-APPLY DEFAULT THEME
            'dashboard_style' => \App\Models\Setting::where('key', 'default_dashboard_theme')->value('value') ?? 'classic',
        ]);

        $schoolAdmin = User::create([
            'name' => $request->admin_name,
            'email' => $request->admin_email,
            'password' => Hash::make($plainPassword),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
            // Auto-verify: superadmin-created admins never receive a verification
            // link (no Registered event fires here), yet /dashboard and the whole
            // school route group enforce the 'verified' middleware — without this
            // the new admin is bounced to /verify-email forever and can never
            // reach the onboarding wizard.
            'email_verified_at' => now(),
        ]);

        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole) {
            $schoolAdmin->assignRole($adminRole);
        }

        // Auto-provision fee receipt template and numbering config
        // so receipts work out-of-the-box without manual setup.
        app(\App\Services\FeeReceiptFallbackService::class)->resolveTemplate($school);

        // Optionally pre-seed the school's structure from a region onboarding template.
        // A seeding failure must not abort school creation — log and surface a warning.
        $seedNote = '';
        if ($request->filled('onboarding_template_id')) {
            try {
                $template = OnboardingTemplate::with('items')->findOrFail($request->onboarding_template_id);

                // Inherit the template's region so the onboarding wizard later offers matching templates.
                if (! $school->country_code && $template->country_code) {
                    $school->forceFill(['country_code' => $template->country_code])->save();
                }

                $result = app(SchoolProvisioningServiceInterface::class)->applyTemplate($school, $template);
                $seedNote = "<br><strong>Preseeded from \"{$template->name}\":</strong> "
                    . "{$result->created('classes')} classes, {$result->created('subjects')} subjects, "
                    . "{$result->created('grades')} grades, {$result->created('fees')} fee types.";
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('School onboarding preseed failed.', [
                    'school_id' => $school->id,
                    'template_id' => $request->onboarding_template_id,
                    'error' => $e->getMessage(),
                ]);
                $seedNote = '<br><span class="text-warning">School created, but onboarding preseed failed — the admin can run the onboarding wizard manually.</span>';
            }
        }

        $successMessage = "School created successfully for {$request->school_name}.<br>" .
            "<strong>Admin Email:</strong> {$request->admin_email}<br>" .
            "<strong>Admin Password:</strong> <code id='admin-password'>{$plainPassword}</code>" .
            "<button class='btn btn-sm btn-light ml-2' onclick='copyPassword()'><i class='fas fa-copy'></i> Copy</button>" .
            $seedNote;

        return redirect()->route('superadmin.schools.index')->with('success', $successMessage);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(School $school)
    {
        $plans = Plan::all();
        return view('superadmin.schools.edit', compact('school', 'plans'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, School $school)
    {
        // 1. Find the Admin User associated with this school first
        $adminUser = $school->users()->where('user_type', 'school_admin')->first();
        $adminUserId = $adminUser ? $adminUser->id : null;

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // ADD SLUG VALIDATION
            'slug' => ['required', 'string', 'max:255', 'unique:schools,slug,' . $school->id],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:schools,email,' . $school->id,
                'unique:users,email,' . $adminUserId
            ],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'plan_id' => ['required', 'exists:plans,id'],
            'subscription_ends_at' => ['nullable', 'date'],
            'online_fee_payment_enabled' => ['required', 'boolean'],
            'sms_notifications_enabled' => ['required', 'boolean'],
            'mail_notifications_enabled' => ['required', 'boolean'],
            'restricted_modules' => ['nullable', 'array'],
            'custom_domain' => ['nullable', 'string', 'max:255', 'unique:schools,custom_domain,' . $school->id],
            'domain_status' => ['required', 'in:pending,active,failed'],
            'login_style' => ['required', 'in:' . implode(',', array_keys(config('login_styles', [])))],
            // Custom login design builder fields.
            'custom_login_config'                        => 'nullable|array',
            'custom_login_config.layout'                 => 'nullable|in:split,centered',
            'custom_login_config.bg_type'                => 'nullable|in:solid,gradient,image',
            'custom_login_config.bg_color'               => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.bg_gradient_from'       => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.bg_gradient_to'         => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.bg_gradient_angle'      => 'nullable|integer|min:0|max:360',
            'custom_login_config.bg_image_file'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'custom_login_config.panel_bg'               => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.panel_opacity'          => 'nullable|integer|min:0|max:100',
            'custom_login_config.panel_blur'             => 'nullable|integer|min:0|max:30',
            'custom_login_config.accent_color'           => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.text_color'             => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'custom_login_config.heading_text'           => 'nullable|string|max:100',
            'custom_login_config.subheading_text'        => 'nullable|string|max:200',
            'custom_login_config.font'                   => 'nullable|in:Inter,Lexend,Poppins,Outfit,Plus Jakarta Sans',
            'custom_login_config.button_radius'          => 'nullable|in:rounded-none,rounded-lg,rounded-xl,rounded-full',
            'custom_login_config.footer_text'            => 'nullable|string|max:200',

            // Per-school Firebase app config (white-label / Tier B).
            'fcm_app_config'                   => 'nullable|array',
            'fcm_app_config.is_active'         => 'nullable',
            'fcm_app_config.appId'             => 'nullable|string|max:255',
            'fcm_app_config.apiKey'            => 'nullable|string|max:255',
            'fcm_app_config.messagingSenderId' => 'nullable|string|max:255',
            'fcm_app_config.projectId'         => 'nullable|string|max:255',
            'fcm_app_config.storageBucket'     => 'nullable|string|max:255',
            'fcm_app_config.staff'             => 'nullable|array',
            'fcm_app_config.staff.appId'       => 'nullable|string|max:255',
            'fcm_app_config.staff.apiKey'      => 'nullable|string|max:255',
            'fcm_app_config.driver'            => 'nullable|array',
            'fcm_app_config.driver.appId'      => 'nullable|string|max:255',
            'fcm_app_config.driver.apiKey'     => 'nullable|string|max:255',
        ]);

        $data = [
            'name' => $request->name,
            'slug' => Str::slug($request->slug), // Ensure it's URL friendly
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => $request->status,
            'plan_id' => $request->plan_id,
            'subscription_ends_at' => $request->subscription_ends_at,
            'online_fee_payment_enabled' => $request->input('online_fee_payment_enabled', 0),
            'sms_notifications_enabled' => $request->input('sms_notifications_enabled', 0),
            'mail_notifications_enabled' => $request->input('mail_notifications_enabled', 0),
            'restricted_modules' => $request->input('restricted_modules', []),
            'custom_domain' => $request->custom_domain,
            'domain_status' => $request->domain_status,
            'login_style' => $request->login_style,
        ];

        // 3. Handle Slug Update (Only if name changes)
        // If the school name has changed, we might want to update the slug.
        // However, changing slugs can break existing shared links.
        // Best practice: Only update slug if it is empty, or explicitly requested. 
        // For now, let's auto-generate if missing, or regenerate if name changed significantly.
        if (empty($school->slug) || $school->name !== $request->name) {
            $originalSlug = Str::slug($request->name);
            $slug = $originalSlug;
            $count = 1;
            // Check uniqueness excluding current school
            while (School::where('slug', $slug)->where('id', '!=', $school->id)->exists()) {
                $slug = "{$originalSlug}-{$count}";
                $count++;
            }
            $data['slug'] = $slug;
        }

        // ── Custom Login Config: process nested array → JSON.
        if ($request->has('custom_login_config') && $request->login_style === 'custom') {
            $clConfig = $request->input('custom_login_config', []);

            // Handle background image upload.
            if ($request->hasFile('custom_login_config.bg_image_file')) {
                $existing = is_array($school->custom_login_config) ? $school->custom_login_config : [];
                if (!empty($existing['bg_image'])) {
                    Storage::disk('public')->delete($existing['bg_image']);
                }
                $clConfig['bg_image'] = $request->file('custom_login_config.bg_image_file')
                    ->store('login_backgrounds/school_' . $school->id, 'public');
            } else {
                $existing = is_array($school->custom_login_config) ? $school->custom_login_config : [];
                if (!empty($existing['bg_image'])) {
                    $clConfig['bg_image'] = $existing['bg_image'];
                }
            }

            unset($clConfig['bg_image_file']);

            // Cast numeric fields.
            foreach (['bg_gradient_angle', 'panel_opacity', 'panel_blur'] as $numField) {
                if (isset($clConfig[$numField])) {
                    $clConfig[$numField] = (int) $clConfig[$numField];
                }
            }

            $data['custom_login_config'] = $clConfig;
        }

        // 4. Update the School Record
        $school->update($data);

        // ── Per-school Firebase app config (white-label / Tier B).
        // Only the 5 client-config keys; blanks are stripped so they inherit the
        // platform-global config at resolve time.
        $fcmInput  = $request->input('fcm_app_config', []);
        $appConfig = array_filter([
            'appId'             => $fcmInput['appId'] ?? null,
            'apiKey'            => $fcmInput['apiKey'] ?? null,
            'messagingSenderId' => $fcmInput['messagingSenderId'] ?? null,
            'projectId'         => $fcmInput['projectId'] ?? null,
            'storageBucket'     => $fcmInput['storageBucket'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        // A school shipping its own apps ships SEVERAL packages — each one's
        // App ID lives in a nested overlay applied only to that app's logins.
        foreach (\App\Services\FcmService::OVERLAY_APPS as $overlayApp) {
            $overlay = array_filter([
                'appId'  => $fcmInput[$overlayApp]['appId'] ?? null,
                'apiKey' => $fcmInput[$overlayApp]['apiKey'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');

            if (!empty($overlay)) {
                $appConfig[$overlayApp] = $overlay;
            }
        }

        if (!empty($appConfig)) {
            $school->fcmConfig()->updateOrCreate([], [
                'is_active'  => (bool) ($fcmInput['is_active'] ?? false),
                'app_config' => $appConfig,
            ]);
        } elseif ($school->fcmConfig) {
            // All fields cleared — drop the override so the school reverts to global.
            $school->fcmConfig()->delete();
        }

        // 5. THE FIX: Update the associated Admin User Record
        if ($adminUser) {
            $adminUser->update([
                'email' => $request->email,
            ]);
        }

        return redirect()->route('superadmin.schools.index')->with('success', 'School details updated successfully!');
    }

    /**
     * Save (or clear) a school's per-school branding OVERRIDE for the mobile apps.
     *
     * Dedicated form/route so the critical school `update()` path is untouched. The
     * override is stored in `schools.branding` (JSON, nullable). "Use platform
     * default" wipes it (NULL ⇒ inherit). The mobile logo (`logo_override`) is a
     * SEPARATE asset from the web `schools.logo`. Blank fields keep their prior value.
     * See docs/dynamic-branding-plan.md §4.1/§4.6.
     *
     * The optional `apps[{key}]` blocks are the PER-APP overlay, stored under
     * `branding['apps'][{key}]` (docs/per-app-branding-plan.md). They sit beside
     * the base block and `terms` in the same column, so every write here merges.
     */
    public function updateBranding(Request $request, School $school)
    {
        $hex = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        $rules = [
            'app_name'         => 'nullable|string|max:40',
            'colors_primary'   => $hex,
            'colors_secondary' => $hex,
            'colors_tertiary'  => $hex,
            'colors_accent'    => $hex,
            'logo_override'    => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ];

        foreach (\App\Services\BrandingService::appKeys() as $appKey) {
            $rules["apps.{$appKey}.app_name"] = 'nullable|string|max:40';
            $rules["apps.{$appKey}.app_logo"] = 'nullable|image|mimes:png,jpg,jpeg|max:2048';

            foreach (\App\Services\BrandingService::tokensFor($appKey) as $token) {
                $rules["apps.{$appKey}.{$token}"] = $hex;
            }
        }

        $request->validate($rules);

        $branding = is_array($school->branding) ? $school->branding : [];

        // "Use platform default" → drop the BRAND override (and its logo assets),
        // including every per-app overlay. The school's academic wording lives in
        // the same column under 'terms' (see School\SettingController::
        // updateTerminology) and is a different feature with its own reset — a
        // branding reset must not wipe it.
        if ($request->boolean('use_platform_default')) {
            if (!empty($branding['logo_override'])) {
                Storage::disk('public')->delete($branding['logo_override']);
            }
            foreach ((array) ($branding['apps'] ?? []) as $block) {
                if (!empty($block['logo_override'])) {
                    Storage::disk('public')->delete($block['logo_override']);
                }
            }
            $terms = $branding['terms'] ?? null;
            $school->update(['branding' => is_array($terms) ? ['terms' => $terms] : null]);
            app(\App\Services\BrandingService::class)->flushSchool($school->id);

            return redirect()->to(route('superadmin.schools.edit', $school) . '#school-branding')
                ->with('success', 'School reset to platform-default branding.');
        }

        if ($request->filled('app_name')) {
            $branding['app_name'] = mb_substr(trim($request->input('app_name')), 0, 40);
        }

        $colors = $branding['colors'] ?? [];
        foreach (['primary', 'secondary', 'tertiary', 'accent'] as $c) {
            $field = 'colors_' . $c;
            if ($request->filled($field)) {
                $colors[$c] = strtoupper($request->input($field));
            }
        }
        if (!empty($colors)) {
            $branding['colors'] = $colors;
        }

        if ($request->hasFile('logo_override')) {
            if (!empty($branding['logo_override'])) {
                Storage::disk('public')->delete($branding['logo_override']);
            }
            $branding['logo_override'] = $request->file('logo_override')
                ->store('branding/school_' . $school->id, 'public');
        }

        $branding = $this->mergeSchoolAppOverlays($request, $school, $branding);

        $school->update(['branding' => !empty($branding) ? $branding : null]);
        app(\App\Services\BrandingService::class)->flushSchool($school->id);

        return redirect()->to(route('superadmin.schools.edit', $school) . '#school-branding')
            ->with('success', 'School branding saved.');
    }

    /**
     * Merge the submitted `apps[{key}]` blocks into `branding['apps']`.
     *
     * Mirrors the platform-side semantics (SuperAdmin\SettingController::
     * saveAppOverlays): an app whose block is absent is untouched, unticking
     * "Customise" REMOVES that app's block (removal is the only way back to
     * inheriting), and a blank field inside a customised app drops that key —
     * the UI shows inherited values as placeholders, so blank means inherit.
     *
     * @param  array<string, mixed> $branding
     * @return array<string, mixed>
     */
    private function mergeSchoolAppOverlays(Request $request, School $school, array $branding): array
    {
        $apps = is_array($branding['apps'] ?? null) ? $branding['apps'] : [];

        foreach (\App\Services\BrandingService::appKeys() as $appKey) {
            if (!$request->has("apps.{$appKey}")) {
                continue;
            }

            $submitted = (array) $request->input("apps.{$appKey}", []);
            $existing  = is_array($apps[$appKey] ?? null) ? $apps[$appKey] : [];

            // Dropping back to inherit: forget the block and its logo asset.
            if (empty($submitted['customise'])) {
                if (!empty($existing['logo_override'])) {
                    Storage::disk('public')->delete($existing['logo_override']);
                }
                unset($apps[$appKey]);
                continue;
            }

            $block = [];

            $name = trim((string) ($submitted['app_name'] ?? ''));
            if ($name !== '') {
                $block['app_name'] = mb_substr($name, 0, 40);
            }

            $colors = [];
            foreach (\App\Services\BrandingService::tokensFor($appKey) as $token) {
                $value = trim((string) ($submitted[$token] ?? ''));
                if ($value !== '') {
                    $colors[$token] = strtoupper($value);
                }
            }
            if ($colors !== []) {
                $block['colors'] = $colors;
            }

            // Logo: upload replaces, "remove" clears, otherwise the prior one stays.
            if ($request->hasFile("apps.{$appKey}.app_logo")) {
                if (!empty($existing['logo_override'])) {
                    Storage::disk('public')->delete($existing['logo_override']);
                }
                $block['logo_override'] = $request->file("apps.{$appKey}.app_logo")
                    ->store('branding/school_' . $school->id, 'public');
            } elseif (!empty($submitted['remove_logo'])) {
                if (!empty($existing['logo_override'])) {
                    Storage::disk('public')->delete($existing['logo_override']);
                }
            } elseif (!empty($existing['logo_override'])) {
                $block['logo_override'] = $existing['logo_override'];
            }

            // An empty block would resolve identically to no block — don't store one.
            if ($block === []) {
                unset($apps[$appKey]);
            } else {
                $apps[$appKey] = $block;
            }
        }

        if ($apps === []) {
            unset($branding['apps']);
        } else {
            $branding['apps'] = $apps;
        }

        return $branding;
    }

    /**
     * Show the termination/dry-run investigation view.
     */
    public function terminate(School $school)
    {
        $schoolId = $school->id;

        // Calculate database row statistics
        $stats = [
            'users' => DB::table('users')->where('school_id', $schoolId)->count(),
            'students' => DB::table('students')->where('school_id', $schoolId)->count(),
            'staff' => DB::table('staff')->where('school_id', $schoolId)->count(),
            'fee_deposits' => DB::table('fee_deposits')->where('school_id', $schoolId)->count(),
            'student_attendance' => DB::table('student_attendances')->where('school_id', $schoolId)->count(),
            'staff_attendance' => DB::table('staff_attendances')->where('school_id', $schoolId)->count(),
            'homework' => DB::table('homework')->where('school_id', $schoolId)->count(),
            'library_books' => DB::table('library_books')->where('school_id', $schoolId)->count(),
        ];

        // Dry-run file path calculation
        $filePaths = [];
        $fileMap = [
            'admission_enquiries' => ['photo'],
            'expenses' => ['attachment'],
            'homework' => ['file_path'],
            'incomes' => ['attachment'],
            'library_books' => ['cover_image'],
            'online_payment_records' => ['proof_file'],
            'staff' => ['photo'],
            'student_uploaded_marksheets' => ['file_path'],
            'students' => ['photo'],
            'visitor_logs' => ['photo'],
            'import_tasks' => ['file_path'],
        ];

        foreach ($fileMap as $table => $columns) {
            if (Schema::hasTable($table)) {
                $query = DB::table($table)->where('school_id', $schoolId);
                foreach ($columns as $column) {
                    $paths = $query->clone()->whereNotNull($column)->pluck($column)->toArray();
                    $filePaths = array_merge($filePaths, $paths);
                }
            }
        }

        $studentIds = DB::table('students')->where('school_id', $schoolId)->pluck('id');
        if ($studentIds->isNotEmpty()) {
            $filePaths = array_merge($filePaths, DB::table('student_documents')->whereIn('student_id', $studentIds)->pluck('file_path')->toArray());
            if (Schema::hasTable('homework_submissions')) {
                $filePaths = array_merge($filePaths, DB::table('homework_submissions')->whereIn('student_id', $studentIds)->pluck('file_path')->toArray());
            }
        }

        $staffIds = DB::table('staff')->where('school_id', $schoolId)->pluck('id');
        if ($staffIds->isNotEmpty()) {
            $filePaths = array_merge($filePaths, DB::table('staff_documents')->whereIn('staff_id', $staffIds)->pluck('file_path')->toArray());
        }

        $kbArticleIds = DB::table('kb_articles')->where('school_id', $schoolId)->pluck('id');
        if ($kbArticleIds->isNotEmpty()) {
            $filePaths = array_merge($filePaths, DB::table('kb_article_attachments')->whereIn('kb_article_id', $kbArticleIds)->pluck('file_path')->toArray());
        }

        $filePaths[] = $school->logo;
        $filePaths[] = $school->favicon;
        $filePaths[] = $school->signature;

        $uniquePaths = array_unique(array_filter($filePaths));
        $totalFiles = count($uniquePaths);
        $totalFileSize = 0;

        foreach ($uniquePaths as $path) {
            // Private PII may live on media_private now — size it wherever it is.
            $disk = Storage::disk(\App\Support\Media::existingDiskName($path));
            if ($disk->exists($path)) {
                $totalFileSize += $disk->size($path);
            }
        }
        
        $totalFileSizeMB = round($totalFileSize / 1024 / 1024, 2);

        return view('superadmin.schools.terminate', compact('school', 'stats', 'totalFiles', 'totalFileSizeMB'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * Delegates to SchoolPurgeService, which drives a complete, orphan-free purge from
     * SchoolDataMap (the same tenant boundary used by backup/restore/explorer) instead of
     * relying on DB cascades — 6 tenant tables have no cascading FK and would otherwise
     * leave orphaned rows.
     */
    public function destroy(School $school)
    {
        app(\App\Services\Tenancy\SchoolPurgeService::class)->purge($school);

        return redirect()->route('superadmin.schools.index')->with('success', 'School and all associated data surgically deleted!');
    }

    public function analytics(School $school)
    {
        $school->load('plan');

        // --- Basic KPIs ---
        $studentCount = $school->students()->count();
        $staffCount = $school->staff()->count();

        // --- Storage Calculation with Breakdown ---
        // WARNING: This can be slow. Consider caching this result.
        $storageBreakdown = [];
        $directories = [
            'student_photos' => 'Student Photos',
            'student_documents' => 'Student Docs',
            'staff_photos' => 'Staff Photos',
            'staff_documents' => 'Staff Docs',
            'logos' => 'Logos',
            'homework_attachments' => 'Homework',
            // Add other relevant directories here
        ];

        foreach ($directories as $dir => $label) {
            $path = storage_path("app/public/{$dir}");
            if (!File::exists($path)) continue;

            // Simplified logic: for school-specific directories, sum all files.
            // This assumes a structure like storage/app/public/student_documents/{student_id}/*
            // You may need to refine this based on your exact file storage logic.
            $files = File::allFiles($path);
            $size = 0;
            foreach ($files as $file) {
                // This is a simplified check. A more robust way is to link files to schools in the DB.
                if (
                    $school->students()->whereHas('documents', fn($q) => $q->where('file_path', 'like', '%' . $file->getFilename() . '%'))->exists() ||
                    $school->staff()->whereHas('documents', fn($q) => $q->where('file_path', 'like', '%' . $file->getFilename() . '%'))->exists() ||
                    Str::contains($file->getFilename(), 'school_' . $school->id) || Str::contains($school->logo, $file->getFilename())
                ) {
                    $size += $file->getSize();
                }
            }
            if ($size > 0) {
                $storageBreakdown[$label] = round($size / 1024 / 1024, 2);
            }
        }
        $storageUsedMB = array_sum($storageBreakdown);

        // --- NEW: Setup Status Checklist ---
        $setupStatus = [
            'academic_session' => $school->academicSessions()->where('is_current', true)->exists(),
            'classes_sections' => $school->schoolClasses()->whereHas('sections')->exists(),
            'subjects' => $school->subjects()->exists(),
            'payment_gateway' => $school->gateways()->where('school_gateway.is_active', true)->exists(),
            'fees_assigned' => $school->studentFees()->exists(),
        ];

        // --- NEW: User Breakdown Data ---
        $userBreakdown = $school->users()
            ->select('user_type', DB::raw('count(*) as count'))
            ->groupBy('user_type')
            ->get()->pluck('count', 'user_type');

        // --- NEW: Student Growth Chart Data (Last 12 Months) ---
        // (This logic is already good, no changes needed)
        $studentGrowth = $school->students()
            ->select(DB::raw('count(id) as `count`'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"))
            ->where('created_at', '>=', now()->subYear())
            ->groupBy('month')->get()->pluck('count', 'month');
        $studentLabels = [];
        $studentData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $studentLabels[] = now()->subMonths($i)->format('M Y');
            $studentData[] = $studentGrowth[$month] ?? 0;
        }

        // --- NEW: Fee Collection Chart Data (Last 12 Months) ---
        // (This logic is also fine, no changes needed)
        $feeCollection = FeeDeposit::where('school_id', $school->id)
            ->select(DB::raw('sum(amount) as `total`'), DB::raw("DATE_FORMAT(payment_date, '%Y-%m') as month"))
            ->where('payment_date', '>=', now()->subYear())
            ->groupBy('month')->get()->pluck('total', 'month');
        $feeLabels = [];
        $feeData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $feeLabels[] = now()->subMonths($i)->format('M Y');
            $feeData[] = $feeCollection[$month] ?? 0;
        }

        // --- NEW: Calendar Events ---
        $studentClassIds = $school->schoolClasses()->pluck('id');
        $events = Event::where('school_id', $school->id)
            ->where(function ($query) use ($studentClassIds) {
                $query->whereNull('eventable_id') // School-wide events
                    ->orWhere(function ($q) use ($studentClassIds) {
                        $q->where('eventable_type', \App\Models\SchoolClass::class)
                            ->whereIn('eventable_id', $studentClassIds);
                    });
            })->get();

        $calendarEvents = $events->map(function ($event) {
            return [
                'title' => $event->title,
                'start' => $event->start_date->format('Y-m-d'),
                'end' => $event->end_date->addDay()->format('Y-m-d'),
                'backgroundColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
                'borderColor' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
            ];
        });

        return view('superadmin.schools.analytics', compact(
            'school',
            'studentCount',
            'staffCount',
            'storageUsedMB',
            'storageBreakdown',
            'setupStatus',
            'userBreakdown',
            'studentLabels',
            'studentData',
            'feeLabels',
            'feeData',
            'calendarEvents'
        ) + $this->getDeepAnalytics($school));
    }

    /**
     * Helper to fetch deeper analytics data.
     */
    private function getDeepAnalytics(School $school)
    {
        // 1. Financial Overview (Real-time from StudentFee)
        $financeStats = $school->studentFees()
            ->selectRaw('sum(total_amount) as total, sum(paid_amount) as paid, sum(due_amount) as due, sum(discount_amount) as discount')
            ->first();

        // Ensure we have objects even if null
        $financeStats->total = $financeStats->total ?? 0;
        $financeStats->paid = $financeStats->paid ?? 0;
        $financeStats->discount = $financeStats->discount ?? 0;

        // Fix for Missing Due Amount in DB:
        // If due is 0 but total > paid, assume the difference is due.
        $financeStats->due = $financeStats->due ?? 0;
        if ($financeStats->due == 0 && $financeStats->total > 0) {
            $financeStats->due = $financeStats->total - $financeStats->paid - $financeStats->discount;
        }

        // 2. Attendance Overview (Last 30 Days)
        $attendanceStats = [
            'total' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'percent' => 0
        ];

        $recentAttendance = $school->studentAttendance()
            ->where('attendance_date', '>=', now()->subDays(30))
            ->get();

        if ($recentAttendance->isNotEmpty()) {
            $attendanceStats['total'] = $recentAttendance->count();
            $attendanceStats['present'] = $recentAttendance->where('status', 'present')->count();
            $attendanceStats['absent'] = $recentAttendance->where('status', 'absent')->count();
            $attendanceStats['late'] = $recentAttendance->where('status', 'late')->count();
            $attendanceStats['percent'] = round(($attendanceStats['present'] / $attendanceStats['total']) * 100, 1);
        }

        return compact('financeStats', 'attendanceStats');
    }

    /**
     * Export Analytics Report
     */
    public function exportAnalytics(School $school, $type)
    {
        $data = [
            'school' => $school,
            'date' => now()->format('d M Y'),
            'metrics' => $this->getDeepAnalytics($school)
        ];

        if ($type === 'pdf') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('superadmin.schools.exports.analytics-pdf', $data);
            return $pdf->download("analytics_{$school->slug}.pdf");
        }

        if ($type === 'excel') {
            // Simple Excel dump of key metrics
            $metrics = $data['metrics'];
            $exportData = collect([
                ['Metric', 'Value'],
                ['Total Students', $school->students()->count()],
                ['Total Staff', $school->staff()->count()],
                ['Total Fees Invoiced', $metrics['financeStats']->total],
                ['Total Fees Collected', $metrics['financeStats']->paid],
                ['Total Fees Due', $metrics['financeStats']->due],
                ['Attendance Rate (30 Days)', $metrics['attendanceStats']['percent'] . '%'],
            ]);

            return (new \Rap2hpoutre\FastExcel\FastExcel($exportData))->download("analytics_{$school->slug}.xlsx");
        }

        return redirect()->back()->with('error', 'Invalid export format');
    }

    /**
     * Regenerate the password for a school's admin user.
     */
    public function regeneratePassword(School $school)
    {
        // Find the admin user associated with this school
        $adminUser = $school->users()->where('user_type', 'school_admin')->first();

        // Handle case where admin user might not be found
        if (!$adminUser) {
            return redirect()->back()->with('error', 'Could not find an admin user for this school. Cannot regenerate password.');
        }

        // Generate a new secure, random password
        $newPassword = Str::random(10);

        // Update the user's record with the new hashed password
        $adminUser->password = Hash::make($newPassword);
        $adminUser->save();

        // Prepare a clear success message with the new credentials
        $successMessage = "New password generated for {$school->name}.<br>" .
            "<strong>Admin Email:</strong> {$adminUser->email}<br>" .
            "<strong>New Password:</strong> <code id='admin-password'>{$newPassword}</code>" .
            "<button class='btn btn-sm btn-light ml-2' onclick='copyPassword()'><i class='fas fa-copy'></i> Copy</button>";

        // Redirect back to the schools list with the success message
        return redirect()->route('superadmin.schools.index')->with('success', $successMessage);
    }

    /**
     * SuperAdmin impersonates a school admin.
     */
    public function impersonate(School $school)
    {
        // 1. Ensure current user is SuperAdmin
        if (auth()->user()->user_type !== 'superadmin') {
            abort(403, 'Unauthorized action.');
        }

        // 2. Find the school's admin user
        $schoolAdmin = $school->users()->where('user_type', 'school_admin')->first();

        if (!$schoolAdmin) {
            return redirect()->back()->with('error', 'No admin user found for this school.');
        }

        // 3. Store SuperAdmin ID in session for switching back
        session()->put('impersonate_superadmin_id', auth()->id());

        // Security alert: if this is ever NOT the superadmin, they'll know.
        try {
            app(\App\Services\Alerts\AlertService::class)->sendQueued(
                \App\Services\Alerts\AlertService::CATEGORY_SECURITY,
                "🕵️ <b>Support Mode started</b>\n\n"
                    . '🏫 <b>School:</b> ' . e($school->name) . "\n"
                    . '👤 <b>As:</b> ' . e($schoolAdmin->name) . "\n"
                    . '🌐 <b>IP:</b> ' . (request()->ip() ?? 'unknown') . "\n"
                    . '🕐 ' . now()->format('d M Y, h:i A')
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Impersonation alert failed: ' . $e->getMessage());
        }

        // 4. Log in as school admin
        Auth::login($schoolAdmin);

        // 5. Redirect to school dashboard
        return redirect()->route('school.dashboard')->with('success', "Logged in as {$school->name} Admin");
    }

    /**
     * Stop impersonation and return to SuperAdmin panel via logout.
     */
    public function stopImpersonation()
    {
        Auth::logout();
        session()->forget('impersonate_superadmin_id');

        return redirect()->to(config('app.url') . '/superadmin/dashboard');
    }

    /**
     * Display a list of backups for the given school.
     */
    public function backups(School $school)
    {
        $backupDir = 'school-backups/school_' . $school->id;
        $files = Storage::disk('backups')->files($backupDir);
        
        $backups = [];
        foreach ($files as $file) {
            if (str_ends_with($file, '.zip')) {
                $backups[] = [
                    'name' => basename($file),
                    'path' => $file,
                    'size' => round(Storage::disk('backups')->size($file) / 1024 / 1024, 2),
                    'last_modified' => Carbon::createFromTimestamp(Storage::disk('backups')->lastModified($file)),
                ];
            }
        }
        
        // Sort by newest first
        usort($backups, function ($a, $b) {
            return $b['last_modified']->timestamp <=> $a['last_modified']->timestamp;
        });

        return view('superadmin.schools.backups', compact('school', 'backups'));
    }

    /**
     * Trigger the artisan command to restore a backup.
     */
    public function restoreBackup(Request $request, School $school)
    {
        $request->validate([
            'backup_path' => 'required|string',
            'mode' => 'required|in:dry-run,force'
        ]);

        $mode = $request->mode;
        $params = [
            'school_id' => $school->id,
            'backup_zip' => $request->backup_path,
        ];

        if ($mode === 'dry-run') {
            $params['--dry-run'] = true;
        } else {
            $params['--force'] = true;
        }

        try {
            \Illuminate\Support\Facades\Artisan::call('school:restore', $params);
            $output = \Illuminate\Support\Facades\Artisan::output();

            return redirect()->back()->with('restore_output', $output)->with('restore_mode', $mode);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error running restore command: ' . $e->getMessage());
        }
    }

    /**
     * List the school's off-site backups (R2 / B2) available to pull down.
     * On-demand (AJAX) so the page stays fast; read-only. Telegram is intentionally
     * excluded — a bot can't enumerate old chat files, so that copy is fetched by hand.
     */
    public function offsiteBackups(School $school)
    {
        $items    = [];
        $errors   = [];
        $localDir = 'school-backups/school_' . $school->id;

        $destinations = \App\Models\SchoolBackupDestination::where('school_id', $school->id)
            ->where('enabled', true)
            ->get();

        foreach ($destinations as $dest) {
            if (! $dest->isS3()) {
                continue; // Telegram is not enumerable
            }
            try {
                $disk   = $dest->buildDisk();
                $prefix = rtrim($dest->remotePrefix(), '/');

                foreach ($disk->files($prefix) as $path) {
                    $name = basename($path);
                    if (! str_ends_with($name, '.zip') || ! str_starts_with($name, 'backup-')) {
                        continue;
                    }
                    $items[] = [
                        'destination_id'    => $dest->id,
                        'destination_label' => $dest->label,
                        'driver'            => $dest->driverName(),
                        'path'              => $path,
                        'name'              => $name,
                        'size'              => round($disk->size($path) / 1024 / 1024, 2),
                        'modified'          => Carbon::createFromTimestamp($disk->lastModified($path))->format('d M, Y h:i A'),
                        'already_local'     => Storage::disk('backups')->exists($localDir . '/' . $name),
                    ];
                }
            } catch (\Throwable $e) {
                $id       = \App\Support\ErrorId::report("Off-site list ({$dest->driver}) for school #{$school->id}", $e);
                $errors[] = $dest->label . ': could not connect (Ref: ERR-' . $id . ').';
            }
        }

        usort($items, fn ($a, $b) => strcmp($b['name'], $a['name'])); // newest first (timestamped names)

        return response()->json(['ok' => true, 'items' => $items, 'errors' => $errors]);
    }

    /**
     * Download one off-site backup into the school's local backup folder so the EXISTING
     * restore flow can use it. APPENDS — it never deletes or overwrites an existing local
     * backup (a name clash gets a suffix). Restore itself is unchanged.
     */
    public function pullOffsite(Request $request, School $school)
    {
        $request->validate([
            'destination_id' => 'required|integer',
            'path'           => 'required|string',
        ]);

        $dest = \App\Models\SchoolBackupDestination::where('school_id', $school->id)
            ->where('id', $request->destination_id)
            ->first();

        if (! $dest || ! $dest->isS3()) {
            return response()->json(['ok' => false, 'message' => 'Off-site destination not found.'], 404);
        }

        $remotePath = $request->path;
        $name       = basename($remotePath);
        if (! str_ends_with($name, '.zip') || ! str_starts_with($name, 'backup-')) {
            return response()->json(['ok' => false, 'message' => 'Not a valid backup file.'], 422);
        }

        $localDir  = 'school-backups/school_' . $school->id;
        $localDisk = Storage::disk('backups');

        // Never overwrite an existing local backup — suffix a clashing name instead.
        $localName = $name;
        if ($localDisk->exists($localDir . '/' . $localName)) {
            $localName = pathinfo($name, PATHINFO_FILENAME) . '-offsite-' . now()->format('His') . '.zip';
        }
        $localRel = $localDir . '/' . $localName;

        try {
            $disk   = $dest->buildDisk();
            $stream = $disk->readStream($remotePath);
            $localDisk->writeStream($localRel, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($localDisk->size($localRel) !== $disk->size($remotePath)) {
                $localDisk->delete($localRel);
                return response()->json(['ok' => false, 'message' => 'Downloaded file size did not match the source; removed the partial file. Please try again.']);
            }

            return response()->json([
                'ok'      => true,
                'message' => "Downloaded \"{$localName}\" to the server. It now appears in Available Backups below — run Dry Run first, then Restore.",
                'name'    => $localName,
            ]);
        } catch (\Throwable $e) {
            $id = \App\Support\ErrorId::report("Off-site pull for school #{$school->id}", $e);
            return response()->json(['ok' => false, 'message' => "Download failed. Error ID: ERR-{$id} — share this with support."]);
        }
    }
}
