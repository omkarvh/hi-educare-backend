<?php

use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\Webhook\RazorpayWebhookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReceiptVerificationController;
use App\Http\Controllers\Auth\AppToWebLoginController;
use App\Http\Controllers\Public\AdmissionController;
use App\Http\Controllers\Public\SchoolDirectoryController;
use App\Http\Controllers\Public\PublicResultController;
use App\Http\Controllers\School\Fees\FeeReceiptController;
use App\Http\Controllers\BackupDownloadController;


// In routes/parent.php

// Change the existing route to this new version
Route::get('auth/login-from-app/{encodedToken}', [AppToWebLoginController::class, 'loginFromToken'])->name('auth.login-from-app');

// NSFW scan harness — a bare page that loads the public NSFW model so the
// headless-Chrome scan engine (App\Services\Nsfw\NsfwChromeEngine) can drive it
// over CDP. Exposes NO data (only runs a public model on images fed in via CDP),
// so it is intentionally public — it must be reachable by the local Chrome
// without a session.
Route::view('_nsfw/scan-harness', 'nsfw.harness')->name('nsfw.harness');


// Private media (PII documents) — signed, short-lived, non-symlinked. Only
// App\Support\Media::signedUrl() mints these links; the `signed` middleware
// rejects anything tampered or expired. See config/media.php for what's private.
Route::get('/media/private/{path}', [App\Http\Controllers\MediaController::class, 'private'])
    ->where('path', '.*')
    ->middleware('signed')
    ->name('media.private');

// Contact Form Routes
Route::post('/contact/submit', [App\Http\Controllers\Front\ContactController::class, 'submit'])->name('contact.submit');
Route::get('/contact/refresh-captcha', [App\Http\Controllers\Front\ContactController::class, 'refreshCaptcha'])->name('contact.captcha');

// =========================================================================
// PUBLIC SCHOOL WEBSITE SUB-PAGES (Custom Domain Only)
// =========================================================================
use App\Http\Controllers\Public\SchoolWebsiteController;
use App\Http\Controllers\Public\SchoolWebsiteDispatchController;

// Listing subpages dispatch per-school: builder site if opted in, else legacy.
Route::get('/notices', [SchoolWebsiteDispatchController::class, 'notices'])->name('school.website.notices');
Route::get('/notices/{notice}', [SchoolWebsiteDispatchController::class, 'notice'])
    ->whereNumber('notice')->name('school.website.notice');
Route::get('/events', [SchoolWebsiteDispatchController::class, 'events'])->name('school.website.events');
Route::get('/gallery', [SchoolWebsiteDispatchController::class, 'gallery'])->name('school.website.gallery');
Route::get('/gallery/{album}', [SchoolWebsiteDispatchController::class, 'galleryAlbum'])->name('school.website.gallery.album');
Route::post('/enquiry', [SchoolWebsiteController::class, 'submitEnquiry'])->name('school.website.enquiry');

// Builder-only special pages on the custom domain (mirror the /sw2 preview
// routes). These have dedicated handlers rather than being generic Page records,
// so they need explicit routes ahead of the /{slug} CMS catch-all. On a non-
// builder domain the controller aborts 404 (websiteSchool() is null).
Route::get('/mandatory-disclosure', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'disclosure'])
    ->name('school.website.builder.disclosure');
Route::get('/admission', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'admission'])
    ->name('school.website.builder.admission');

// =========================================================================
// PUBLIC SCHOOL WEBSITE ROUTES (Supports Slug Preview)
// =========================================================================
Route::get('/s/{school_slug}', [SchoolWebsiteController::class, 'showBySlug'])->name('school.website.slug');
Route::get('/s/{school_slug}/notices', [SchoolWebsiteController::class, 'noticesBySlug'])->name('school.website.notices.slug');
Route::get('/s/{school_slug}/events', [SchoolWebsiteController::class, 'eventsBySlug'])->name('school.website.events.slug');
Route::get('/s/{school_slug}/gallery', [SchoolWebsiteController::class, 'galleryBySlug'])->name('school.website.gallery.slug');
Route::get('/s/{school_slug}/gallery/{album}', [SchoolWebsiteController::class, 'galleryAlbumBySlug'])->name('school.website.gallery.album.slug');
Route::post('/s/{school_slug}/enquiry', [SchoolWebsiteController::class, 'submitEnquiryBySlug'])->name('school.website.enquiry.slug');

