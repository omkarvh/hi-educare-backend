<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use App\Http\Controllers\SuperAdmin\SchoolDataExplorerController;
use App\Http\Controllers\SuperAdmin\SchoolDataEditorController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\OrderController;
use App\Http\Controllers\SuperAdmin\LandingPageController;
use App\Http\Controllers\SuperAdmin\LandingPageTemplateController;
use App\Http\Controllers\SuperAdmin\MenuController;
use App\Http\Controllers\SuperAdmin\SettingController;
use App\Http\Controllers\SuperAdmin\GatewayController;
use App\Http\Controllers\SuperAdmin\MasterMenuController;
use App\Http\Controllers\SuperAdmin\SmsGatewayController;
use App\Http\Controllers\SuperAdmin\NotificationTypeController;
use App\Http\Controllers\SuperAdmin\NotificationTemplateController;
use App\Http\Controllers\SuperAdmin\ServerStatusController;
use App\Http\Controllers\SuperAdmin\ProfileController;
use App\Http\Controllers\SuperAdmin\ReportController;
use App\Http\Controllers\SuperAdmin\AdminManagementController;
use App\Http\Controllers\SuperAdmin\CommsRateCardController;
use App\Http\Controllers\SuperAdmin\CommsWalletAdminController;
use App\Http\Controllers\SuperAdmin\SettingsHubController;
use App\Http\Controllers\SuperAdmin\InfrastructureController;


// Super Admin Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/live-activity', [DashboardController::class, 'getLiveActivity'])->name('dashboard.live-activity');

// Manage Schools
// CREATING a school stays enabled in demo mode so a visitor can test adding one
// (a throwaway tenant harms nothing). The terminate CONFIRMATION page is a GET so
// it stays viewable, but the destroy (DELETE) that wipes an existing tenant is
// blocked. Editing an existing school (update, below) is likewise blocked.
Route::middleware('root_admin')->group(function () {
    Route::get('schools/create', [SchoolController::class, 'create'])->name('schools.create');
    Route::post('schools', [SchoolController::class, 'store'])->name('schools.store');
    Route::get('schools/{school}/terminate', [SchoolController::class, 'terminate'])->name('schools.terminate');
    Route::delete('schools/{school}', [SchoolController::class, 'destroy'])->middleware('demo_block')->name('schools.destroy');
});
// index/show/edit (GET) browse fine; the update (PUT/PATCH) that rewrites an
// existing school's record is blocked in demo mode.
Route::resource('schools', SchoolController::class)->except(['create', 'store', 'destroy', 'update']);
Route::match(['put', 'patch'], 'schools/{school}', [SchoolController::class, 'update'])
    ->middleware('demo_block')->name('schools.update');
Route::get('/schools/{school}/analytics', [SchoolController::class, 'analytics'])->name('schools.analytics');
Route::get('/schools/{school}/analytics/export/{type}', [SchoolController::class, 'exportAnalytics'])->name('schools.analytics.export');
Route::post('schools/{school}/regenerate-password', [SchoolController::class, 'regeneratePassword'])->name('schools.regenerate-password');
Route::post('schools/{school}/impersonate', [SchoolController::class, 'impersonate'])->name('schools.impersonate');
Route::post('schools/{school}/branding', [SchoolController::class, 'updateBranding'])->name('schools.branding.update');

// Backups & Restore Routes — restore wipes & overwrites an entire tenant, so it is
// gated to root admins only (same tier as school create/delete above).
// demo_block:write — the backups list (GET) stays viewable, but the restore
// (POST) that overwrites an entire tenant is blocked in demo mode.
Route::middleware(['root_admin', 'demo_block:write'])->group(function () {
    Route::get('schools/{school}/backups', [SchoolController::class, 'backups'])->name('schools.backups');
    Route::post('schools/{school}/restore-backup', [SchoolController::class, 'restoreBackup'])->name('schools.restore-backup');

    // Off-site recovery: list the school's R2/B2 backups (GET) and pull one down into
    // the local folder (POST) so the existing restore above can use it. Pull APPENDS —
    // it never deletes existing local backups. demo_block:write blocks the POST in demo.
    Route::get('schools/{school}/offsite-backups', [SchoolController::class, 'offsiteBackups'])->name('schools.offsite-backups');
    Route::post('schools/{school}/pull-offsite', [SchoolController::class, 'pullOffsite'])->name('schools.pull-offsite');
});

// Per-School Data Explorer (read-only — root admin only)
Route::middleware('root_admin')->group(function () {
    Route::get('schools/{school}/explorer', [SchoolDataExplorerController::class, 'index'])->name('schools.explorer.index');
    // Graph routes MUST precede the {table} wildcard so they are not captured by it.
    Route::get('schools/{school}/explorer/graph', [SchoolDataExplorerController::class, 'graph'])->name('schools.explorer.graph');
    Route::get('schools/{school}/explorer/graph/data', [SchoolDataExplorerController::class, 'graphData'])->name('schools.explorer.graph.data');
    Route::get('schools/{school}/explorer/{table}', [SchoolDataExplorerController::class, 'table'])->name('schools.explorer.table');
    Route::get('schools/{school}/explorer/{table}/{id}', [SchoolDataExplorerController::class, 'record'])->name('schools.explorer.record');
});

