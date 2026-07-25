<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        // Fetch all settings and convert to a simple key => value array
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        // Load the currencies from the config file to pass to the view
        $currencies = config('currencies');

        return view('superadmin.settings.index', compact('settings', 'currencies'));
    }

    public function update(Request $request)
    {
        // All rules are nullable to support per-tab partial form submissions.
        $request->validate([
            'app_name' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:255',
            'app_logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'favicon' => 'nullable|file|mimes:ico,png|max:512',
            'currency_code' => 'nullable|string',
            'currency_symbol' => 'nullable|string|max:5',
            'platform_payment_mode' => 'nullable|in:sandbox,live',
            'otp_enabled_for_schools' => 'nullable|string',
            'otp_passwordless_enabled' => 'nullable|string',
            'mail_host' => 'nullable|string',
            'mail_port' => 'nullable|numeric',
            'mail_username' => 'nullable|string',
            'mail_password' => 'nullable|string',
            'mail_encryption' => 'nullable|string',
            'mail_from_address' => 'nullable|email',
            'mail_from_name' => 'nullable|string',
            'allowed_dashboard_themes' => 'nullable|array',
            'default_dashboard_theme' => 'nullable|string',
            'platform_login_style' => 'nullable|string|in:' . implode(',', array_keys(config('login_styles', []))),
            // Custom login design builder fields (only submitted when "Custom Design" is selected).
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
            'reg_enable_email_verification' => 'nullable|string',
            'reg_enable_phone_verification' => 'nullable|string',
            'reg_enable_sms_notification' => 'nullable|string',
            'reg_enable_whatsapp_notification' => 'nullable|string',
            'reg_math_captcha_enabled' => 'nullable|string',
            'platform_whatsapp_api_url' => 'nullable|url',
            'platform_whatsapp_api_key' => 'nullable|string',
            'platform_whatsapp_sender' => 'nullable|string',
            'sub_reminder_days' => 'nullable|string',
            'sub_grace_period_days' => 'nullable|numeric|min:0',
            'sub_enable_multi_channel' => 'nullable|string',
            'platform_country' => 'nullable|string',
        ]);

        $data = $request->except('_token', '_method', 'reg_tab_submitted');

        // Map each toggle to a "sibling" field that identifies which tab submitted the form.
        // A toggle is only forced to '0' if its sibling field is present (meaning that tab was submitted).
        $toggleSiblings = [
            'reg_enable_email_verification'   => 'reg_math_captcha_enabled',
            'reg_enable_phone_verification'   => 'reg_math_captcha_enabled',
            'reg_enable_sms_notification'     => 'reg_math_captcha_enabled',
            'reg_enable_whatsapp_notification' => 'reg_math_captcha_enabled',
            'reg_math_captcha_enabled'        => 'reg_tab_submitted',
            'otp_enabled_for_schools'         => 'reg_tab_submitted',
            'otp_passwordless_enabled'        => 'reg_tab_submitted',
            'face_login_enabled'              => 'reg_tab_submitted',
            'sub_enable_multi_channel'        => 'sub_reminder_days',
            // Mail tab: mail_host is always present when that form submits.
            'mail_override_enabled'           => 'mail_host',
        ];

        foreach ($toggleSiblings as $toggle => $sibling) {
            // Only process this toggle if its sibling field exists in the request (tab was submitted)
            if ($request->has($sibling) || $request->has($toggle)) {
                $data[$toggle] = $request->has($toggle) ? '1' : '0';
            }
        }

        if ($request->hasFile('app_logo')) {
            if (Setting::where('key', 'app_logo')->exists()) {
                Storage::disk('public')->delete(Setting::where('key', 'app_logo')->first()->value);
            }
            $data['app_logo'] = $request->file('app_logo')->store('logos', 'public');
        }

        if ($request->hasFile('favicon')) {
            if (Setting::where('key', 'favicon')->exists()) {
                Storage::disk('public')->delete(Setting::where('key', 'favicon')->first()->value);
            }
            $data['favicon'] = $request->file('favicon')->store('favicons', 'public');
        }

        // ── Custom Login Config: process nested array → JSON before the generic save.
        if ($request->has('custom_login_config')) {
            $clConfig = $request->input('custom_login_config', []);

            // Handle background image upload.
            if ($request->hasFile('custom_login_config.bg_image_file')) {
                // Delete the old image if one exists.
                $existingJson = Setting::where('key', 'custom_login_config')->value('value');
                $existing = $existingJson ? json_decode($existingJson, true) : [];
                if (!empty($existing['bg_image'])) {
                    Storage::disk('public')->delete($existing['bg_image']);
                }
                $clConfig['bg_image'] = $request->file('custom_login_config.bg_image_file')
                    ->store('login_backgrounds', 'public');
            } else {
                // Preserve existing bg_image if no new file uploaded.
                $existingJson = Setting::where('key', 'custom_login_config')->value('value');
                $existing = $existingJson ? json_decode($existingJson, true) : [];
                if (!empty($existing['bg_image'])) {
                    $clConfig['bg_image'] = $existing['bg_image'];
                }
            }

            // Remove the file input from the config (it's handled above).
            unset($clConfig['bg_image_file']);

            // Cast numeric fields.
            if (isset($clConfig['bg_gradient_angle'])) {
                $clConfig['bg_gradient_angle'] = (int) $clConfig['bg_gradient_angle'];
            }
            if (isset($clConfig['panel_opacity'])) {
                $clConfig['panel_opacity'] = (int) $clConfig['panel_opacity'];
            }
            if (isset($clConfig['panel_blur'])) {
                $clConfig['panel_blur'] = (int) $clConfig['panel_blur'];
            }

            $data['custom_login_config'] = json_encode($clConfig);
        }

        // Save only the fields that were actually submitted
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = json_encode($value);
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        Cache::forget('platform_settings_all');
        Cache::forget('platform_currency_code');
        Cache::forget('platform_currency_symbol');
        // Central login page design (read by Auth\AuthenticatedSessionController).
        Cache::forget('platform_login_style');
        Cache::forget('custom_login_config');
        // Mail override values are cached for the runtime mailer (AppServiceProvider).
        Cache::forget('platform_mail_settings');

        // Platform branding (name/logo/colors) may have changed → flush every
        // branding cache so the mobile apps pick up the new brand on next fetch.
        app(\App\Services\BrandingService::class)->flushAll();

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }

    /**
     * Save the PLATFORM-default mobile app branding (white-label).
     *
     * Dedicated form/route so it never touches the shared general-settings update
     * path. Colors are validated as #RRGGBB; the mobile logo (`brand_app_logo`) is a
     * SEPARATE asset from the web `app_logo` because the mobile logo has a different
     * size/aspect. Blank fields are left unchanged (a brand can be partially edited).
     * See docs/dynamic-branding-plan.md §4.5/§4.6.
     */
    public function updateBranding(Request $request)
    {
        $request->validate([
            'app_name'        => 'nullable|string|max:40',
            'brand_primary'   => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_secondary' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_tertiary'  => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_accent'    => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_app_logo'  => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], [], [
            'brand_primary'   => 'primary color',
            'brand_secondary' => 'secondary color',
            'brand_tertiary'  => 'tertiary color',
            'brand_accent'    => 'accent color',
        ]);

        // Text / color keys — only overwrite when actually submitted (partial edit safe).
        foreach (['app_name', 'brand_primary', 'brand_secondary', 'brand_tertiary', 'brand_accent'] as $key) {
            if ($request->filled($key)) {
                $value = $request->input($key);
                if ($key !== 'app_name') {
                    $value = strtoupper($value); // normalize hex
                }
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        // Master feature flag (checkbox) — explicit 0/1 every save.
        Setting::updateOrCreate(
            ['key' => 'branding_dynamic_enabled'],
            ['value' => $request->has('branding_dynamic_enabled') ? '1' : '0']
        );

        // Dedicated mobile app logo (separate from web `app_logo`).
        if ($request->hasFile('brand_app_logo')) {
            $existing = Setting::where('key', 'brand_app_logo')->value('value');
            if ($existing) {
                Storage::disk('public')->delete($existing);
            }
            $path = $request->file('brand_app_logo')->store('branding', 'public');
            Setting::updateOrCreate(['key' => 'brand_app_logo'], ['value' => $path]);
        }

        Cache::forget('platform_settings_all');
        app(\App\Services\BrandingService::class)->flushAll();

        return redirect()->to(route('superadmin.settings.index') . '#content-branding')
            ->with('success', 'Mobile app branding saved.');
    }

    /**
     * Platform-level academic wording: the master switch and the default preset.
     *
     * Deliberately its own endpoint rather than a couple of extra fields on
     * updateBranding(): two separate forms already post to that handler, which
     * writes checkbox flags with $request->has(). A `terminology_enabled` field
     * living in only one of them would be silently zeroed by a save from the
     * other — turning every school's wording off with no trace. One focused
     * endpoint per panel is what the settings hub already prescribes.
     */
    public function updateTerminology(Request $request)
    {
        $request->validate([
            'terminology_preset' => ['nullable', 'string', Rule::in(array_keys(\App\Services\TerminologyService::PRESETS))],
        ]);

        // Explicit 0/1 every save — same convention as branding_dynamic_enabled.
        Setting::updateOrCreate(
            ['key' => 'terminology_enabled'],
            ['value' => $request->has('terminology_enabled') ? '1' : '0']
        );

        if ($request->filled('terminology_preset')) {
            Setting::updateOrCreate(
                ['key' => 'terminology_preset'],
                ['value' => $request->input('terminology_preset')]
            );
        }

        Cache::forget('platform_settings_all');
        // The school panel reads the master switch through this key (see
        // School\SettingsHubController::dataFor) — without this the school-side
        // "not active yet" warning would lag by an hour.
        Cache::forget('platform_setting_terminology_enabled');
        app(\App\Services\TerminologyService::class)->flushAll();
        // Terms ride the cached /api/v1/branding payload (schema v2); the master
        // switch changes every school's payload at once, so flush them all.
        app(\App\Services\BrandingService::class)->flushAll();

        // The sidebar payload is cached per role and localized on the way out,
        // but the localization reads the flag — so stale menus would keep the
        // old wording until their TTL expired.
        \App\Support\AdminMenuCache::bump();

        // Back to the drawer panel this was submitted from. NOT '#content-terminology':
        // that convention belongs to the legacy tabbed settings page, which has no
        // terminology tab — this panel exists only in the hub, whose shell routes
        // on '#settings/<key>' (see settings-hub/_shell.blade.php routeFromHash).
        return redirect()->to(route('superadmin.settings.index') . '#settings/terminology')
            ->with('success', 'Academic wording settings saved.');
    }

    /**
     * Save platform Communication Wallet config (shared Meta WhatsApp + DLT SMS).
     * Secrets (access token, app secret) are stored ENCRYPTED and only overwritten
     * when a new value is submitted — blank means "keep existing".
     */
    public function updateCommsConfig(Request $request)
    {
        $request->validate([
            'platform_meta_phone_number_id' => 'nullable|string|max:100',
            'platform_meta_waba_id'         => 'nullable|string|max:100',
            'platform_meta_access_token'    => 'nullable|string',
            'platform_meta_app_secret'      => 'nullable|string',
            'platform_meta_api_version'     => 'nullable|string|max:10',
            'platform_dlt_sender_id'        => 'nullable|string|max:30',
            'platform_dlt_pe_id'            => 'nullable|string|max:50',
        ]);

        // Plain (non-secret) fields.
        $plain = [
            'platform_meta_phone_number_id' => $request->input('platform_meta_phone_number_id', ''),
            'platform_meta_waba_id'         => $request->input('platform_meta_waba_id', ''),
            'platform_meta_api_version'     => $request->input('platform_meta_api_version', 'v21.0'),
            'platform_dlt_sender_id'        => $request->input('platform_dlt_sender_id', ''),
            'platform_dlt_pe_id'            => $request->input('platform_dlt_pe_id', ''),
        ];
        foreach ($plain as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Encrypted secrets — only replace when a new value is provided.
        foreach (['platform_meta_access_token', 'platform_meta_app_secret'] as $secretKey) {
            if ($request->filled($secretKey)) {
                Setting::updateOrCreate(['key' => $secretKey], ['value' => Crypt::encrypt($request->input($secretKey))]);
            }
        }

        Cache::forget('platform_settings_all');

        return redirect()->route('superadmin.settings.index')->with('success', 'Communication Wallet configuration saved.');
    }

    /**
     * Handle FCM configuration update (separate form with file upload).
     */
    public function updateFcmSettings(Request $request)
    {
        $request->validate([
            'fcm_platform_enabled'   => 'nullable|string',
            'fcm_service_account_file' => 'nullable|file|mimes:json|max:1024',
            'fcm_app_config'         => 'nullable|array',
            'fcm_app_config.apiKey'  => 'nullable|string',
            'fcm_app_config.appId'   => 'nullable|string',
            'fcm_app_config.projectId' => 'nullable|string',
            'fcm_app_config.messagingSenderId' => 'nullable|string',
            'fcm_app_config.storageBucket'     => 'nullable|string',
        ]);

        // 1. Platform toggle
        Setting::updateOrCreate(
            ['key' => 'fcm_platform_enabled'],
            ['value' => $request->has('fcm_platform_enabled') ? '1' : '0']
        );

        // 2. Service Account JSON file
        if ($request->hasFile('fcm_service_account_file')) {
            $content = file_get_contents($request->file('fcm_service_account_file')->getRealPath());
            $parsed = json_decode($content, true);

            if (!$parsed || !isset($parsed['project_id']) || !isset($parsed['private_key'])) {
                return redirect()->back()->with('error', 'Invalid Service Account JSON. The file must contain project_id and private_key fields.');
            }

            Setting::updateOrCreate(
                ['key' => 'fcm_server_config'],
                ['value' => $content]
            );

            // Auto-populate project ID in app config if empty
            if (empty($request->input('fcm_app_config.projectId'))) {
                $request->merge([
                    'fcm_app_config' => array_merge(
                        $request->input('fcm_app_config', []),
                        ['projectId' => $parsed['project_id']]
                    )
                ]);
            }
        }

        // 3. Client App Config
        $appConfig = array_filter($request->input('fcm_app_config', []), fn($v) => !empty($v));
        if (!empty($appConfig)) {
            Setting::updateOrCreate(
                ['key' => 'fcm_app_config'],
                ['value' => json_encode($appConfig)]
            );
        }

        // Clear caches
        Cache::forget('platform_settings_all');
        Cache::forget('fcm_platform_configured');
        Cache::forget('fcm_oauth2_access_token');

        return redirect()->back()->with('success', 'Firebase Cloud Messaging settings updated successfully.');
    }

    /**
     * Send a test push notification via FCM.
     */
    public function testFcmConfig(Request $request)
    {
        $request->validate([
            'token' => 'required|string|min:10',
        ]);

        $fcmService = app(\App\Services\FcmService::class);

        if (!$fcmService->isConfigured()) {
            return response()->json(['message' => 'FCM is not configured. Please upload a Service Account JSON first.'], 422);
        }

        try {
            $fcmService->sendToTokens(
                [$request->input('token')],
                '🔔 Test Push Notification',
                'This is a test push notification from your School ERP platform. If you see this, FCM is working correctly!',
                ['type' => 'test', 'timestamp' => now()->toISOString()]
            );

            return response()->json(['message' => 'Test push notification sent successfully! Check your device.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Send a test mail using provided SMTP credentials.
     */
    public function testMail(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email',
            'mail_host' => 'required|string',
            'mail_port' => 'required|numeric',
            'mail_username' => 'nullable|string',
            'mail_password' => 'nullable|string',
            'mail_encryption' => 'nullable|string',
            'mail_from_address' => 'required|email',
            'mail_from_name' => 'nullable|string',
        ]);

        try {
            // Backup current config
            $backup = config('mail.mailers.smtp');
            $backupFrom = config('mail.from');

            // Set new config dynamically
            config([
                'mail.mailers.smtp.host' => $request->mail_host,
                'mail.mailers.smtp.port' => $request->mail_port,
                'mail.mailers.smtp.username' => $request->mail_username,
                'mail.mailers.smtp.password' => $request->mail_password,
                'mail.mailers.smtp.encryption' => $request->mail_encryption,
                'mail.from.address' => $request->mail_from_address,
                'mail.from.name' => $request->mail_from_name,
            ]);

            \Illuminate\Support\Facades\Mail::purge('smtp');

            \Illuminate\Support\Facades\Mail::raw('This is a test email to verify your SMTP settings. If you received this, your configuration is working correctly.', function ($message) use ($request) {
                $message->to($request->test_email)
                        ->subject('SMTP Test - ' . config('app.name'));
            });

            // Restore config
            config(['mail.mailers.smtp' => $backup]);
            config(['mail.from' => $backupFrom]);

            return response()->json(['message' => 'Test mail sent successfully! Check your inbox.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to send mail: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Render a full-page preview of a login design for the superadmin.
     *
     * Lives behind superadmin auth (a logged-in superadmin can never see /login
     * because of the guest middleware), so this is the only way to eyeball a
     * design before applying it. Renders the real variant view with a floating
     * "Preview" badge; the form on it still posts to /login but that is inert
     * for an authenticated superadmin.
     */
    public function loginPreview(string $style)
    {
        abort_unless(array_key_exists($style, config('login_styles', [])), 404);

        $otpLoginEnabled = Cache::remember('otp_enabled_for_schools', 60, function () {
            return Setting::where('key', 'otp_enabled_for_schools')->value('value') ?? '0';
        }) == '1';

        $view = $style === 'default' ? 'auth.login' : 'auth.login_variants.' . $style;
        abort_unless(view()->exists($view), 404);

        // For the custom design, load the saved config.
        $customConfig = [];
        if ($style === 'custom') {
            $configJson = Setting::where('key', 'custom_login_config')->value('value');
            $customConfig = $configJson ? json_decode($configJson, true) : [];
        }

        return view($view, ['otpLoginEnabled' => $otpLoginEnabled, 'isPreview' => true, 'customConfig' => $customConfig]);
    }

    // =========================================================================
    // TELEGRAM BOT SETTINGS
    // =========================================================================

    /**
     * Validate a Telegram bot token by calling the getMe API.
     */
    public function validateTelegramToken(Request $request)
    {
        $request->validate(['telegram_bot_token' => 'required|string|min:10']);

        $result = app(\App\Services\TelegramService::class)
            ->validateBotToken($request->input('telegram_bot_token'));

        return response()->json($result);
    }

    /**
     * Send a test message to Telegram.
     */
    public function testTelegram(Request $request)
    {
        $request->validate([
            'telegram_bot_token' => 'required|string|min:10',
            'telegram_chat_id'  => 'required|string|min:1',
        ]);

        $service = app(\App\Services\TelegramService::class);

        $message = "🧪 <b>Test Message</b>\n\n"
            . "If you see this, your Telegram bot is configured correctly!\n\n"
            . "🕐 <b>Time:</b> " . now()->format('d M Y, h:i:s A') . "\n"
            . "🖥 <b>Platform:</b> " . config('app.name');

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
     * Save Telegram bot settings.
     */
    public function updateTelegramSettings(Request $request)
    {
        $request->validate([
            'telegram_bot_token' => 'nullable|string|max:100',
            'telegram_chat_id'   => 'nullable|string|max:50',
        ]);

        $settings = [
            'telegram_enabled'   => $request->has('telegram_enabled') ? '1' : '0',
            'telegram_bot_token' => $request->input('telegram_bot_token', ''),
            'telegram_chat_id'   => $request->input('telegram_chat_id', ''),
            // Alert category toggles read by App\Services\Alerts\AlertService.
            'telegram_alert_health'   => $request->has('telegram_alert_health') ? '1' : '0',
            'telegram_alert_errors'   => $request->has('telegram_alert_errors') ? '1' : '0',
            'telegram_alert_security' => $request->has('telegram_alert_security') ? '1' : '0',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        // Clear cached config
        Cache::forget('telegram_superadmin_config');

        return redirect()->back()->with('success', 'Telegram bot settings saved successfully!');
    }
}