// -------------------------------------------------------------------------
// NEW section-builder website (website_mode = 'builder') — preview by slug.
// Temporary until the Phase-5 routing cutover replaces the legacy routes.
// -------------------------------------------------------------------------
Route::get('/sw2/{school_slug}', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'showBySlug'])
    ->name('school.website.builder.preview');
Route::get('/sw2/{school_slug}/mandatory-disclosure', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'disclosureBySlug'])
    ->name('school.website.builder.disclosure.slug');
Route::get('/sw2/{school_slug}/admission', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'admissionBySlug'])
    ->name('school.website.builder.admission.slug');
Route::get('/sw2/{school_slug}/notices', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'noticesBySlug'])
    ->name('school.website.builder.notices.slug');
Route::get('/sw2/{school_slug}/notices/{notice}', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'noticeBySlug'])
    ->whereNumber('notice')->name('school.website.builder.notice.slug');
Route::get('/sw2/{school_slug}/events', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'eventsBySlug'])
    ->name('school.website.builder.events.slug');
Route::get('/sw2/{school_slug}/gallery', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'galleryBySlug'])
    ->name('school.website.builder.gallery.slug');
Route::get('/sw2/{school_slug}/gallery/{album}', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'galleryAlbumBySlug'])
    ->whereNumber('album')->name('school.website.builder.gallery.album.slug');
// Generic page preview — registered LAST so /admission & /mandatory-disclosure win.
Route::get('/sw2/{school_slug}/{page_slug}', [\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class, 'pageBySlug'])
    ->name('school.website.builder.page.slug');

// =========================================================================
// PUBLIC RESULT PORTAL (school-scoped — slug form + custom-domain form)
// =========================================================================
// Slug form (embed / our landing): /s/{school_slug}/results
Route::get('/s/{school_slug}/results', [PublicResultController::class, 'landing'])->name('public.results.slug');
Route::post('/s/{school_slug}/results/lookup', [PublicResultController::class, 'lookup'])->middleware('throttle:20,1')->name('public.results.lookup.slug');
Route::get('/s/{school_slug}/results/{exam}/summary', [PublicResultController::class, 'summary'])->name('public.results.summary.slug');
// Custom-domain form (school's own website): /results
Route::get('/results', [PublicResultController::class, 'landing'])->name('public.results');
Route::post('/results/lookup', [PublicResultController::class, 'lookup'])->middleware('throttle:20,1')->name('public.results.lookup');
Route::get('/results/{exam}/summary', [PublicResultController::class, 'summary'])->name('public.results.summary');

