<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\NotificationType;
use App\Models\Setting as PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    /**
     * Regenerate the Biometric API Key for the school.
     */
    public function regenerateApiKey(Request $request)
    {
        $school = Auth::user()->school;

        // Generate a cryptographically secure 32-character key
        $newKey = Str::random(32);

        // Ensure uniqueness (extremely unlikely to collide with 32 chars, but good practice)
        while (\App\Models\School::where('api_key', $newKey)->exists()) {
            $newKey = Str::random(32);
        }

        $school->update(['api_key' => $newKey]);

        return response()->json([
            'status' => 'success',
            'message' => 'New Biometric API Key generated successfully.',
            'api_key' => $newKey
        ]);
    }

    /**
     * Display the school settings page.
     */
    public function index()
    {
        $school = Auth::user()->school;
        // Only fee-receipt templates belong in the receipt dropdowns — exclude
        // ID cards, marksheets, transfer certificates, etc. Historically many
        // receipt templates were saved with the default type ('student'), so we
        // also match on the name as a fallback ("...Fee Receipt...", "Receipt").
        $allSchoolTemplates = Certificate::where('school_id', $school->id)
            ->where(function ($query) {
                $query->where('type', 'fee_receipt')
                    ->orWhere('name', 'like', '%receipt%');
            })
            ->get();

        // Check if the Super Admin has enabled the OTP feature for schools
        $isOtpFeatureEnabled = Cache::remember('platform_setting_otp_enabled', 3600, function () {
            return PlatformSetting::where('key', 'otp_enabled_for_schools')->value('value') == '1';
        });

        // Themes the superadmin allows schools to pick (shared catalog).
        $availableThemes = \App\Support\DashboardThemes::allowed();

        return view('school.settings.index', [
            'school' => $school,
            'feeReceiptTemplates' => $allSchoolTemplates,
            'isOtpFeatureEnabled' => $isOtpFeatureEnabled,
            'availableThemes' => $availableThemes, // <--- Passing the variable
        ]);
    }

    /**
     * Update the school settings.
     * 
     * Handles both General Settings and WhatsApp API Configuration.
     */
    public function update(Request $request)
    {
        $school = Auth::user()->school;

        // --- SCENARIO 1: WhatsApp Configuration Update ---
        // If the request contains 'whatsapp_config' but NOT 'name', we assume this is 
        // a partial update coming from the Notification Settings page.
        if ($request->has('whatsapp_config')) {
            $school->whatsapp_enabled = $request->has('whatsapp_enabled');
            // This saves api_url, api_key, sender, footer as a JSON string
            $school->whatsapp_config = json_encode($request->input('whatsapp_config'));
            $school->save();

            return redirect()->back()->with('success', 'WhatsApp API settings updated successfully!');
        }

        // --- SCENARIO 1.5: Proximity Alert Distance Update ---
        if ($request->has('proximity_alert_distance_km') && !$request->has('name')) {
            $request->validate(['proximity_alert_distance_km' => 'required|numeric|min:0.5|max:10']);
            $school->proximity_alert_distance_km = $request->proximity_alert_distance_km;
            $school->save();
            return redirect()->back()->with('success', 'Proximity alert distance updated to ' . $request->proximity_alert_distance_km . ' km!');
        }

        // --- SCENARIO 1.6: FCM Settings Update ---
        if ($request->has('fcm_settings_update')) {
            $school->fcm_enabled = $request->has('fcm_enabled');
            $school->save();
            return redirect()->back()->with('success', 'Push notification settings updated successfully!');
        }

        // --- SCENARIO 1.7: Manual WhatsApp Button Toggle ---
        // Separate from whatsapp_enabled above, which gates the automated API
        // gateway — this only controls the wa.me click-to-chat buttons on
        // Fees screens (Due Fees, Transactions, etc).
        if ($request->has('manual_whatsapp_settings_update')) {
            $school->manual_whatsapp_enabled = $request->has('manual_whatsapp_enabled');
            $school->save();
            return redirect()->back()->with('success', 'Manual WhatsApp button setting updated successfully!');
        }

        // --- SCENARIO 2: General Settings Update ---
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'email' => ['required', 'email', Rule::unique('schools')->ignore($school->id)],
            'dashboard_style' => ['nullable', 'string', Rule::in(['classic', 'modern', 'modern_colorful', 'modern_v3', 'macos', 'analytics', 'analytics_light', 'executive_pro', 'executive_pro_x', 'command_warm'])],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'principal_name' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'favicon' => 'nullable|image|mimes:ico,png|max:512',
            'signature' => 'nullable|image|mimes:png|max:1024',
            'school_code' => 'nullable|string|max:100',
            'affiliated_by' => 'nullable|string|max:255',
            'currency_code' => ['required', 'string', Rule::in(array_keys(config('currencies')))],
            'currency_symbol' => 'required|string|max:5',
            'attendance_method' => ['nullable', 'string', Rule::in(['manual', 'biometric'])],
            'fee_receipt_template_id' => 'nullable|exists:certificates,id',
            'mobile_fee_receipt_template_id' => 'nullable|exists:certificates,id',
            'country_code' => ['nullable', 'string', Rule::in(array_keys(config('countries')))],

            // OTP Rules
            'otp_enabled' => 'nullable',
            'maintenance_mode' => 'nullable',
            
            // Inventory Tax Settings
            'inventory_tax_name' => 'nullable|string|max:20',
            'inventory_tax_id_name' => 'nullable|string|max:30',

            // Allow WhatsApp fields here too, in case they are added to the main settings form
            'whatsapp_config' => 'nullable|array',

            // New Staff Attendance Geolocation Settings
            'staff_attendance_geolocation_enabled' => 'nullable',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'attendance_radius' => 'nullable|integer|min:10',
            'staff_punch_in_start' => 'nullable|date_format:H:i',
            'staff_punch_in_end' => 'nullable|date_format:H:i',
            'staff_punch_out_start' => 'nullable|date_format:H:i',
            'staff_punch_out_end' => 'nullable|date_format:H:i',

            // Biometric Attendance Settings (independent from staff app)
            'biometric_punch_in_start' => 'nullable|date_format:H:i',
            'biometric_punch_in_end' => 'nullable|date_format:H:i',
            'biometric_punch_out_start' => 'nullable|date_format:H:i',
            'biometric_punch_out_end' => 'nullable|date_format:H:i',
            'biometric_punch_mode' => ['nullable', Rule::in(['device', 'window', 'auto'])],
            'school_start_time' => 'nullable|date_format:H:i',
            'late_grace_minutes' => 'nullable|integer|min:0|max:120',

            // Fee Receipt Numbering Config
            'receipt_prefix' => 'nullable|string|max:30',
            'receipt_include_session' => 'nullable',
            'receipt_session_format' => ['nullable', 'string', Rule::in(['short', 'full'])],
            'receipt_include_date' => 'nullable',
            'receipt_date_format' => ['nullable', 'string', Rule::in(['MY', 'Y', 'mY'])],
            'receipt_separator' => ['nullable', 'string', Rule::in(['/', '-'])],
            'receipt_padding' => 'nullable|integer|min:2|max:8',
            'receipt_next_number' => 'nullable|integer|min:1',

            // Admission Numbering Config
            'admission_prefix' => 'nullable|string|max:30',
            'admission_include_session' => 'nullable',
            'admission_session_format' => ['nullable', 'string', Rule::in(['short', 'full'])],
            'admission_include_date' => 'nullable',
            'admission_date_format' => ['nullable', 'string', Rule::in(['MY', 'Y', 'mY'])],
            'admission_separator' => ['nullable', 'string', Rule::in(['/', '-'])],
            'admission_padding' => 'nullable|integer|min:2|max:8',
            'admission_next_number' => 'nullable|integer|min:1',

            // Roll Numbering Config
            'roll_prefix' => 'nullable|string|max:30',
            'roll_include_session' => 'nullable',
            'roll_session_format' => ['nullable', 'string', Rule::in(['short', 'full'])],
            'roll_separator' => ['nullable', 'string', Rule::in(['/', '-'])],
            'roll_padding' => 'nullable|integer|min:1|max:8',
        ]);

        // Handle switches
        $validatedData['otp_enabled'] = $request->has('otp_enabled');
        $validatedData['staff_attendance_geolocation_enabled'] = $request->has('staff_attendance_geolocation_enabled');

        // Handle Maintenance Mode
        $validatedData['maintenance_mode'] = $request->has('maintenance_mode');

        // Handle WhatsApp Config (if present in main form)
        if ($request->has('whatsapp_config')) {
            $validatedData['whatsapp_enabled'] = $request->has('whatsapp_enabled');
            $validatedData['whatsapp_config'] = json_encode($request->input('whatsapp_config'));
        }

        // Handle file uploads
        if ($request->hasFile('logo')) {
            if ($school->logo) Storage::disk('public')->delete($school->logo);
            $validatedData['logo'] = $request->file('logo')->store('logos', 'public');
        }
        if ($request->hasFile('favicon')) {
            if ($school->favicon) Storage::disk('public')->delete($school->favicon);
            $validatedData['favicon'] = $request->file('favicon')->store('favicons', 'public');
        }
        if ($request->hasFile('signature')) {
            if ($school->signature) Storage::disk('public')->delete($school->signature);
            $validatedData['signature'] = $request->file('signature')->store('signatures', 'public');
        }

        // ─── Handle Fee Receipt Config ───
        // Assemble the JSON config from individual form fields.
        if ($request->has('receipt_padding')) {
            $existingConfig = $school->fee_receipt_config ?? [];
            $validatedData['fee_receipt_config'] = [
                'prefix'          => $request->input('receipt_prefix', $existingConfig['prefix'] ?? ''),
                'include_session' => $request->has('receipt_include_session'),
                'session_format'  => $request->input('receipt_session_format', $existingConfig['session_format'] ?? 'short'),
                'include_date'    => $request->has('receipt_include_date'),
                'date_format'     => $request->input('receipt_date_format', $existingConfig['date_format'] ?? 'MY'),
                'separator'       => $request->input('receipt_separator', $existingConfig['separator'] ?? '/'),
                'padding'         => (int)$request->input('receipt_padding', $existingConfig['padding'] ?? 4),
                'next_number'     => (int)$request->input('receipt_next_number', $existingConfig['next_number'] ?? 1),
                'last_session_name' => $existingConfig['last_session_name'] ?? null,
            ];
        }

        // ─── Handle Admission No Config ───
        if ($request->has('admission_padding')) {
            $existingAdmission = $school->admission_no_config ?? [];
            $validatedData['admission_no_config'] = [
                'prefix'          => $request->input('admission_prefix', $existingAdmission['prefix'] ?? ''),
                'include_session' => $request->has('admission_include_session'),
                'session_format'  => $request->input('admission_session_format', $existingAdmission['session_format'] ?? 'short'),
                'include_date'    => $request->has('admission_include_date'),
                'date_format'     => $request->input('admission_date_format', $existingAdmission['date_format'] ?? 'Y'),
                'separator'       => $request->input('admission_separator', $existingAdmission['separator'] ?? '/'),
                'padding'         => (int)$request->input('admission_padding', $existingAdmission['padding'] ?? 4),
                'next_number'     => (int)$request->input('admission_next_number', $existingAdmission['next_number'] ?? 1),
                'last_session_name' => $existingAdmission['last_session_name'] ?? null,
            ];
        }

        // ─── Handle Roll No Config ───
        if ($request->has('roll_padding')) {
            $existingRoll = $school->roll_number_config ?? [];
            $validatedData['roll_number_config'] = [
                'prefix'          => $request->input('roll_prefix', $existingRoll['prefix'] ?? ''),
                'include_session' => $request->has('roll_include_session'),
                'session_format'  => $request->input('roll_session_format', $existingRoll['session_format'] ?? 'short'),
                'separator'       => $request->input('roll_separator', $existingRoll['separator'] ?? '/'),
                'padding'         => (int)$request->input('roll_padding', $existingRoll['padding'] ?? 3),
            ];
        }

        $school->update($validatedData);

        return redirect()->back()->with('success', 'School settings updated successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Settings Command Center — focused, panel-scoped updates
    |--------------------------------------------------------------------------
    | The full-page settings form is one monolithic submit (update() above). The
    | command-center drawer shows each tab as its own native panel, so each posts
    | to a dedicated endpoint below that validates and writes ONLY its own fields.
    | This avoids the whole-form contract: saving Profile must never touch the
    | Security checkboxes (otp_enabled / maintenance_mode) etc. Each returns JSON
    | so the drawer's fetch->toast flow can surface success / 422 errors inline.
    */

    /** Profile & Branding panel. */
    public function updateProfile(Request $request)
    {
        $school = Auth::user()->school;

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'short_name'     => 'nullable|string|max:50',
            'email'          => ['required', 'email', Rule::unique('schools')->ignore($school->id)],
            'phone'          => 'nullable|string|max:20',
            'principal_name' => 'nullable|string|max:255',
            'country_code'   => ['nullable', 'string', Rule::in(array_keys(config('countries')))],
            'address'        => 'nullable|string',
            'logo'           => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'favicon'        => 'nullable|image|mimes:ico,png|max:512',
            'signature'      => 'nullable|image|mimes:png|max:1024',
        ]);

        foreach (['logo' => 'logos', 'favicon' => 'favicons', 'signature' => 'signatures'] as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($school->{$field}) {
                    Storage::disk('public')->delete($school->{$field});
                }
                $data[$field] = $request->file($field)->store($dir, 'public');
            } else {
                unset($data[$field]);
            }
        }

        $school->update($data);

        return $this->panelResponse($request, 'School profile updated successfully!');
    }

    /** System & Formats panel (theme, currency, receipt/admission/roll numbering). */
    public function updateFinance(Request $request)
    {
        $school = Auth::user()->school;

        $data = $request->validate([
            'school_code'                    => 'nullable|string|max:100',
            'affiliated_by'                  => 'nullable|string|max:255',
            'dashboard_style'                => ['nullable', 'string', Rule::in(['classic', 'modern', 'modern_colorful', 'modern_v3', 'macos', 'analytics', 'analytics_light', 'executive_pro', 'executive_pro_x', 'command_warm'])],
            'currency_code'                  => ['required', 'string', Rule::in(array_keys(config('currencies')))],
            'currency_symbol'                => 'required|string|max:5',
            'fee_receipt_template_id'        => 'nullable|exists:certificates,id',
            'mobile_fee_receipt_template_id' => 'nullable|exists:certificates,id',
            'inventory_tax_name'             => 'nullable|string|max:20',
            'inventory_tax_id_name'          => 'nullable|string|max:30',

            'receipt_prefix'          => 'nullable|string|max:30',
            'receipt_include_session' => 'nullable',
            'receipt_session_format'  => ['nullable', 'string', Rule::in(['short', 'full'])],
            'receipt_include_date'    => 'nullable',
            'receipt_date_format'     => ['nullable', 'string', Rule::in(['MY', 'Y', 'mY'])],
            'receipt_separator'       => ['nullable', 'string', Rule::in(['/', '-'])],
            'receipt_padding'         => 'nullable|integer|min:2|max:8',
            'receipt_next_number'     => 'nullable|integer|min:1',

            'admission_prefix'          => 'nullable|string|max:30',
            'admission_include_session' => 'nullable',
            'admission_session_format'  => ['nullable', 'string', Rule::in(['short', 'full'])],
            'admission_include_date'    => 'nullable',
            'admission_date_format'     => ['nullable', 'string', Rule::in(['MY', 'Y', 'mY'])],
            'admission_separator'       => ['nullable', 'string', Rule::in(['/', '-'])],
            'admission_padding'         => 'nullable|integer|min:2|max:8',
            'admission_next_number'     => 'nullable|integer|min:1',

            'roll_prefix'          => 'nullable|string|max:30',
            'roll_include_session' => 'nullable',
            'roll_session_format'  => ['nullable', 'string', Rule::in(['short', 'full'])],
            'roll_separator'       => ['nullable', 'string', Rule::in(['/', '-'])],
            'roll_padding'         => 'nullable|integer|min:1|max:8',
        ]);

        // Keep only the plain columns; the *_config JSON blobs are assembled below.
        $update = collect($data)->only([
            'school_code', 'affiliated_by', 'dashboard_style', 'currency_code',
            'currency_symbol', 'fee_receipt_template_id', 'mobile_fee_receipt_template_id',
            'inventory_tax_name', 'inventory_tax_id_name',
        ])->toArray();

        $rc = $school->fee_receipt_config ?? [];
        $update['fee_receipt_config'] = [
            'prefix'            => $request->input('receipt_prefix', $rc['prefix'] ?? ''),
            'include_session'   => $request->has('receipt_include_session'),
            'session_format'    => $request->input('receipt_session_format', $rc['session_format'] ?? 'short'),
            'include_date'      => $request->has('receipt_include_date'),
            'date_format'       => $request->input('receipt_date_format', $rc['date_format'] ?? 'MY'),
            'separator'         => $request->input('receipt_separator', $rc['separator'] ?? '/'),
            'padding'           => (int) $request->input('receipt_padding', $rc['padding'] ?? 4),
            'next_number'       => (int) $request->input('receipt_next_number', $rc['next_number'] ?? 1),
            'last_session_name' => $rc['last_session_name'] ?? null,
        ];

        $ac = $school->admission_no_config ?? [];
        $update['admission_no_config'] = [
            'prefix'            => $request->input('admission_prefix', $ac['prefix'] ?? ''),
            'include_session'   => $request->has('admission_include_session'),
            'session_format'    => $request->input('admission_session_format', $ac['session_format'] ?? 'short'),
            'include_date'      => $request->has('admission_include_date'),
            'date_format'       => $request->input('admission_date_format', $ac['date_format'] ?? 'Y'),
            'separator'         => $request->input('admission_separator', $ac['separator'] ?? '/'),
            'padding'           => (int) $request->input('admission_padding', $ac['padding'] ?? 4),
            'next_number'       => (int) $request->input('admission_next_number', $ac['next_number'] ?? 1),
            'last_session_name' => $ac['last_session_name'] ?? null,
        ];

        $rlc = $school->roll_number_config ?? [];
        $update['roll_number_config'] = [
            'prefix'          => $request->input('roll_prefix', $rlc['prefix'] ?? ''),
            'include_session' => $request->has('roll_include_session'),
            'session_format'  => $request->input('roll_session_format', $rlc['session_format'] ?? 'short'),
            'separator'       => $request->input('roll_separator', $rlc['separator'] ?? '/'),
            'padding'         => (int) $request->input('roll_padding', $rlc['padding'] ?? 3),
        ];

        $school->update($update);

        return $this->panelResponse($request, 'System & format settings updated successfully!');
    }

    /** Attendance panel (staff geolocation, punch windows, biometric late-detection). */
    public function updateAttendance(Request $request)
    {
        $school = Auth::user()->school;

        $data = $request->validate([
            'latitude'                 => 'nullable|numeric|between:-90,90',
            'longitude'                => 'nullable|numeric|between:-180,180',
            'attendance_radius'        => 'nullable|integer|min:10',
            'staff_punch_in_start'     => 'nullable|date_format:H:i',
            'staff_punch_in_end'       => 'nullable|date_format:H:i',
            'staff_punch_out_start'    => 'nullable|date_format:H:i',
            'staff_punch_out_end'      => 'nullable|date_format:H:i',
            'biometric_punch_in_start' => 'nullable|date_format:H:i',
            'biometric_punch_in_end'   => 'nullable|date_format:H:i',
            'biometric_punch_out_start'=> 'nullable|date_format:H:i',
            'biometric_punch_out_end'  => 'nullable|date_format:H:i',
            'biometric_punch_mode'     => ['nullable', Rule::in(['device', 'window', 'auto'])],
            'school_start_time'        => 'nullable|date_format:H:i',
            'late_grace_minutes'       => 'nullable|integer|min:0|max:120',
        ]);

        $data['staff_attendance_geolocation_enabled'] = $request->has('staff_attendance_geolocation_enabled');

        $school->update($data);

        return $this->panelResponse($request, 'Attendance settings updated successfully!');
    }

    /**
     * Gate & Exits panel. Unlike its neighbours this writes to `gate_pass_settings`
     * rather than to `schools`, so it goes through GatePassDefaultsService — which
     * creates the row on first save for a school that has never opened the module.
     */
    public function updateGatePass(Request $request): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'allowed_gates' => 'nullable|string|max:2000',
            'absent_before_time' => 'nullable|date_format:H:i',
            'half_day_cutoff_time' => 'nullable|date_format:H:i',
            'pass_validity_minutes' => 'nullable|integer|min:5|max:720',
            'parent_consent_mode' => ['nullable', Rule::in(array_keys(\App\Models\GatePassSetting::CONSENT_MODES))],
        ]);

        // One gate per line; blank lines dropped. An empty list falls back to the
        // model's single "Main Gate" default rather than leaving the terminal with none.
        $gates = collect(preg_split('/\r\n|\r|\n/', (string) ($data['allowed_gates'] ?? '')))
            ->map(fn ($g) => trim($g))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $settings = app(\App\Services\GatePass\GatePassDefaultsService::class)
            ->settingsFor((int) Auth::user()->school_id);

        $settings->update([
            'allowed_gates' => $gates ?: null,
            'absent_before_time' => $data['absent_before_time'] ?? $settings->absent_before_time,
            'half_day_cutoff_time' => $data['half_day_cutoff_time'] ?? $settings->half_day_cutoff_time,
            'pass_validity_minutes' => $data['pass_validity_minutes'] ?? $settings->pass_validity_minutes,
            'parent_consent_mode' => $data['parent_consent_mode'] ?? $settings->parent_consent_mode,
            'require_approval_student' => $request->has('require_approval_student'),
            'require_approval_staff' => $request->has('require_approval_staff'),
            'require_escort_photo' => $request->has('require_escort_photo'),
            'require_escort_id' => $request->has('require_escort_id'),
            'enable_qr_verify' => $request->has('enable_qr_verify'),
            'enable_staff_passes' => $request->has('enable_staff_passes'),
            'notify_parent_on_approve' => $request->has('notify_parent_on_approve'),
            'notify_parent_on_exit' => $request->has('notify_parent_on_exit'),
        ]);

        return $this->panelResponse($request, 'Gate settings updated successfully!');
    }

    /** Security panel (login OTP, maintenance mode). */
    public function updateSecurity(Request $request)
    {
        $school = Auth::user()->school;

        $data = ['maintenance_mode' => $request->has('maintenance_mode')];

        // OTP controls are only shown when the platform enables the feature for
        // schools; only then may we touch otp_enabled, so a maintenance-only
        // save never silently clears a school's OTP settings.
        $otpFeatureEnabled = Cache::remember('platform_setting_otp_enabled', 3600, function () {
            return PlatformSetting::where('key', 'otp_enabled_for_schools')->value('value') == '1';
        });

        if ($otpFeatureEnabled) {
            $data['otp_enabled'] = $request->has('otp_enabled');
        }

        $school->update($data);

        return $this->panelResponse($request, 'Security settings updated successfully!');
    }

    /**
     * Uniform response for the command-center native panels: JSON for the drawer's
     * fetch->toast flow, or a normal redirect-back for a non-AJAX fallback.
     */
    /**
     * Academic Wording panel — the school's Class/Section/Subject vocabulary.
     *
     * Stored under `schools.branding['terms']`, alongside the app branding, so
     * this needs no column of its own (see docs/academic-terminology-plan.md §3).
     * That shared column is exactly why this merges instead of assigning: a
     * wording save must never clobber the school's logo_override, app_name or
     * colors. Only the `terms` key is ever written or removed here.
     */
    public function updateTerminology(Request $request, \App\Services\TerminologyService $terminology)
    {
        $school = Auth::user()->school;

        $data = $request->validate([
            'preset'  => ['nullable', 'string', Rule::in(array_keys(\App\Services\TerminologyService::PRESETS))],
            'class'   => ['nullable', 'string', 'max:30'],
            'section' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:30'],
        ]);

        $branding = is_array($school->branding) ? $school->branding : [];

        if ($request->boolean('reset')) {
            unset($branding['terms']);
            $school->update(['branding' => $branding !== [] ? $branding : null]);
            $terminology->flushSchool($school->id);
            // Terms ride the cached /api/v1/branding payload (schema v2), so a
            // wording change must flush that cache too or the apps keep the old
            // words for up to an hour.
            app(\App\Services\BrandingService::class)->flushSchool($school->id);

            return $this->panelResponse($request, 'Wording reset to the default Class / Section / Subject.');
        }

        $terms = ['preset' => $data['preset'] ?? \App\Services\TerminologyService::DEFAULT_PRESET];

        // A blank field means "use the preset", so it must REMOVE any previous
        // custom word rather than store an empty string.
        foreach (\App\Services\TerminologyService::KEYS as $key) {
            if (filled($data[$key] ?? null)) {
                $terms[$key] = $data[$key];
            }
        }

        $branding['terms'] = $terms;
        $school->update(['branding' => $branding]);

        // Without this the school keeps seeing the old words for up to an hour.
        $terminology->flushSchool($school->id);
        // Terms also ride the cached /api/v1/branding payload (schema v2).
        app(\App\Services\BrandingService::class)->flushSchool($school->id);

        return $this->panelResponse($request, 'Academic wording updated successfully!');
    }

    private function panelResponse(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }


    /**
     * Method to display the notification settings page for the School Admin.
     */
    public function notificationSettings()
    {
        $school = Auth::user()->school;

        // 1. Get all notification types enabled for the platform
        $notificationTypes = NotificationType::where('is_active', true)->get();

        // 2. Get the school's currently saved settings
        $schoolSettings = $school->notificationSettings()->get()->keyBy('notification_type_id');

        // 3. Check if platform has FCM configured
        $isFcmAvailable = PlatformSetting::where('key', 'fcm_platform_enabled')->value('value') === '1'
            && !empty(PlatformSetting::where('key', 'fcm_server_config')->value('value'));

        // Types whose message content can be customized (notification class wired
        // to the template renderer). Drives the "Customize Message" action.
        $templatableTypes = \App\Support\Notifications\TemplateVariables::registeredTypes();

        return view('school.settings.notifications', compact('notificationTypes', 'schoolSettings', 'school', 'isFcmAvailable', 'templatableTypes'));
    }

    /**
     * Method to save the School Admin's notification preferences.
     * Fixed: loops through ALL notification types so unchecked toggles are saved as false.
     */
    public function updateNotificationSettings(Request $request)
    {
        $school = Auth::user()->school;
        $settings = $request->input('settings', []);

        // Get ALL active notification types — not just the ones submitted.
        // Unchecked checkboxes are NOT included in form data, so we must
        // loop through every type and check if its toggles were submitted.
        $allTypes = \App\Models\NotificationType::where('is_active', true)->pluck('id');

        foreach ($allTypes as $typeId) {
            $config = $settings[$typeId] ?? []; // Empty array if all toggles are off

            $school->notificationSettings()->updateOrCreate(
                [
                    'notification_type_id' => $typeId,
                ],
                [
                    'send_email' => isset($config['email']),
                    'send_sms' => isset($config['sms']),
                    'send_whatsapp' => isset($config['whatsapp']),
                    'send_push' => isset($config['push']),
                ]
            );
        }

        return redirect()->back()->with('success', 'Notification settings updated successfully.');
    }

    /**
     * Update the school's SMTP mail settings.
     */
    public function updateMailSettings(Request $request)
    {
        $school = Auth::user()->school;

        $request->validate([
            'mail_config' => 'required|array',
            'mail_config.host' => 'required|string',
            'mail_config.port' => 'required|numeric',
            'mail_config.username' => 'required|string',
            'mail_config.password' => 'required|string',
            'mail_config.from_address' => 'required|email',
            'mail_config.from_name' => 'required|string',
            'mail_config.allow_insecure' => 'nullable|boolean',
        ]);

        $mailConfig = $request->input('mail_config');
        // Ensure boolean consistency
        $mailConfig['allow_insecure'] = isset($mailConfig['allow_insecure']);

        $school->update([
            'mail_enabled' => $request->has('mail_enabled'),
            'mail_config' => $mailConfig,
        ]);

        return redirect()->back()->with('success', 'SMTP mail settings updated successfully!');
    }

    /**
     * Test the SMTP configuration without saving.
     */
    public function testMailConfig(Request $request)
    {
        $request->validate([
            'mail_config' => 'required|array',
            'test_email' => 'required|email',
        ]);

        $config = $request->mail_config;
        $testEmail = $request->test_email;

        try {
            // Create a temporary mailer using the provided config
            $backupConfig = config('mail.mailers.smtp');
            $backupFrom = config('mail.from');

            // Set temporary config
            $mailerConfig = [
                'transport' => 'smtp',
                'host' => $config['host'],
                'port' => $config['port'],
                'encryption' => $config['encryption'] ?? null,
                'username' => $config['username'],
                'password' => $config['password'],
                'timeout' => null,
                'local_domain' => env('MAIL_EHLO_DOMAIN'),
            ];

            if ($config['allow_insecure'] ?? false) {
                $mailerConfig['stream'] = [
                    'ssl' => [
                        'allow_self_signed' => true,
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                    ],
                ];
            }

            config([
                'mail.mailers.school_test_smtp' => $mailerConfig,
                'mail.from.address' => $config['from_address'],
                'mail.from.name' => $config['from_name'],
            ]);

            \Illuminate\Support\Facades\Mail::mailer('school_test_smtp')->to($testEmail)->send(new \App\Mail\TestSmtpMail($config['from_name']));

            return response()->json([
                'status' => 'success',
                'message' => 'Test email sent successfully! Please check your inbox (' . $testEmail . ').'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'SMTP Error: ' . $e->getMessage()
            ]);
        }
    }



    /**
     * Test the school's free-text WhatsApp configuration without saving:
     * builds the selected provider from the credentials currently in the
     * form and fires one send. Legacy flat payloads (api_url/api_key/sender)
     * are treated as the SendWapi provider.
     */
    public function testWhatsAppConfig(Request $request)
    {
        $request->validate([
            'provider'    => 'nullable|string',
            'credentials' => 'nullable|array',
            'test_number' => 'required|string',
        ]);

        $provider = (string) $request->input('provider', '');
        $credentials = (array) $request->input('credentials', []);

        // Legacy payload shape (older cached page): flat SendWAPI fields.
        if ($provider === '' && $request->filled('api_url')) {
            $provider = 'SendWapi';
            $credentials = $request->only(['api_url', 'api_key', 'sender', 'footer']);
        }

        $schema = \App\Services\WhatsAppGateways\WhatsAppGatewayRegistry::schemaFor($provider);
        if (!$schema) {
            return response()->json(['status' => 'error', 'message' => 'Unknown WhatsApp provider.'], 422);
        }

        try {
            $gateway = \App\Services\WhatsAppGateways\WhatsAppGatewayRegistry::make($provider, $credentials);

            $result = $gateway->sendText(new \App\Services\WhatsAppGateways\WhatsAppMessage(
                to: (string) $request->test_number,
                body: '✅ Success! Your WhatsApp configuration for the School ERP is working correctly.',
            ));

            if ($result->ok) {
                return response()->json(['status' => 'success', 'message' => 'Message sent successfully! Check your phone.']);
            }

            $providerSays = trim((string) ($result->raw ?? ''));
            return response()->json([
                'status'  => 'error',
                'message' => ($result->error ?: 'The provider rejected the message.')
                    . ($providerSays !== '' && $providerSays !== $result->error ? ' Provider response: ' . mb_substr($providerSays, 0, 300) : ''),
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Connection Failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Verify the school's Meta Cloud (official WhatsApp) credentials without
     * sending a message: fetch the phone-number object from the Graph API.
     * Succeeds only when the phone_number_id + access_token pair is valid.
     */
    public function testWhatsAppMetaConfig(Request $request)
    {
        $request->validate([
            'phone_number_id' => 'required|string|max:50',
            'access_token'    => 'required|string',
        ]);

        try {
            $response = Http::withToken($request->access_token)
                ->timeout(10)
                ->acceptJson()
                ->get('https://graph.facebook.com/v21.0/' . urlencode($request->phone_number_id), [
                    'fields' => 'display_phone_number,verified_name,quality_rating',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $parts = array_filter([
                    $data['display_phone_number'] ?? null,
                    $data['verified_name'] ?? null,
                    isset($data['quality_rating']) ? 'quality: ' . $data['quality_rating'] : null,
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Connected to Meta! ' . implode(' — ', $parts),
                ]);
            }

            $error = $response->json('error.message') ?? ('HTTP ' . $response->status());

            return response()->json(['status' => 'error', 'message' => 'Meta API error: ' . $error]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Connection failed: ' . $e->getMessage()]);
        }
    }

    // =========================================================================
    // TELEGRAM BOT SETTINGS (SCHOOL LEVEL)
    // =========================================================================

    /**
     * Display the Telegram bot settings page.
     */
    public function telegramSettings()
    {
        $school = Auth::user()->school;

        return view('school.settings.telegram', compact('school'));
    }

    /**
     * Save the school's Telegram bot settings.
     */
    public function updateTelegramSettings(Request $request)
    {
        $request->validate([
            'telegram_bot_token' => 'nullable|string|max:100',
            'telegram_chat_id'   => 'nullable|string|max:50',
        ]);

        $school = Auth::user()->school;
        $school->update([
            'telegram_enabled'   => $request->has('telegram_enabled'),
            'telegram_bot_token' => $request->input('telegram_bot_token', ''),
            'telegram_chat_id'   => $request->input('telegram_chat_id', ''),
        ]);

        return redirect()->back()->with('success', 'Telegram bot settings saved successfully!');
    }

    /**
     * Send a test message via Telegram.
     */
    public function testTelegram(Request $request)
    {
        $request->validate([
            'telegram_bot_token' => 'required|string|min:10',
            'telegram_chat_id'  => 'required|string|min:1',
        ]);

        $service = app(\App\Services\TelegramService::class);

        $schoolName = Auth::user()->school->name ?? 'Test School';

        $message = "🧪 <b>Test Message</b>\n\n"
            . "If you see this, your Telegram bot is configured correctly!\n\n"
            . "🏫 <b>School:</b> {$schoolName}\n"
            . "🕐 <b>Time:</b> " . now()->format('d M Y, h:i:s A');

        $success = $service->sendMessage(
            $request->input('telegram_bot_token'),
            $request->input('telegram_chat_id'),
            $message
        );

        if ($success) {
            return response()->json(['message' => 'Test message sent! Check your Telegram.']);
        }

        return response()->json(['message' => 'Failed to send message. Check your token and chat ID.'], 422);
    }

    /**
     * Validate a Telegram bot token.
     */
    public function validateTelegramToken(Request $request)
    {
        $request->validate(['telegram_bot_token' => 'required|string|min:10']);

        $result = app(\App\Services\TelegramService::class)
            ->validateBotToken($request->input('telegram_bot_token'));

        return response()->json($result);
    }

    // =========================================================================
    // SOCIAL MEDIA (FACEBOOK / INSTAGRAM) SETTINGS
    // =========================================================================

    /**
     * Display the Social Media settings page.
     */
    public function socialMediaSettings()
    {
        $school = Auth::user()->school;
        $service = app(\App\Services\SocialMediaService::class);
        $isConnected = $service->isConnected($school);
        $config = $school->social_media_config;

        return view('school.settings.social_media', compact('school', 'isConnected', 'config'));
    }

    /**
     * Redirect the school admin to Meta OAuth dialog.
     */
    public function socialMediaConnect()
    {
        $school = Auth::user()->school;

        if (empty(config('services.meta.app_id')) || empty(config('services.meta.app_secret'))) {
            return redirect()->back()->with('error', 'Meta App credentials are not configured. Please contact the platform administrator.');
        }

        $service = app(\App\Services\SocialMediaService::class);
        $loginUrl = $service->getLoginUrl($school);

        return redirect()->away($loginUrl);
    }

    /**
     * Handle the Meta OAuth callback (public route — no auth required).
     */
    public function socialMediaCallback(Request $request)
    {
        if ($request->has('error')) {
            Log::error('SocialMediaCallback: User denied permissions.', ['error' => $request->input('error_description')]);
            return redirect()->route('school.settings.social-media')
                ->with('error', 'Facebook authorization was denied: ' . $request->input('error_description', 'Unknown error'));
        }

        $code = $request->input('code');
        $state = $request->input('state');

        if (empty($code) || empty($state)) {
            return redirect()->route('school.settings.social-media')
                ->with('error', 'Invalid callback parameters received from Facebook.');
        }

        $service = app(\App\Services\SocialMediaService::class);
        $result = $service->handleCallback($code, $state);

        if ($result['success']) {
            return redirect()->route('school.settings.social-media')
                ->with('success', 'Facebook & Instagram connected successfully! Your page is now linked for auto-posting.');
        }

        return redirect()->route('school.settings.social-media')
            ->with('error', 'Connection failed: ' . ($result['error'] ?? 'Unknown error'));
    }

    /**
     * Disconnect social media accounts.
     */
    public function socialMediaDisconnect()
    {
        $school = Auth::user()->school;
        $service = app(\App\Services\SocialMediaService::class);
        $service->disconnect($school);

        return redirect()->back()->with('success', 'Social media accounts disconnected successfully.');
    }

    /**
     * Switch the active Facebook Page for posting.
     */
    public function socialMediaSwitchPage(Request $request)
    {
        $request->validate(['page_id' => 'required|string']);

        $school = Auth::user()->school;
        $service = app(\App\Services\SocialMediaService::class);
        $success = $service->switchActivePage($school, $request->input('page_id'));

        if ($success) {
            return response()->json(['status' => 'success', 'message' => 'Active page switched successfully.']);
        }

        return response()->json(['status' => 'error', 'message' => 'Failed to switch page. Please reconnect.'], 422);
    }

    /**
     * Send a test post to Facebook (and optionally Instagram).
     */
    public function socialMediaTestPost(Request $request)
    {
        $school = Auth::user()->school;
        $service = app(\App\Services\SocialMediaService::class);

        if (!$service->isConnected($school)) {
            return response()->json(['status' => 'error', 'message' => 'Social media is not connected.'], 422);
        }

        $schoolName = $school->name ?? 'Test School';
        $message = "🧪 Test Post from {$schoolName}\n\n"
            . "If you see this on your Page, the social media integration is working correctly!\n\n"
            . "🕐 Posted at: " . now()->format('d M Y, h:i:s A');

        $fbResult = $service->postToFacebook($school, $message);

        if ($fbResult) {
            return response()->json(['status' => 'success', 'message' => 'Test post published to Facebook! Check your Page.']);
        }

        return response()->json(['status' => 'error', 'message' => 'Failed to post. Check your connection and try reconnecting.'], 422);
    }

    // =========================================================================
    // CUSTOM SMS GATEWAY SETTINGS (SCHOOL LEVEL)
    // =========================================================================

    /**
     * Update the school's own SMS gateway: any registered provider + the
     * school's credentials for it. Stored as {provider, credentials} in the
     * encrypted sms_config column (legacy {api_url,...} rows are normalized
     * on read by School::smsProviderConfig()).
     */
    public function updateSmsSettings(Request $request)
    {
        $request->validate([
            'sms_provider' => 'required|string',
            'credentials'  => 'nullable|array',
        ]);

        $provider = (string) $request->input('sms_provider');
        $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($provider);
        if (!$schema || ($schema['channel'] ?? 'sms') !== 'sms') {
            return redirect()->back()->with('error', 'Unknown SMS provider selected.');
        }

        // Keep only the fields this provider's schema declares, and enforce
        // its required ones — schema-driven, no per-provider code here.
        $submitted = (array) $request->input('credentials', []);
        $credentials = [];
        foreach ($schema['fields'] as $field) {
            $value = trim((string) ($submitted[$field['key']] ?? ''));
            if ($value === '' && !empty($field['required'])) {
                return redirect()->back()->with('error', "Please fill in \"{$field['label']}\" for {$schema['display_name']}.");
            }
            $credentials[$field['key']] = $value;
        }

        // Custom keeps its stricter checks (a broken URL fails silently later).
        if (strcasecmp($provider, 'Custom') === 0) {
            if (!filter_var($credentials['api_url'] ?? '', FILTER_VALIDATE_URL)) {
                return redirect()->back()->with('error', 'The Custom gateway API URL must be a valid URL.');
            }
            if (!in_array(strtoupper($credentials['http_method'] ?? ''), ['GET', 'POST'], true)) {
                return redirect()->back()->with('error', 'The Custom gateway HTTP method must be GET or POST.');
            }
        }

        $school = Auth::user()->school;
        $school->update([
            'sms_enabled' => $request->has('sms_enabled'),
            'sms_config'  => ['provider' => $provider, 'credentials' => $credentials],
        ]);

        return redirect()->back()->with('success', 'SMS gateway settings updated successfully!');
    }

    /**
     * Test the school's SMS configuration without saving: builds the selected
     * provider from the credentials currently in the form and fires one send.
     */
    public function testSmsConfig(Request $request)
    {
        $request->validate([
            'provider'        => 'required|string',
            'credentials'     => 'nullable|array',
            'test_number'     => 'required|string|min:5',
            'dlt_template_id' => 'nullable|string|max:60',
            'test_message'    => 'nullable|string|max:500',
        ]);

        $provider = (string) $request->input('provider');
        $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($provider);
        if (!$schema || ($schema['channel'] ?? 'sms') !== 'sms') {
            return response()->json(['status' => 'error', 'message' => 'Unknown SMS provider.'], 422);
        }

        try {
            $gateway = \App\Services\SmsGateways\SmsGatewayRegistry::make(
                $provider,
                (array) $request->input('credentials', [])
            );

            $schoolName = Auth::user()->school->name ?? 'School ERP';

            // Indian DLT providers reject any message that doesn't match a
            // registered template, so the modal lets the school supply the
            // template id AND the exact registered wording for the test.
            $result = $gateway->send(new \App\Services\SmsGateways\SmsMessage(
                to: $request->test_number,
                body: $request->filled('test_message')
                    ? $request->test_message
                    : "Test SMS from {$schoolName}. Your Custom SMS gateway is configured correctly!",
                dltTemplateId: (string) $request->input('dlt_template_id', ''),
            ));

            if ($result->ok) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Test SMS sent successfully! Check the recipient phone.',
                ]);
            }

            // Show the provider's own response so misconfigurations (wrong key,
            // missing DLT template id, invalid sender/route) are self-explanatory.
            $providerSays = trim((string) ($result->raw ?? $gateway->lastResponseBody));

            return response()->json([
                'status'  => 'error',
                'message' => 'The gateway rejected the message.'
                    . ($providerSays !== '' ? ' Provider response: ' . mb_substr($providerSays, 0, 300) : ' Please check the API URL and server logs.'),
            ]);
        } catch (\Exception $e) {
            Log::error('School SMS Gateway Test Failed: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }
}