// Per-School Data Editor (guard-railed writes — root admin only, separate path to avoid
// colliding with the explorer's {table}/{id} wildcards).
// demo_block:write — the insert/edit/delete forms (GET) render fine so demos can
// showcase the editor, but every write (toggle edit mode, preview, commit) is a
// POST and is blocked. A demo-mode superadmin login must never mutate real rows.
Route::middleware(['root_admin', 'demo_block:write'])->group(function () {
    Route::post('schools/{school}/data-edit/mode', [SchoolDataEditorController::class, 'toggleEdit'])->name('schools.explorer.toggle-edit');
    Route::get('schools/{school}/data-history', [SchoolDataEditorController::class, 'history'])->name('schools.explorer.history');

    // Insert
    Route::get('schools/{school}/data-edit/{table}/new', [SchoolDataEditorController::class, 'createForm'])->name('schools.explorer.create');
    Route::post('schools/{school}/data-edit/{table}/new/preview', [SchoolDataEditorController::class, 'previewInsert'])->name('schools.explorer.create.preview');
    Route::post('schools/{school}/data-edit/{table}/new', [SchoolDataEditorController::class, 'commitInsert'])->name('schools.explorer.create.store');

    // Update
    Route::get('schools/{school}/data-edit/{table}/{id}/edit', [SchoolDataEditorController::class, 'editForm'])->name('schools.explorer.edit');
    Route::post('schools/{school}/data-edit/{table}/{id}/edit/preview', [SchoolDataEditorController::class, 'previewUpdate'])->name('schools.explorer.edit.preview');
    Route::post('schools/{school}/data-edit/{table}/{id}/edit', [SchoolDataEditorController::class, 'commitUpdate'])->name('schools.explorer.edit.update');

    // Delete
    Route::get('schools/{school}/data-edit/{table}/{id}/delete', [SchoolDataEditorController::class, 'confirmDelete'])->name('schools.explorer.delete.confirm');
    Route::post('schools/{school}/data-edit/{table}/{id}/delete', [SchoolDataEditorController::class, 'commitDelete'])->name('schools.explorer.delete');
});

