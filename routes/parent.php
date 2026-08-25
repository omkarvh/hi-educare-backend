<?php

// routes/parent.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Parent\Auth\LoginController; // Used for parent logout route only
use App\Http\Controllers\Parent\DashboardController;
use App\Http\Controllers\Parent\SwitchChildController;
use App\Http\Controllers\Parent\FeeController;
use App\Http\Controllers\Parent\AttendanceController;
use App\Http\Controllers\Parent\ExamController;
use App\Http\Controllers\Parent\CalendarController;
use App\Http\Controllers\Parent\DocumentController;
use App\Http\Controllers\Parent\TimetableController;
use App\Http\Controllers\Parent\NoticeController;
use App\Http\Controllers\Parent\StudyCenterController;
use App\Http\Controllers\Parent\TransportController;
use App\Http\Controllers\Parent\LibraryController;
use App\Http\Controllers\Parent\HostelController;
use App\Http\Controllers\Parent\OnlineExamController;
use App\Http\Controllers\Parent\ProfileController;
use App\Http\Controllers\Parent\KnowledgeBaseController;
use App\Http\Controllers\Parent\ChatbotController;
use App\Http\Controllers\Parent\CommunicationHistoryController;
use App\Http\Controllers\Parent\GalleryController;
use App\Http\Controllers\Parent\SchoolVisitController;


/*
|--------------------------------------------------------------------------
| Parent, Student & Portal Routes (Simplified)
|--------------------------------------------------------------------------
*/

// --- DEPRECATED: Redirect old parent login URLs to the central login ---
// The central login at /login handles all user types (admin, teacher, parent, student).
// These routes are kept only as redirects so existing bookmarks/links don't break.
Route::get('parent/login', function () {
    return redirect()->route('login');
})->name('parent.login');
Route::post('parent/login', function () {
    return redirect()->route('login');
})->name('parent.login.submit');

// In-app checkout bridge — opened inside the parent APP's branded webview via a
// signed, short-lived, order-scoped URL. No parent_auth session: the signature
// (minted only after sanctum auth in the API create-order) is the capability.
// Renders the redirect / form-POST gateway checkout; the gateway then returns
// to parent.fees.success, which the app's webview detects.
Route::get('parent/fees/app-checkout', [FeeController::class, 'appCheckout'])
    ->name('parent.fees.app-checkout')
    ->middleware('signed');

// Public payment RETURN pages the app's checkout webview detects. They must be
// public (no parent_auth) so the webview never bounces to the web login when a
// gateway redirects back. 'success' is also the return target every redirect
// gateway builds via route('parent.fees.success'); the web flow (with a parent
// session) uses it too — harmless as a public success view.
Route::get('parent/fees/payment-success', [FeeController::class, 'paymentSuccess'])->name('parent.fees.success');
Route::get('parent/fees/payment-cancel', [FeeController::class, 'paymentCancel'])->name('parent.fees.cancel');