// Public (no-login) survey responding for external audiences (P3). Token-resolved,
// rate-limited. /sv/ avoids the /s/{school_slug} website namespace above.
Route::get('/sv/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'show'])->name('public.survey.show');
Route::post('/sv/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'submit'])->middleware('throttle:20,1')->name('public.survey.submit');
Route::get('/sv/{token}/done', [\App\Http\Controllers\Public\SurveyController::class, 'done'])->name('public.survey.done');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', RedirectController::class)->middleware(['auth', 'verified'])->name('dashboard');
Route::post('/stop-impersonation', [App\Http\Controllers\SuperAdmin\SchoolController::class, 'stopImpersonation'])->name('stop-impersonation');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Unified Webhook Route for all gateways (Mpesa, Cashfree, PayU, Stripe)
Route::post('/school/webhooks/{provider}', [\App\Http\Controllers\Webhook\WebhookController::class, 'handle'])->name('webhooks.handle');

// Razorpay Webhook Route (Legacy/Specific)
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle'])->name('webhooks.razorpay');

// SMS delivery-report (DLR) webhooks — some providers call back via GET,
// others POST JSON/form. Token-guarded inside the controller.
Route::match(['get', 'post'], '/webhooks/sms/{provider}', [\App\Http\Controllers\Webhook\SmsDlrController::class, 'handle'])->name('webhooks.sms-dlr');

// =========================================================================
// NEW: Public Fee Receipt Verification Route
// =========================================================================
Route::get('/verify/receipt/{receipt_no}', [ReceiptVerificationController::class, 'verify'])
    ->name('receipt.verify');

// Public admit card verification — the target of the QR printed on the card.
// `signed` is load-bearing: it makes the link unguessable and its student/exam
// pair tamper-proof. Never relax it to a plain route.
Route::get('/verify/admit-card/{student}/{exam}', [\App\Http\Controllers\Public\AdmitCardVerificationController::class, 'verify'])
    ->name('admit-card.verify')
    ->middleware('signed');

// Email Broadcast Tracking
Route::get('/broadcast/track/{broadcast}/{user}', [\App\Http\Controllers\Public\BroadcastTrackingController::class, 'trackOpen'])
    ->name('broadcast.track.open');

Route::get('/run-storage-link', function () {
    // Optional: Add a check for a secret key or environment variable for added security
    // if (request('secret') !== env('STORAGE_LINK_SECRET')) {
    //     abort(403, 'Unauthorized action.');
    // }

    Artisan::call('storage:link');
    return 'Storage link created successfully!';
});


// Secure Backup Download Route — only reachable via a valid temporary signed URL.
// demo_block: even a signed link must not hand out data dumps from a public demo.
Route::get('/backups/download/{school_id}/{filename}', [BackupDownloadController::class, 'download'])
    ->middleware(['signed', 'demo_block'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('backups.download');


// App Distribution — download the active APK/EXE release. No 'auth' middleware
// because parents authenticate on the portal guard, not web; the controller
// checks every guard and the per-app audience settings itself.
Route::get('/downloads/apps/{appKey}/{platform}', [\App\Http\Controllers\AppDownloadController::class, 'download'])
    ->where('appKey', '[a-z_]+')
    ->where('platform', 'android_apk|windows_exe')
    ->name('downloads.app');

// QR variant — a phone scanning the drawer's QR has no panel session, so a
// temporary signature is the authorization instead (links expire in hours).
Route::get('/downloads/apps-qr/{appKey}/{platform}', [\App\Http\Controllers\AppDownloadController::class, 'downloadSigned'])
    ->middleware('signed')
    ->where('appKey', '[a-z_]+')
    ->where('platform', 'android_apk|windows_exe')
    ->name('downloads.app.qr');

// "Get the Apps" drawer content (AJAX partial, lazy-loaded on first open).
Route::get('/get-apps/drawer', [\App\Http\Controllers\AppDownloadController::class, 'drawer'])
    ->name('get-apps.drawer');


// Public Admission Form Routes
Route::get('/apply/{slug}', [AdmissionController::class, 'show'])->name('public.admission.show');
Route::post('/apply/{slug}', [AdmissionController::class, 'store'])->name('public.admission.store');
// Applicant self-service status page (no login).
Route::get('/apply/{slug}/status', [AdmissionController::class, 'statusForm'])->name('public.admission.status');
Route::post('/apply/{slug}/status', [AdmissionController::class, 'statusLookup'])->name('public.admission.status.lookup');
// Applicant self-fill: finish the admission application + upload documents,
// identified by application no. + the mobile number applied with. Throttled —
// it is unauthenticated, it WRITES, and that pair is guessable given attempts.
Route::get('/apply/{slug}/complete', [\App\Http\Controllers\Public\ApplicationCompletionController::class, 'form'])
    ->name('public.admission.complete');
Route::post('/apply/{slug}/complete', [\App\Http\Controllers\Public\ApplicationCompletionController::class, 'open'])
    ->middleware('throttle:10,1')->name('public.admission.complete.open');
Route::post('/apply/{slug}/complete/save', [\App\Http\Controllers\Public\ApplicationCompletionController::class, 'save'])
    ->middleware('throttle:20,1')->name('public.admission.complete.save');
// Online admission-fee payment (gateway checkout + server-side verification).
Route::get('/apply/{slug}/pay/{enquiry}', [AdmissionController::class, 'pay'])->name('public.admission.pay');
Route::post('/apply/{slug}/pay/{enquiry}/verify', [AdmissionController::class, 'verifyOnlinePayment'])->name('public.admission.pay.verify');

// NEW ROUTES
Route::get('/admission/success/{id}', [AdmissionController::class, 'success'])->name('public.admission.success');
Route::get('/admission/download/{id}', [AdmissionController::class, 'downloadPdf'])->name('public.admission.download');

// Public School Directory
Route::get('/schools', [SchoolDirectoryController::class, 'index'])->name('public.schools.index');


// ========================================================================
// === SIMPLE CRON JOB / SCHEDULER TRIGGER ROUTE ===
// ========================================================================
// This URL is long and random to act as its own "password".
Route::get('/run-scheduler-jobs-8a7b3c9d1e5f', function () {
    try {
        Artisan::call('schedule:run');
        $output = Artisan::output();
        \Illuminate\Support\Facades\Log::info("Scheduler run via URL: " . $output);
        return "Scheduler executed: " . now();
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error("Scheduler run via URL failed: " . $e->getMessage());
        return response("An error occurred.", 500);
    }
});


// Public/Signed route for parents
Route::get('/public/receipt/{feeDeposit}', [FeeReceiptController::class, 'show'])
    ->name('public.fees.receipt')
    ->middleware('signed');


require __DIR__ . '/auth.php';

// =========================================================================
// DEMO MODE QUICK LOGIN ROUTES
// =========================================================================
if (config('app.demo_mode')) {
    Route::get('/demo-login/{role}', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'demoLogin'])->name('demo.login.role');
}

// =========================================================================
// BLOG ROUTES (Public)
// =========================================================================
use App\Http\Controllers\Public\BlogController;

Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');
    Route::get('/feed', [BlogController::class, 'feed'])->name('feed');
    Route::get('/category/{slug}', [BlogController::class, 'category'])->name('category');
    Route::get('/{slug}', [BlogController::class, 'show'])->name('show');
});

// =========================================================================
// SITEMAP & ROBOTS.TXT (Public)
// =========================================================================
use App\Http\Controllers\SuperAdmin\SitemapController;

Route::get('/sitemap.xml', [SitemapController::class, 'serveSitemap'])->name('sitemap.xml');
Route::get('/robots.txt', [SitemapController::class, 'serveRobots'])->name('robots.txt');

// =========================================================================
// PUBLIC OAUTH CALLBACK — Meta (Facebook/Instagram)
// =========================================================================
Route::get('/auth/social-media/callback', [\App\Http\Controllers\School\SettingController::class, 'socialMediaCallback'])
    ->name('social-media.callback');

// =========================================================================
// CATCH-ALL ROUTE FOR CUSTOM CMS PAGES
// =========================================================================
// This must be the very last route to avoid conflicts with defined routes
use App\Http\Controllers\Public\PageController;

Route::get('/{slug}', [PageController::class, 'show'])->name('pages.show');
// Debug Route

Route::prefix('school/subscription')->name('school.subscription.')->middleware(['auth'])->group(function () {
    Route::post('/upload-proof', [\App\Http\Controllers\School\SubscriptionController::class, 'uploadProof'])->name('upload_proof');
});