// Manage Plans (Root Only)
Route::middleware('root_admin')->group(function () {
    // Plans: CREATING a plan stays enabled in demo mode (a visitor may test adding
    // one), but EDITING and DELETING an existing plan are blocked (demo_block on
    // update/destroy only).
    Route::resource('plans', PlanController::class)->except(['update', 'destroy']);
    Route::middleware('demo_block')->group(function () {
        Route::match(['put', 'patch'], 'plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::delete('plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');
    });
    // Team members: ADDING a member stays enabled in demo mode, but EDITING and
    // DELETING an existing member are blocked (demo_block on update/destroy only).
    Route::resource('team', AdminManagementController::class)->except(['update', 'destroy']);
    Route::middleware('demo_block')->group(function () {
        Route::match(['put', 'patch'], 'team/{team}', [AdminManagementController::class, 'update'])->name('team.update');
        Route::delete('team/{team}', [AdminManagementController::class, 'destroy'])->name('team.destroy');
    });

    // Region-aware onboarding/preseed templates (platform-global catalog)
    // CREATING a template stays enabled in demo mode (a throwaway preset harms
    // nothing), but EDITING and DELETING an existing one are blocked.
    Route::resource('onboarding-templates', \App\Http\Controllers\SuperAdmin\OnboardingTemplateController::class)
        ->except(['show', 'update', 'destroy'])
        ->parameters(['onboarding-templates' => 'onboardingTemplate']);
    Route::middleware('demo_block')->group(function () {
        Route::match(['put', 'patch'], 'onboarding-templates/{onboardingTemplate}', [\App\Http\Controllers\SuperAdmin\OnboardingTemplateController::class, 'update'])->name('onboarding-templates.update');
        Route::delete('onboarding-templates/{onboardingTemplate}', [\App\Http\Controllers\SuperAdmin\OnboardingTemplateController::class, 'destroy'])->name('onboarding-templates.destroy');
    });
});

// =========================================================================
// FIX: ADD THE MISSING ROUTE FOR THE ORDER LISTING PAGE
// =========================================================================
Route::get('orders', [OrderController::class, 'index'])->name('orders.index');

// Route for downloading a specific invoice
Route::get('orders/invoice/{order}', [OrderController::class, 'downloadInvoice'])->name('orders.invoice');

// Payment Verification Routes
Route::get('orders/{order}/verify', [OrderController::class, 'verify'])->name('orders.verify');
Route::post('orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
Route::post('orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');

// Landing Page Management
// demo_block:write — the landing page + its templates are PUBLIC content on the
// shared demo site; a demo visitor must be able to browse the builder (GET) but
// not save, reorder, upload, import, activate or delete anything.
Route::prefix('landing-page')->name('landingpage.')->middleware('demo_block:write')->group(function () {
    Route::post('/toggle-status', [LandingPageController::class, 'toggleVisibility'])->name('toggle_visibility');
    Route::post('/upload-image', [LandingPageController::class, 'uploadImage'])->name('upload_image');
    Route::post('/render-preview', [LandingPageController::class, 'preview'])->name('preview');
    Route::post('/reorder', [LandingPageController::class, 'reorder'])->name('reorder');
    Route::get('/', [LandingPageController::class, 'index'])->name('index');
    Route::get('/create', [LandingPageController::class, 'create'])->name('create');
    Route::get('/preview-type/{type}', [LandingPageController::class, 'previewType'])->name('preview_type');
    Route::post('/', [LandingPageController::class, 'store'])->name('store');
    Route::get('/{section}/edit', [LandingPageController::class, 'edit'])->name('edit');
    Route::put('/{section}', [LandingPageController::class, 'update'])->name('update');
    Route::delete('/{section}', [LandingPageController::class, 'destroy'])->name('destroy');

    // Landing Page Full HTML Templates
    Route::prefix('templates')->name('templates.')->group(function () {
        Route::get('/', [LandingPageTemplateController::class, 'index'])->name('index');
        Route::get('/create', [LandingPageTemplateController::class, 'create'])->name('create');
        Route::post('/', [LandingPageTemplateController::class, 'store'])->name('store');
        Route::post('/switch-mode', [LandingPageTemplateController::class, 'switchMode'])->name('switch_mode');
        Route::post('/import', [LandingPageTemplateController::class, 'importHtml'])->name('import');
        Route::post('/preview', [LandingPageTemplateController::class, 'preview'])->name('preview');
        Route::get('/{template}/edit', [LandingPageTemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}', [LandingPageTemplateController::class, 'update'])->name('update');
        Route::post('/{template}/activate', [LandingPageTemplateController::class, 'activate'])->name('activate');
        Route::delete('/{template}', [LandingPageTemplateController::class, 'destroy'])->name('destroy');
    });
});

// School Website Template Management
use App\Http\Controllers\SuperAdmin\SchoolTemplateController;

// demo_block:write — public website templates: browse yes, change no in demo mode.
Route::middleware('demo_block:write')->group(function () {
    Route::resource('school-templates', SchoolTemplateController::class);
    Route::post('school-templates/{school_template}/toggle', [SchoolTemplateController::class, 'toggle'])->name('school-templates.toggle');
});

// Custom Pages Management (WordPress Style)
use App\Http\Controllers\SuperAdmin\PageController;

// demo_block:write — custom pages are published to the public site: browse yes, change no.
Route::resource('pages', PageController::class)->middleware('demo_block:write');

// Front-End Menu Management (demo mode: view yes, change no — a demo visitor
// must not deface the public site's navigation)
Route::prefix('menu')->name('menu.')->middleware('demo_block:write')->group(function () {
    Route::get('/', [MenuController::class, 'index'])->name('index');
    Route::post('/', [MenuController::class, 'store'])->name('store');
    Route::put('/{item}', [MenuController::class, 'update'])->name('update');
    Route::delete('/{item}', [MenuController::class, 'destroy'])->name('destroy');
    Route::post('/reorder', [MenuController::class, 'reorder'])->name('reorder');
    Route::post('/settings', [MenuController::class, 'updateSettings'])->name('settings.update');
    Route::post('/footer', [MenuController::class, 'updateFooter'])->name('footer.update');
});

// demo_block:write — platform settings stay VIEWABLE in demo mode, but every
// save/test/toggle is blocked (demo visitors hold superadmin logins and could
// otherwise change SMTP/payment/branding config or deface the public demo).
Route::middleware(['root_admin', 'demo_block:write'])->group(function () {
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    // Full-page preview of a login design (read-only, so allowed in demo mode).
    Route::get('settings/login-preview/{style}', [SettingController::class, 'loginPreview'])->name('settings.login-preview');
    Route::post('settings/branding', [SettingController::class, 'updateBranding'])->name('settings.branding.update');
    Route::post('settings/terminology', [SettingController::class, 'updateTerminology'])->name('settings.terminology.update');
    Route::post('settings/mail/test', [SettingController::class, 'testMail'])->name('settings.mail.test');
    Route::post('settings/fcm', [SettingController::class, 'updateFcmSettings'])->name('settings.fcm.update');
    Route::post('settings/test-fcm', [SettingController::class, 'testFcmConfig'])->name('settings.fcm.test');

    // Telegram Bot Settings
    Route::post('settings/telegram', [SettingController::class, 'updateTelegramSettings'])->name('settings.telegram.update');
    Route::post('settings/telegram/test', [SettingController::class, 'testTelegram'])->name('settings.telegram.test');
    Route::post('settings/telegram/validate', [SettingController::class, 'validateTelegramToken'])->name('settings.telegram.validate');

    // Communication Wallet — platform Meta/DLT config, rate cards, oversight
    Route::post('settings/comms', [SettingController::class, 'updateCommsConfig'])->name('settings.comms.update');
    Route::name('comms.')->prefix('comms')->group(function () {
        Route::get('rates', [CommsRateCardController::class, 'index'])->name('rates.index');
        Route::post('rates', [CommsRateCardController::class, 'store'])->name('rates.store');
        Route::put('rates/{rateCard}', [CommsRateCardController::class, 'update'])->name('rates.update');
        Route::delete('rates/{rateCard}', [CommsRateCardController::class, 'destroy'])->name('rates.destroy');

        Route::get('wallets', [CommsWalletAdminController::class, 'index'])->name('wallets.index');
        Route::post('wallets/{school}/adjust', [CommsWalletAdminController::class, 'adjust'])->name('wallets.adjust');
    });

    // Settings Command Center — immersive drawer that groups the settings surfaces.
    // index() is a deep-link landing; section() returns native panels as AJAX partials.
    Route::get('settings-hub', [SettingsHubController::class, 'index'])->name('settings-hub.index');
    Route::get('settings-hub/section/{key}', [SettingsHubController::class, 'section'])->name('settings-hub.section');

    // Gateway Management (show = AJAX drawer content for the console)
    // Custom routes MUST precede the resource so 'export'/'bulk-status' aren't
    // captured by the {gateway} wildcard.
    Route::post('gateways/bulk-status', [GatewayController::class, 'bulkStatus'])->name('gateways.bulk-status');
    Route::get('gateways/export', [GatewayController::class, 'export'])->name('gateways.export');
    Route::resource('gateways', GatewayController::class);

    // SMS Gateway Management
    Route::name('sms-gateways.')->prefix('sms-gateways')->group(function () {
        Route::get('/', [SmsGatewayController::class, 'index'])->name('index');
        Route::get('/create', [SmsGatewayController::class, 'create'])->name('create');
        Route::post('/', [SmsGatewayController::class, 'store'])->name('store');
        Route::get('/{smsGateway}/edit', [SmsGatewayController::class, 'edit'])->name('edit');
        Route::get('/{smsGateway}', [SmsGatewayController::class, 'show'])->name('show'); // AJAX drawer
        Route::put('/{smsGateway}', [SmsGatewayController::class, 'update'])->name('update');
        Route::delete('/{smsGateway}', [SmsGatewayController::class, 'destroy'])->name('destroy');
        Route::get('/{smsGateway}/test', [SmsGatewayController::class, 'test'])->name('test');
        Route::post('/{smsGateway}/send-test', [SmsGatewayController::class, 'sendTest'])->name('send-test');
    });
});
// Notification Types (demo mode: browse yes, modify no)
Route::middleware('demo_block:write')->group(function () {
    Route::resource('notification-types', NotificationTypeController::class);
    Route::post('notification-types/{notificationType}/toggle', [NotificationTypeController::class, 'toggleStatus'])->name('notification-types.toggle');
    Route::get('notification-types/{type}/template', [NotificationTemplateController::class, 'edit'])->name('notification-types.template.edit');
    Route::post('notification-types/{type}/template', [NotificationTemplateController::class, 'update'])->name('notification-types.template.update');
});


// =========================================================================
//  SERVER STATUS ROUTES
// =========================================================================
// NOTE: the old "Server & Updates" page (server-status.index) was dissolved —
// its monitoring/maintenance moved to Server Health, its updater to Software
// Updates, and its .env editor to Server Settings. Only the action endpoints
// below remain (called by Server Health's Maintenance & Diagnostics tabs and by
// the Software Updates page).
Route::prefix('server-status')->name('server-status.')->group(function () {
    // Diagnostic Engine, Auto-Fixes & System Maintenance
    // (all state-changing server actions are root-admin only)
    Route::middleware('root_admin')->group(function () {
        // demo_block: these rewrite .env or change the filesystem — must not
        // be reachable through demo-mode superadmin logins. Diagnostics and
        // cache-clear stay usable so demos can still showcase the tooling.
        Route::middleware('demo_block')->group(function () {
            Route::post('/storage-link', [ServerStatusController::class, 'createStorageLink'])->name('storage-link');
            Route::post('/autofix/storage', [ServerStatusController::class, 'relinkStorage'])->name('relink-storage');
            Route::post('/autofix/env/{type}', [ServerStatusController::class, 'autoFix'])->name('autofix');
        });

        Route::post('/clear-cache', [ServerStatusController::class, 'clearCache'])->name('clear-cache');
        Route::post('/clear-config', [ServerStatusController::class, 'clearConfig'])->name('clear-config');
        Route::post('/run-scheduler', [ServerStatusController::class, 'runScheduler'])->name('run-scheduler');
        Route::post('/process-biometric', [ServerStatusController::class, 'processBiometric'])->name('process-biometric');

        Route::post('/run-diagnostics', [ServerStatusController::class, 'runDiagnostics'])->name('run-diagnostics');

        // Enterprise Chunked Update System
        // demo_block: in demo mode anyone can log in as superadmin, and this
        // endpoint accepts a ZIP of PHP files — that would be public RCE.
        Route::middleware('demo_block')->prefix('update')->name('update.')->group(function () {
            $ctrl = \App\Http\Controllers\SuperAdmin\SystemUpdateController::class;
            Route::get('/status',    [$ctrl, 'status'])->name('status');
            Route::post('/init',     [$ctrl, 'init'])->name('init');
            Route::post('/chunk',    [$ctrl, 'uploadChunk'])->name('chunk');
            Route::post('/verify',   [$ctrl, 'verify'])->name('verify');
            Route::post('/deploy',   [$ctrl, 'deploy'])->name('deploy');
            Route::post('/finalize', [$ctrl, 'finalize'])->name('finalize');
            Route::post('/rollback', [$ctrl, 'rollback'])->name('rollback');
        });
    });
});

// =========================================================================
//  SOFTWARE UPDATES (chunked updater UI + persisted deploy history)
//  The state-changing update actions live under server-status/update/* above
//  (root-admin gated); this is just the page that hosts them + the history.
// =========================================================================
Route::get('software-updates', [\App\Http\Controllers\SuperAdmin\SystemUpdateController::class, 'page'])
    ->name('software-updates.index');

// =========================================================================
//  APP DISTRIBUTION (upload APK/EXE releases + store links for the apps)
//  The page stays browsable for every superadmin; every write is root-admin
//  gated and demo-blocked — in demo mode anyone holds a superadmin login and
//  this feature hands binaries to every school (public malware vector).
// =========================================================================
Route::prefix('app-distribution')->name('app-distribution.')->group(function () {
    $dist = \App\Http\Controllers\SuperAdmin\AppDistributionController::class;
    Route::get('/', [$dist, 'index'])->name('index');

    Route::middleware(['root_admin', 'demo_block'])->group(function () use ($dist) {
        Route::post('/{appKey}/settings', [$dist, 'saveSettings'])->name('settings.save');
        Route::post('/upload/init', [$dist, 'uploadInit'])->name('upload.init');
        Route::post('/upload/chunk', [$dist, 'uploadChunk'])->name('upload.chunk');
        Route::post('/upload/finalize', [$dist, 'uploadFinalize'])->name('upload.finalize');
        Route::post('/releases/{release}/activate', [$dist, 'activateRelease'])->name('releases.activate');
        Route::delete('/releases/{release}', [$dist, 'destroyRelease'])->name('releases.destroy');
    });
});

// =========================================================================
//  BACKUP CENTER (full-system database backups — create/download/restore)
//  Everything that creates, downloads, deletes or restores a full dump of
//  every school's data is root-admin only; the page itself is too, since
//  even listing backup files is sensitive.
// =========================================================================
Route::middleware('root_admin')->prefix('backup-center')->name('backup-center.')->group(function () {
    $backup = \App\Http\Controllers\SuperAdmin\BackupCenterController::class;
    Route::get('/', [$backup, 'index'])->name('index');

    // Every state-changing / data-exfiltrating action is blocked in demo mode:
    // demo mode hands superadmin login to anonymous visitors.
    Route::middleware('demo_block')->group(function () use ($backup) {
        Route::post('/create', [$backup, 'create'])->name('create');
        Route::post('/create-files', [$backup, 'createFiles'])->name('create-files');
        Route::get('/download/{filename}', [$backup, 'download'])->name('download');
        Route::delete('/{filename}', [$backup, 'destroy'])->name('destroy');
        Route::post('/restore', [$backup, 'restore'])->name('restore');
        Route::post('/schedule', [$backup, 'saveSchedule'])->name('schedule');
    });
});

// =========================================================================
//  SYSTEM HEALTH CENTER (self-tests, compatibility matrix, log explorer)
// =========================================================================
Route::prefix('system-health')->name('health.')->group(function () {
    $health = \App\Http\Controllers\SuperAdmin\SystemHealthController::class;
    Route::get('/', [$health, 'index'])->name('index');
    Route::post('/run-checks', [$health, 'runChecks'])->name('run-checks');
    Route::get('/logs', [$health, 'logFiles'])->name('logs');
    Route::get('/logs/view', [$health, 'logView'])->name('logs.view');
    Route::get('/logs/download', [$health, 'logDownload'])->name('logs.download');

    Route::middleware('root_admin')->group(function () use ($health) {
        // demo_block: destructive — demo visitors may view logs, not erase them.
        Route::delete('/logs', [$health, 'logDelete'])->middleware('demo_block')->name('logs.delete');
    });
});

// =========================================================================
//  INFRASTRUCTURE CENTER (guided .env editor, cloud bucket, media migration)
//  All actions are root-admin only — they rewrite .env / move platform media.
// =========================================================================
Route::prefix('infrastructure')->name('infra.')->group(function () {
    $infra = InfrastructureController::class;
    Route::get('/', [$infra, 'index'])->name('index');

    Route::middleware('root_admin')->group(function () use ($infra) {
        // demo_block: the .env editor reads and rewrites server credentials —
        // never expose it to demo-mode superadmin logins.
        Route::middleware('demo_block')->group(function () use ($infra) {
            Route::post('/env',            [$infra, 'saveEnv'])->name('env.save');
            Route::post('/env/revert',     [$infra, 'revertEnv'])->name('env.revert');
            Route::post('/env/test/{grp}', [$infra, 'testConnection'])->name('env.test');
        });

        // Media migration (chunked, resumable — JS-polled, no queue worker needed)
        // demo_block on the state-changing steps: they copy/move every media
        // file and the cutover rewrites .env. Status polling stays readable.
        Route::middleware('demo_block')->group(function () use ($infra) {
            Route::post('/migrate/plan',     [$infra, 'migratePlan'])->name('migrate.plan');
            Route::post('/migrate/step',     [$infra, 'migrateStep'])->name('migrate.step');
            Route::post('/migrate/cutover',  [$infra, 'migrateCutover'])->name('migrate.cutover');
            Route::post('/migrate/rollback', [$infra, 'migrateRollback'])->name('migrate.rollback');
            Route::post('/migrate/reset',    [$infra, 'migrateReset'])->name('migrate.reset');
        });
        Route::get('/migrate/status',    [$infra, 'migrateStatus'])->name('migrate.status');

        // Compare & Restore (reconcile) — reuses the migration ledger + step loop
        Route::middleware('demo_block')->group(function () use ($infra) {
            Route::post('/reconcile/plan',     [$infra, 'reconcilePlan'])->name('reconcile.plan');
            Route::post('/reconcile/resolve',  [$infra, 'resolveConflicts'])->name('reconcile.resolve');
        });
        Route::get('/reconcile/status',    [$infra, 'reconcileStatus'])->name('reconcile.status');
    });
});

// =========================================================================
//  STORAGE CENTER (disk usage by module / file type / DB table + safe cleanup)
//  Root-admin only — same sensitivity as the rest of Server & Health. The page
//  reads a cached snapshot; every scan/cleanup/delete is demo_block'd because
//  it walks the tree, rewrites the report file or unlinks files.
// =========================================================================
Route::middleware('root_admin')->prefix('storage')->name('storage.')->group(function () {
    $storage = \App\Http\Controllers\SuperAdmin\StorageCenterController::class;
    Route::get('/', [$storage, 'index'])->name('index');
    Route::get('/orphans', [$storage, 'orphans'])->name('orphans');

    Route::middleware('demo_block')->group(function () use ($storage) {
        Route::post('/rescan',         [$storage, 'rescan'])->name('rescan');
        Route::post('/clear-temp',     [$storage, 'clearTemp'])->name('clear-temp');
        Route::post('/prune-logs',     [$storage, 'pruneLogs'])->name('prune-logs');
        Route::post('/clear-cache',    [$storage, 'clearCompiledCache'])->name('clear-cache');
        Route::post('/orphans/delete', [$storage, 'deleteOrphans'])->name('orphans.delete');
    });
});

// Master Menu Builder (Root Only; demo mode: view yes, change no — this
// defines every role's sidebar, a demo visitor could break all panels)
Route::middleware(['root_admin', 'demo_block:write'])->group(function () {
    Route::get('master-menu', [MasterMenuController::class, 'index'])->name('master-menu.index');
    Route::get('master-menu/structure/{role}', [MasterMenuController::class, 'getStructureForRole'])->name('master-menu.get-structure');
    Route::post('master-menu/structure/{roleId}', [MasterMenuController::class, 'saveStructureForRole'])->name('master-menu.save-structure');
    Route::post('master-menu/copy-structure/{role}', [MasterMenuController::class, 'copyStructure'])->name('master-menu.copy-structure');
});

// =========================================================================
//  API DOCUMENTATION CENTER (read-only — live-introspected route catalog)
//  Browse + export the platform's API surface. No writes, safe in demo mode.
// =========================================================================
Route::prefix('api-docs')->name('api-docs.')->group(function () {
    $apiDocs = \App\Http\Controllers\SuperAdmin\ApiDocsController::class;
    Route::get('/', [$apiDocs, 'index'])->name('index');
    Route::get('/export/{format}', [$apiDocs, 'export'])->name('export');
});

// =========================================================================
//  SUPPORT DESK (platform side) — triage & resolve school tickets.
//  Left under the general `superadmin` group (not root_admin) so restricted
//  group/branch admins can handle their own schools' tickets; SchoolScope on
//  SupportTicket limits what each admin sees.
// =========================================================================
Route::prefix('support')->name('support.')->group(function () {
    $support = \App\Http\Controllers\SuperAdmin\SupportTicketController::class;
    Route::get('/', [$support, 'index'])->name('index');
    Route::get('{ticket}', [$support, 'show'])->name('show');
    Route::post('{ticket}/reply', [$support, 'reply'])->name('reply');
    Route::post('{ticket}/status', [$support, 'status'])->name('status');
    Route::get('{ticket}/attachment/{message}', [$support, 'attachment'])->name('attachment');
});

// =========================================================================
//  CRON MONITORING ROUTES
// =========================================================================
use App\Http\Controllers\SuperAdmin\CronMonitoringController;

Route::prefix('cron')->name('cron.')->group(function () {
    Route::get('/', [CronMonitoringController::class, 'index'])->name('index');
    Route::get('/{log}', [CronMonitoringController::class, 'show'])->name('show');
    Route::post('/run', [CronMonitoringController::class, 'runCommand'])->name('run');
});

// =========================================================================
// 2. PASTE THE MISSING ROUTES HERE
// This block defines the 'superadmin.profile.edit' route that was not found.
// =========================================================================
// demo_block:write — a demo visitor must never change the shared demo
// superadmin's password/email, or every other visitor is locked out.
Route::prefix('profile')->name('profile.')->middleware('demo_block:write')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::post('/update-profile', [ProfileController::class, 'updateProfile'])->name('update-profile');
    Route::post('/update-password', [ProfileController::class, 'updatePassword'])->name('update-password');
});

// Theme Management (demo mode: view yes, change no)
Route::get('/theme', [\App\Http\Controllers\SuperAdmin\ThemeController::class, 'index'])->name('theme.index');
Route::post('/theme/update', [\App\Http\Controllers\SuperAdmin\ThemeController::class, 'update'])->middleware('demo_block')->name('theme.update');

// Template Management
use App\Http\Controllers\SuperAdmin\TemplateController;

// Templates: creating and editing stay enabled in demo mode (harmless to test),
// but DELETING a ready template is blocked (demo_block on destroy only).
// Full-screen Canvas Designer (fabric) — must be declared before the resource so
// `templates/designer` isn't captured by the `templates/{template}` show route.
Route::get('templates/designer', [TemplateController::class, 'designer'])->name('templates.designer');
Route::resource('templates', TemplateController::class)->except(['destroy']);
Route::delete('templates/{template}', [TemplateController::class, 'destroy'])
    ->middleware('demo_block')->name('templates.destroy');

// Card Designer GLOBAL uploads (Phase 4 E6) — superadmin-managed, offered to every school.
use App\Http\Controllers\SuperAdmin\CardAssetController;
Route::get('certificate-assets', [CardAssetController::class, 'index'])->name('certificate-assets.index');
Route::get('certificate-assets/{asset}/data', [CardAssetController::class, 'data'])->name('certificate-assets.data');
Route::post('certificate-assets', [CardAssetController::class, 'store'])->middleware('demo_block:write')->name('certificate-assets.store');
Route::delete('certificate-assets/{asset}', [CardAssetController::class, 'destroy'])->middleware('demo_block:write')->name('certificate-assets.destroy');

// =========================================================================
// KNOWLEDGE BASE MANAGEMENT
// =========================================================================
use App\Http\Controllers\SuperAdmin\KnowledgeBase\CategoryController as KBCategoryController;
use App\Http\Controllers\SuperAdmin\KnowledgeBase\ArticleController as KBArticleController;
use App\Http\Controllers\SuperAdmin\KnowledgeBase\AiSettingsController;

// demo_block:write — Knowledge Base articles/categories are public content:
// browse yes, change no in demo mode (ai-settings keeps its own demo_block).
Route::prefix('knowledge-base')->name('knowledge-base.')->middleware('demo_block:write')->group(function () {
    Route::resource('categories', KBCategoryController::class)->except(['show']);
    Route::post('categories/reorder', [KBCategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('articles', KBArticleController::class);
    Route::get('ai-settings', [AiSettingsController::class, 'index'])->name('ai-settings.index');
    // demo_block: AI settings hold provider API keys — never changeable in demo.
    Route::put('ai-settings', [AiSettingsController::class, 'update'])->middleware('demo_block')->name('ai-settings.update');
});

// =========================================================================
// AI ANALYTICS & USAGE MANAGEMENT
// =========================================================================
use App\Http\Controllers\SuperAdmin\AiAnalyticsController;

// demo_block:write — AI analytics dashboards stay viewable, but changing model
// pricing/config or per-day token limits is blocked in demo mode (crucial AI
// billing/quota state shared across the platform).
Route::prefix('ai-analytics')->name('ai-analytics.')->middleware('demo_block:write')->group(function () {
    // Dashboard
    Route::get('/', [AiAnalyticsController::class, 'index'])->name('index');
    Route::get('/stats', [AiAnalyticsController::class, 'getDashboardStats'])->name('stats');
    Route::get('/daily-trend', [AiAnalyticsController::class, 'getDailyTrend'])->name('daily-trend');
    Route::get('/usage-by-model', [AiAnalyticsController::class, 'getUsageByModel'])->name('usage-by-model');
    Route::get('/usage-by-school', [AiAnalyticsController::class, 'getUsageBySchool'])->name('usage-by-school');
    Route::get('/usage-table', [AiAnalyticsController::class, 'getUsageTable'])->name('usage-table');

    // Model Management
    Route::get('/models', [AiAnalyticsController::class, 'getModels'])->name('models');
    Route::put('/models/{id}', [AiAnalyticsController::class, 'updateModel'])->name('models.update');
    Route::post('/models/{id}/toggle', [AiAnalyticsController::class, 'toggleModel'])->name('models.toggle');

    // Limits Management
    Route::get('/limits', [AiAnalyticsController::class, 'getLimits'])->name('limits');
    Route::post('/limits', [AiAnalyticsController::class, 'saveLimit'])->name('limits.save');
    Route::delete('/limits/{id}', [AiAnalyticsController::class, 'deleteLimit'])->name('limits.delete');

    // Export
    Route::get('/export-csv', [AiAnalyticsController::class, 'exportCsv'])->name('export-csv');
});

// =========================================================================
// BLOG MANAGEMENT
// =========================================================================
use App\Http\Controllers\SuperAdmin\BlogCategoryController;
use App\Http\Controllers\SuperAdmin\BlogPostController;

// demo_block:write — blog posts/categories publish to the public site: browse yes,
// change no in demo mode (no spam posts or edits on the shared demo).
Route::middleware('demo_block:write')->group(function () {
    Route::resource('blog-categories', BlogCategoryController::class)->except(['show']);
    Route::resource('blog-posts', BlogPostController::class);
});

// =========================================================================
// SITEMAP GENERATOR
// =========================================================================
use App\Http\Controllers\SuperAdmin\SitemapController;

// demo_block:write — regenerating/saving the public sitemap is blocked in demo mode.
Route::prefix('sitemap')->name('sitemap.')->middleware('demo_block:write')->group(function () {
    Route::get('/', [SitemapController::class, 'index'])->name('index');
    Route::post('/save-and-generate', [SitemapController::class, 'saveAndGenerate'])->name('save-and-generate');
    Route::post('/generate-now', [SitemapController::class, 'generateNow'])->name('generate-now');
    Route::get('/view-xml', [SitemapController::class, 'viewXml'])->name('view-xml');
});

// =========================================================================
// REPORTING MODULE
// =========================================================================
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/logins', [ReportController::class, 'loginReport'])->name('logins');
    Route::post('/logins/clear', [ReportController::class, 'clearLogins'])->name('logins.clear');
    Route::get('/logins/export', [ReportController::class, 'exportLogins'])->name('logins.export');
    Route::get('/resolve-ip/{ip}', [ReportController::class, 'resolveIp'])->name('resolve-ip');
    
    // Schools Usage Report
    Route::get('/schools', [ReportController::class, 'schoolReport'])->name('schools');
    Route::get('/schools/export', [ReportController::class, 'exportSchools'])->name('schools.export');

    // Fee Collection Report
    Route::get('/fees', [ReportController::class, 'feesReport'])->name('fees');
    Route::get('/fees/export', [ReportController::class, 'exportFees'])->name('fees.export');

    // Attendance Trends Report
    Route::get('/attendance', [ReportController::class, 'attendanceReport'])->name('attendance');
    Route::get('/attendance/export', [ReportController::class, 'exportAttendance'])->name('attendance.export');

    // Engagement Audit Report
    Route::get('/engagement', [ReportController::class, 'engagementReport'])->name('engagement');
    Route::get('/engagement/export', [ReportController::class, 'exportEngagement'])->name('engagement.export');

    // Communications Report
    Route::get('/communications', [ReportController::class, 'communicationsReport'])->name('communications');
    Route::get('/communications/export', [ReportController::class, 'exportCommunications'])->name('communications.export');
});

// =========================================================================
// FACE VECTOR MANAGEMENT
// =========================================================================
use App\Http\Controllers\SuperAdmin\FaceVectorController;

// demo_block:write — index/check-node (GET) browse fine, but generating,
// deleting or re-running face-vector jobs is blocked in demo mode (biometric
// data is crucial platform state).
Route::middleware(['root_admin', 'demo_block:write'])->prefix('face-vectors')->name('face-vectors.')->group(function () {
    Route::get('/', [FaceVectorController::class, 'index'])->name('index');
    Route::post('/store', [FaceVectorController::class, 'storeVector'])->name('store');
    Route::delete('/destroy', [FaceVectorController::class, 'destroy'])->name('destroy');
    Route::get('/check-node', [FaceVectorController::class, 'checkNode'])->name('check-node');
    Route::post('/run-cron', [FaceVectorController::class, 'runCron'])->name('run-cron');
});

// =========================================================================
// NSFW / CONTENT SAFETY  (Phase 1 — platform-wide)
// =========================================================================
use App\Http\Controllers\SuperAdmin\NsfwController;

// GET browsing is fine in demo; toggling, sweeping, scanning, quarantine
// review and deletes are state changes → demo_block:write.
Route::middleware(['root_admin', 'demo_block:write'])->prefix('nsfw')->name('nsfw.')->group(function () {
    Route::get('/', [NsfwController::class, 'index'])->name('index');
    Route::post('/toggle', [NsfwController::class, 'toggle'])->name('toggle');
    Route::post('/sweep', [NsfwController::class, 'sweep'])->name('sweep');
    Route::post('/server-scan', [NsfwController::class, 'serverScan'])->name('server-scan');
    Route::get('/pending', [NsfwController::class, 'pending'])->name('pending');
    Route::post('/verdict', [NsfwController::class, 'verdict'])->name('verdict');
    Route::post('/verdict-error', [NsfwController::class, 'verdictError'])->name('verdict-error');
    Route::get('/image/{scan}', [NsfwController::class, 'image'])->name('image');
    Route::post('/{scan}/restore', [NsfwController::class, 'restore'])->name('restore');
    Route::delete('/{scan}', [NsfwController::class, 'destroy'])->name('destroy');
});