// --- PROTECTED DASHBOARD & PORTAL ROUTES ---
// The middleware 'parent_auth' is a good name, as it checks for an active student session.
Route::middleware(['parent_auth'])->prefix('parent')->name('parent.')->group(function () {

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('switch-child/{studentId}', [SwitchChildController::class, 'switch'])->name('switch-child');

    // Fees
    Route::get('fees', [FeeController::class, 'index'])->name('fees.index');


    // Fallback for Refreshing POST page
    Route::get('fees/create-order', function () {
        return redirect()->route('parent.fees.index')->with('error', 'Please initiate payment from the invoice list.');
    });

    Route::post('fees/create-order', [FeeController::class, 'createOrder'])->name('fees.create-order');

    // ✅ NEW: Dedicated GET route for UPI Checkout (Fixes the refresh/back error)
    Route::get('fees/checkout/upi/{order_id}', [FeeController::class, 'showUpiCheckout'])->name('fees.checkout.upi');


    // (fees/payment-success is now a PUBLIC route above so the app webview
    //  never bounces to login on gateway return.)
    Route::get('fees/history', [FeeController::class, 'paymentHistory'])->name('fees.history');
    Route::post('fees/mpesa-status', [FeeController::class, 'mpesaStatus'])->name('fees.mpesa-status');
    Route::post('fees/verify-payment', [FeeController::class, 'verifyPayment'])->name('fees.verify-payment');

    Route::post('fees/upload-proof', [FeeController::class, 'uploadProof'])
        ->name('fees.upload-proof');

    // Payment Gateway Callback Routes (PayU & Cashfree redirect back here)
    Route::any('fees/payment/payu/callback', [FeeController::class, 'payuCallback'])->name('fees.payment.payu.callback');
    Route::any('fees/payment/cashfree/callback', [FeeController::class, 'cashfreeCallback'])->name('fees.payment.cashfree.callback');

    // Academics
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('exams/admit-card/{exam}', [ExamController::class, 'downloadAdmitCard'])->name('exams.admit-card');
    Route::get('exams/{setup}', [ExamController::class, 'showReportCard'])->name('exams.show');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('timetable', [TimetableController::class, 'index'])->name('timetable.index');

    // Parent–Teacher Meetings
    Route::prefix('ptm')->name('ptm.')->middleware('module:ptm')->group(function () {
        Route::get('/', [\App\Http\Controllers\Parent\PtmController::class, 'index'])->name('index');
        Route::get('/{meeting}', [\App\Http\Controllers\Parent\PtmController::class, 'show'])->name('show');
        Route::post('/{meeting}/feedback', [\App\Http\Controllers\Parent\PtmController::class, 'storeFeedback'])->name('feedback');
    });

    // Digital Evaluation (OSM) — published evaluated copies for the active child.
    Route::prefix('osm')->name('osm.')->middleware('module:digital_evaluation')->group(function () {
        Route::get('/', [\App\Http\Controllers\Parent\OsmController::class, 'index'])->name('index');
        Route::get('/{answerSheet}', [\App\Http\Controllers\Parent\OsmController::class, 'show'])->name('show');
        Route::get('/{answerSheet}/evaluated-pdf', [\App\Http\Controllers\Parent\OsmController::class, 'evaluatedPdf'])->name('evaluated-pdf');
    });

    // Other
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('notices', [NoticeController::class, 'index'])->name('notices.index');

    // Study Center (syllabus, materials, live classes, classwork)
    Route::middleware('module:study_center')->group(function () {
        Route::get('study-center', [StudyCenterController::class, 'index'])->name('study-center.index');
        Route::get('live-classes', [StudyCenterController::class, 'liveClasses'])->name('study-center.live-classes');
        Route::get('live-classes/events', [StudyCenterController::class, 'calendarEvents'])->name('study-center.live-classes.events');
        Route::get('live-classes/{liveClass}/room', [StudyCenterController::class, 'room'])->name('study-center.live-classes.room');
        Route::post('live-classes/{liveClass}/attendance/join', [StudyCenterController::class, 'recordJoin'])->name('study-center.live-classes.attendance.join');
        Route::post('live-classes/{liveClass}/attendance/leave', [StudyCenterController::class, 'recordLeave'])->name('study-center.live-classes.attendance.leave');
        Route::get('classwork', [StudyCenterController::class, 'classwork'])->name('study-center.classwork');
    });

    // Homework (separate module from study_center)
    Route::middleware('module:homework')->group(function () {
        Route::get('homework', [StudyCenterController::class, 'homework'])->name('homework.index');
        Route::post('homework/{homework}/submit', [StudyCenterController::class, 'submitHomework'])->name('homework.submit');
    });
    // Transport
    Route::middleware('module:transport')->group(function () {
        Route::get('transport', [TransportController::class, 'index'])->name('transport.index');
        Route::get('transport/location/{vehicleId}', [TransportController::class, 'getLatestLocation'])->name('transport.location');
    });

    // Library
    Route::middleware('module:library')->group(function () {
        Route::get('library', [LibraryController::class, 'index'])->name('library.index');
        Route::get('library/{id}', [LibraryController::class, 'show'])->name('library.show');
        Route::post('library/{id}/request', [LibraryController::class, 'requestBook'])->name('library.request');
        Route::post('library/{id}/rate', [LibraryController::class, 'rateBook'])->name('library.rate');
    });

    // Hostel
    Route::get('hostel', [HostelController::class, 'index'])->name('hostel.index')->middleware('module:hostel');

    Route::prefix('online-exam')->name('online-exam.')->middleware('module:online_exam')->group(function () {
        Route::get('/', [OnlineExamController::class, 'index'])->name('index');
        Route::get('/take/{exam}', [OnlineExamController::class, 'show'])->name('show');
        // Autosave. The web player had none — only the mobile API did — so a
        // refresh or a dropped connection mid-exam lost every answer.
        Route::post('/save-answer/{exam}', [OnlineExamController::class, 'saveAnswer'])->name('save-answer');
        Route::post('/submit/{exam}', [OnlineExamController::class, 'store'])->name('store');
        Route::get('/result/{attempt}', [OnlineExamController::class, 'result'])->name('result');
        Route::get('/mastery', [OnlineExamController::class, 'mastery'])->name('mastery');
        // Builds (or resumes) an ad-hoc weak-topic set and drops the student
        // straight into the player — there is no set to browse to first.
        Route::post('/practise', [OnlineExamController::class, 'practise'])->name('practise');
    });

    // =========================================================================
    // Health Records
    Route::get('health', [\App\Http\Controllers\Parent\StudentHealthController::class, 'index'])->name('health.index')->middleware('module:health_records');

    // =========================================================================
    // Image Gallery
    Route::prefix('gallery')->name('gallery.')->group(function () {
        Route::get('/', [GalleryController::class, 'index'])->name('index');
        Route::get('/{id}', [GalleryController::class, 'show'])->name('show');
    });

    // =========================================================================
    // School Visits
    Route::prefix('visits')->name('visits.')->group(function () {
        Route::get('/', [SchoolVisitController::class, 'index'])->name('index');
        Route::get('/create', [SchoolVisitController::class, 'create'])->name('create');
        Route::post('/', [SchoolVisitController::class, 'store'])->name('store');
    });

    // =========================================================================
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('profile/update-password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');

    // Knowledge Base
    Route::prefix('knowledge-base')->name('knowledge-base.')->middleware('module:knowledge_base')->group(function () {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');
        Route::get('/articles/{article}', [KnowledgeBaseController::class, 'show'])->name('show');
        Route::post('/articles/{article}/feedback', [KnowledgeBaseController::class, 'feedback'])->name('feedback');
    });

    // Communication History
    Route::prefix('communication')->name('communication.')->group(function () {
        Route::get('sms', [CommunicationHistoryController::class, 'sms'])->name('sms');
        Route::get('email', [CommunicationHistoryController::class, 'email'])->name('email');
        Route::get('whatsapp', [CommunicationHistoryController::class, 'whatsapp'])->name('whatsapp');
    });

    // AI Chatbot
    Route::prefix('chatbot')->name('chatbot.')->middleware('module:ai_assistant')->group(function () {
        Route::get('/', [ChatbotController::class, 'index'])->name('index');
        Route::post('/send', [ChatbotController::class, 'sendMessage'])->name('send');
        Route::get('/{conversation}/history', [ChatbotController::class, 'getHistory'])->name('history');
        Route::post('/feedback', [ChatbotController::class, 'feedback'])->name('feedback');
        Route::post('/new', [ChatbotController::class, 'newConversation'])->name('new');
        Route::get('/my-usage', [ChatbotController::class, 'getMyUsage'])->name('my-usage');
        Route::get('/available-models', [ChatbotController::class, 'getAvailableModels'])->name('available-models');
    });
});
