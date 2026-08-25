<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OtpLoginController;
use App\Http\Controllers\Api\V1\FaceAuthController;
use App\Http\Controllers\Api\V1\Parent\TransportController;
use App\Http\Controllers\Api\V1\Parent\StudyCenterController;
use App\Http\Controllers\Api\V1\Parent\OnlineExamController;
//use App\Http\Controllers\Api\V1\Staff\ExamMarksController;

/*
|--------------------------------------------------------------------------
| API V1 Routes
|--------------------------------------------------------------------------
*/

// Public branding for the mobile apps (white-label). Pre-login → platform brand;
// optional ?school_id= → resolved per-school brand. Always 200 (or 304). PUBLIC.
Route::get('/branding', [\App\Http\Controllers\Api\V1\BrandingController::class, 'index']);

// Public version-check for the apps (App Distribution Phase 4). Like
// /branding: called on startup, pre-login. ?app=parent&current=3.0.0
Route::get('/app-info', [\App\Http\Controllers\Api\V1\AppInfoController::class, 'show']);

// Public route for logging in - REMAINS PUBLIC
// throttle:auth-login — credential guessing surface (see AppServiceProvider).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

// Demo "Quick Access" one-tap login for the apps. /config is always public and
// reports whether demo mode is on; /login is hard-gated (404 when demo is off).
Route::get('/demo/config', [\App\Http\Controllers\Api\V1\DemoAuthController::class, 'config']);
Route::post('/demo/login', [\App\Http\Controllers\Api\V1\DemoAuthController::class, 'login'])->middleware('throttle:auth-login');

// Passwordless OTP Login (Public)
// The two *send* routes are throttled harder: each one dispatches a real SMS/WhatsApp.
Route::post('/otp-login/request', [OtpLoginController::class, 'requestOtp'])->middleware('throttle:auth-otp-send');
Route::post('/otp-login/verify', [OtpLoginController::class, 'verifyOtp'])->middleware('throttle:auth-login');
Route::post('/otp-login/resend', [OtpLoginController::class, 'resendOtp'])->middleware('throttle:auth-otp-send');
Route::get('/otp-login/check', [OtpLoginController::class, 'checkAvailability']);

// Face Login (Public)
Route::post('/face/login', [FaceAuthController::class, 'login'])->middleware('throttle:auth-login');
Route::get('/face/check', [FaceAuthController::class, 'checkAvailability']);
Route::get('/face/schools', [FaceAuthController::class, 'schools']);

// Routes that require authentication
Route::middleware('auth:sanctum')->group(function () {

    // Route for logging out
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Face Login — Enrollment & Management (Authenticated)
    Route::post('/face/enroll', [FaceAuthController::class, 'enroll']);
    Route::get('/face/status', [FaceAuthController::class, 'status']);
    Route::delete('/face/unenroll', [FaceAuthController::class, 'unenroll']);

    // A test route to get authenticated user's info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // FCM Device Token endpoints
    Route::post('/fcm/token', [\App\Http\Controllers\Api\V1\FcmTokenController::class, 'store']);
    Route::post('/fcm/token/remove', [\App\Http\Controllers\Api\V1\FcmTokenController::class, 'destroy']);

    // --- Student–Teacher Chat (shared by staff + parent apps; the caller's
    //     role decides which side of a thread they are). /config is NOT
    //     module-gated so the apps can cleanly hide the chat entry point.
    Route::prefix('chat')->group(function () {
        Route::get('/config', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'config']);

        Route::middleware('module:chat')->group(function () {
            Route::get('/contacts', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'contacts']);
            Route::get('/threads', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'threads']);
            Route::post('/threads', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'storeThread']);
            Route::get('/threads/{thread}/messages', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'messages']);
            Route::post('/threads/{thread}/messages', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'storeMessage'])->middleware('throttle:60,1');
            Route::post('/threads/{thread}/read', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'markRead']);
            Route::post('/messages/{message}/unsend', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'unsend']);
            Route::post('/messages/{message}/report', [\App\Http\Controllers\Api\V1\Chat\ChatController::class, 'report']);
        });
    });

    // --- Parent & Student App Routes ---
    // ✅ FIX: Added middleware to protect all parent/student routes
    Route::prefix('parent')->name('parent.')->middleware('role.parent')->group(function () {
        Route::get('/children', [\App\Http\Controllers\Api\V1\Parent\ChildrenController::class, 'index']);
        Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Parent\DashboardController::class, 'index']);
        // Home "Today" tab: needs-you / today / new-this-week in one call. Deliberately
        // NOT module-gated — it aggregates across modules and drops the bands the
        // school does not have, rather than 403-ing the whole screen.
        Route::get('/today', [\App\Http\Controllers\Api\V1\Parent\TodayController::class, 'index']);

        // Home personalisation that outlives the device (P4). Pinned shortcuts only;
        // Recently-used stays local in the app.
        Route::put('/preferences', [\App\Http\Controllers\Api\V1\Parent\PreferenceController::class, 'update']);

        // Module-gated: Homework
        Route::middleware('module:homework')->group(function () {
            Route::get('/homework', [App\Http\Controllers\Api\V1\Parent\HomeworkController::class, 'index']);
            Route::post('/homework/{homework}/submit', [App\Http\Controllers\Api\V1\Parent\HomeworkController::class, 'submit']);
        });

        Route::get('/fees', [App\Http\Controllers\Api\V1\Parent\FeeController::class, 'index']);
        Route::post('/fees/create-order', [\App\Http\Controllers\Api\V1\Parent\FeeController::class, 'createOrder']);
        Route::post('/fees/mpesa-status', [\App\Http\Controllers\Api\V1\Parent\FeeController::class, 'mpesaStatus']);
        Route::post('/fees/payment-status', [\App\Http\Controllers\Api\V1\Parent\FeeController::class, 'paymentStatus']);
        Route::post('/fees/verify-payment', [\App\Http\Controllers\Api\V1\Parent\FeeController::class, 'verifyPayment']);
        Route::get('/fees/history', [App\Http\Controllers\Api\V1\Parent\FeeController::class, 'history']);

        Route::post('/fees/upload-proof', [App\Http\Controllers\Api\V1\Parent\FeeController::class, 'uploadProof']);
        Route::get('/fees/receipt/{feeDeposit}/pdf', [App\Http\Controllers\Api\V1\Parent\FeeController::class, 'downloadReceipt']);

        Route::get('/attendance', [App\Http\Controllers\Api\V1\Parent\AttendanceController::class, 'index']);

        // Inside the /parent prefix group
        Route::get('/exams', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'index']);
        // Published exam datesheet (T2.2). No ordering hazard against the
        // admit-card routes below: those need the literal `admit-card` in the
        // second segment, these need the literal `datesheet` in the third.
        Route::get('/exams/{exam}/datesheet', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'getDatesheet']);
        Route::get('/exams/{exam}/datesheet/pdf', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'downloadDatesheetPdf']);
        Route::get('/exams/admit-card/{exam}', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'getAdmitCardData']);
        Route::get('/exams/admit-card/{exam}/pdf', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'downloadAdmitCardPdf']);
        Route::get('/exams/report-card/{setup}', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'showReportCard']);
        Route::get('/exams/report-card/{setup}/pdf', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'downloadReportCardPdf']);
        Route::get('/exams/uploaded-marksheet/{marksheet}', [App\Http\Controllers\Api\V1\Parent\ExamController::class, 'showUploadedMarksheet']);

        Route::get('/timetable', [App\Http\Controllers\Api\V1\Parent\TimetableController::class, 'index']);

        Route::get('/notices', [App\Http\Controllers\Api\V1\Parent\NoticeController::class, 'index']);
        Route::get('/notices/popup', [App\Http\Controllers\Api\V1\Parent\NoticeController::class, 'popup']);
        Route::get('/events', [App\Http\Controllers\Api\V1\Parent\EventController::class, 'index']);

        // Module-gated: Surveys & Feedback (respondent side — invitation-owned, user-centric)
        Route::middleware('module:survey')->group(function () {
            Route::get('/surveys', [App\Http\Controllers\Api\V1\Parent\SurveyController::class, 'index']);
            Route::get('/surveys/popup', [App\Http\Controllers\Api\V1\Parent\SurveyController::class, 'popup']);
            Route::get('/surveys/{token}', [App\Http\Controllers\Api\V1\Parent\SurveyController::class, 'show']);
            Route::post('/surveys/{token}/respond', [App\Http\Controllers\Api\V1\Parent\SurveyController::class, 'respond']);
        });

        // In-app Notification Center (database notifications — not module-gated)
        Route::get('/notifications', [App\Http\Controllers\Api\V1\Parent\NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [App\Http\Controllers\Api\V1\Parent\NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [App\Http\Controllers\Api\V1\Parent\NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [App\Http\Controllers\Api\V1\Parent\NotificationController::class, 'markAllRead']);

        Route::get('/profile', [App\Http\Controllers\Api\V1\Parent\ProfileController::class, 'show']);
        Route::get('/communication-history', [\App\Http\Controllers\Api\V1\Parent\CommunicationHistoryController::class, 'index']);
        Route::get('/visits', [\App\Http\Controllers\Api\V1\Parent\SchoolVisitController::class, 'index']);
        Route::post('/visits', [\App\Http\Controllers\Api\V1\Parent\SchoolVisitController::class, 'store']);
        Route::get('/gallery', [\App\Http\Controllers\Api\V1\Parent\GalleryController::class, 'index']);
        Route::get('/gallery/{id}', [\App\Http\Controllers\Api\V1\Parent\GalleryController::class, 'show']);

        // Module-gated: Health Records
        Route::get('/health', [\App\Http\Controllers\Api\V1\Parent\HealthController::class, 'index'])->middleware('module:health_records');

        // Module-gated: Library
        Route::middleware('module:library')->group(function () {
            Route::get('/library', [\App\Http\Controllers\Api\V1\Parent\LibraryController::class, 'index']);
            Route::post('/library/request', [\App\Http\Controllers\Api\V1\Parent\LibraryController::class, 'requestBook']);
        });

        // Module-gated: Transport
        Route::middleware('module:transport')->group(function () {
            Route::get('/transport', [TransportController::class, 'index']);
            Route::get('/transport/location/{vehicleId}', [TransportController::class, 'getLatestLocation']);
        });

        // Module-gated: Study Center
        Route::middleware('module:study_center')->group(function () {
            Route::get('/study-center/syllabus', [StudyCenterController::class, 'getSyllabus']);
            Route::get('/study-center/materials', [StudyCenterController::class, 'getStudyMaterials']);
            Route::get('/study-center/material/{materialId}/download', [StudyCenterController::class, 'downloadStudyMaterial']);
            Route::get('/study-center/classwork', [\App\Http\Controllers\Api\V1\Parent\ClassworkController::class, 'index']);
            Route::get('/study-center/live-classes', [\App\Http\Controllers\Api\V1\Parent\LiveClassController::class, 'index']);
        });

        // Module-gated: Online Exams
        Route::middleware('module:online_exam')->group(function () {
            Route::get('/online-exams', [OnlineExamController::class, 'index']);
            // Before the /{exam} routes so the literal segment always wins.
            Route::get('/online-exams/mastery', [OnlineExamController::class, 'mastery']);
            Route::post('/online-exams/practise', [OnlineExamController::class, 'practise']);
            Route::get('/online-exams/start/{exam}', [OnlineExamController::class, 'startOrShowExam']);
            Route::post('/online-exams/submit/{exam}', [OnlineExamController::class, 'submitExam']);
            Route::get('/online-exams/result/{attempt}', [OnlineExamController::class, 'showResult']);
            Route::post('/online-exams/save-answer', [OnlineExamController::class, 'saveAnswer']);
        });

        // Module-gated: Lesson Planner (read-only "what's being taught" + coverage)
        Route::middleware('module:lesson_plan')->group(function () {
            Route::get('/lesson-plans', [\App\Http\Controllers\Api\V1\Parent\LessonPlanController::class, 'index']);
        });

        // Module-gated: Digital Evaluation (OSM) — offline-exam results
        Route::middleware('module:digital_evaluation')->group(function () {
            Route::get('/osm', [\App\Http\Controllers\Api\V1\Parent\OsmController::class, 'index']);
            Route::get('/osm/{answerSheet}/pdf', [\App\Http\Controllers\Api\V1\Parent\OsmController::class, 'downloadPdf']);
        });

        // Module-gated: CCTV live view of the child's own classroom camera.
        //
        // Access is decided entirely by CctvAccessService — school master switch,
        // per-camera opt-in, class match, policy consent, and permitted hours,
        // all five. The routes carry no permission middleware because a parent
        // holds no Spatie permissions; the service is the gate, and `/consent`
        // must stay reachable precisely when viewing is not yet allowed.
        // Literal-prefixed paths first, so "sessions"/"consent" can never be
        // read as a camera id.
        Route::middleware('module:cctv')->prefix('cctv')->group(function () {
            Route::get('/cameras', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'index']);
            Route::post('/consent', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'consent']);
            Route::post('/sessions/{viewLogId}/heartbeat', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'heartbeat']);
            Route::post('/sessions/{viewLogId}/close', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'close']);
            Route::get('/{id}/watch', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'watch']);
            Route::post('/{id}/renew', [\App\Http\Controllers\Api\V1\Parent\CctvController::class, 'renew']);
        });

        // Module-gated: Parent–Teacher Meetings (PTM)
        Route::middleware('module:ptm')->group(function () {
            Route::get('/ptm', [\App\Http\Controllers\Api\V1\Parent\PtmController::class, 'index']);
            Route::get('/ptm/{meeting}', [\App\Http\Controllers\Api\V1\Parent\PtmController::class, 'show']);
            Route::post('/ptm/{meeting}/feedback', [\App\Http\Controllers\Api\V1\Parent\PtmController::class, 'storeFeedback']);
        });

        // Module-gated: Continuous Assessment (published results, read-only)
        Route::middleware('module:assessment')->group(function () {
            Route::get('/assessments', [\App\Http\Controllers\Api\V1\Parent\AssessmentController::class, 'index']);
        });

        // Module-gated: Knowledge Base
        Route::prefix('knowledge-base')->name('kb.')->middleware('module:knowledge_base')->group(function () {
            Route::get('/categories', [\App\Http\Controllers\Api\V1\Parent\KnowledgeBaseController::class, 'categories'])->name('categories');
            Route::get('/articles', [\App\Http\Controllers\Api\V1\Parent\KnowledgeBaseController::class, 'articles'])->name('articles');
            Route::get('/articles/{article}', [\App\Http\Controllers\Api\V1\Parent\KnowledgeBaseController::class, 'show'])->name('articles.show');
            Route::post('/articles/{article}/feedback', [\App\Http\Controllers\Api\V1\Parent\KnowledgeBaseController::class, 'feedback'])->name('articles.feedback');
        });

        // Module-gated: CBC
        Route::middleware('module:cbc')->group(function () {
            Route::get('/cbc/assessments', [\App\Http\Controllers\Api\V1\Parent\CbcController::class, 'index']);
            Route::get('/cbc/report-card/pdf', [\App\Http\Controllers\Api\V1\Parent\CbcController::class, 'downloadReport']);
        });

        // Module-gated: AI Chatbot
        Route::middleware('module:ai_assistant')->group(function () {
            Route::post('/chatbot/send', [\App\Http\Controllers\Api\Parent\ApiChatbotController::class, 'send']);
            Route::post('/chatbot/history', [\App\Http\Controllers\Api\Parent\ApiChatbotController::class, 'history']);
            Route::get('/chatbot/conversations', [\App\Http\Controllers\Api\Parent\ApiChatbotController::class, 'list']);
            Route::get('/chatbot/config', [\App\Http\Controllers\Api\Parent\ApiChatbotController::class, 'config']);
        });
    });

    // --- Staff App Routes ---
    // ✅ FIX: Added middleware to protect all staff routes
    Route::prefix('staff')->name('staff.')->middleware('role.staff')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Staff\DashboardController::class, 'index']);

        // Module-gated: Homework
        Route::middleware('module:homework')->group(function () {
            Route::get('/homework', [App\Http\Controllers\Api\V1\Staff\HomeworkController::class, 'index']);
            Route::get('/homework/{homework}', [App\Http\Controllers\Api\V1\Staff\HomeworkController::class, 'show']);
            Route::post('/homework', [App\Http\Controllers\Api\V1\Staff\HomeworkController::class, 'store']);
            Route::post('/submissions/{submission}/evaluate', [App\Http\Controllers\Api\V1\Staff\HomeworkController::class, 'evaluate']);
        });

        // Module-gated: Study Center
        Route::middleware('module:study_center')->group(function () {
            Route::get('/study-center/classwork', [\App\Http\Controllers\Api\V1\Staff\ClassworkController::class, 'index']);
            Route::get('/study-center/classwork/{classwork}', [\App\Http\Controllers\Api\V1\Staff\ClassworkController::class, 'show']);
            Route::post('/study-center/classwork', [\App\Http\Controllers\Api\V1\Staff\ClassworkController::class, 'store']);
            Route::put('/study-center/classwork/{classwork}', [\App\Http\Controllers\Api\V1\Staff\ClassworkController::class, 'update']);
            Route::delete('/study-center/classwork/{classwork}', [\App\Http\Controllers\Api\V1\Staff\ClassworkController::class, 'destroy']);
        });

        Route::get('/sections/{section}/students', [App\Http\Controllers\Api\V1\Staff\AttendanceController::class, 'getStudentsForSection']);
        Route::post('/attendance', [App\Http\Controllers\Api\V1\Staff\AttendanceController::class, 'store']);
        Route::get('/attendance/reports/student', [App\Http\Controllers\Api\V1\Staff\StudentAttendanceReportController::class, 'index']);
        Route::get('/attendance/reports/student/export-pdf', [App\Http\Controllers\Api\V1\Staff\StudentAttendanceReportController::class, 'exportPdf']);

        Route::get('/students', [App\Http\Controllers\Api\V1\Staff\StudentController::class, 'index']);
        // Must precede /students/{student} so "without-photo" isn't bound as a student id.
        Route::get('/students/without-photo', [App\Http\Controllers\Api\V1\Staff\StudentController::class, 'withoutPhoto']);
        Route::get('/students/{student}', [App\Http\Controllers\Api\V1\Staff\StudentController::class, 'show']);
        // Photo update — two-tier permission enforced inside the controller.
        Route::post('/students/{student}/photo', [App\Http\Controllers\Api\V1\Staff\StudentController::class, 'updatePhoto']);
        Route::get('/student-dashboard', [\App\Http\Controllers\Api\V1\Staff\StudentDashboardController::class, 'index']);

        Route::prefix('leave')->group(function () {
            Route::get('/types', [App\Http\Controllers\Api\V1\Staff\LeaveController::class, 'getLeaveTypes']);
            Route::get('/my-requests', [App\Http\Controllers\Api\V1\Staff\LeaveController::class, 'myRequests']);
            Route::post('/apply', [App\Http\Controllers\Api\V1\Staff\LeaveController::class, 'apply']);
            Route::get('/all-requests', [App\Http\Controllers\Api\V1\Staff\LeaveController::class, 'allRequests']);
            Route::patch('/requests/{leaveRequest}', [App\Http\Controllers\Api\V1\Staff\LeaveController::class, 'updateRequestStatus']);
        });

        Route::get('/data/classes-with-sections', [App\Http\Controllers\Api\V1\Staff\DataController::class, 'getClassesWithSections']);
        Route::get('/data/subjects-for-class/{school_class}', [App\Http\Controllers\Api\V1\Staff\DataController::class, 'getSubjectsForClass']);

        Route::get('/notices', [App\Http\Controllers\Api\V1\Staff\NoticeController::class, 'index']);
        Route::post('/notices', [App\Http\Controllers\Api\V1\Staff\NoticeController::class, 'store']);

        // Module-gated: Surveys & Feedback (respondent side — invitation-owned)
        Route::middleware('module:survey')->group(function () {
            Route::get('/surveys', [App\Http\Controllers\Api\V1\Staff\SurveyController::class, 'index']);
            Route::get('/surveys/popup', [App\Http\Controllers\Api\V1\Staff\SurveyController::class, 'popup']);
            Route::get('/surveys/{token}', [App\Http\Controllers\Api\V1\Staff\SurveyController::class, 'show']);
            Route::post('/surveys/{token}/respond', [App\Http\Controllers\Api\V1\Staff\SurveyController::class, 'respond']);
        });

        Route::get('/profile', [App\Http\Controllers\Api\V1\Staff\ProfileController::class, 'show']);
        Route::get('/hr/my-profile', [App\Http\Controllers\Api\V1\Staff\ProfileController::class, 'getDetailedProfile']);
        Route::post('/hr/my-profile/update-image', [App\Http\Controllers\Api\V1\Staff\ProfileController::class, 'updateImage']);
        Route::post('/hr/my-profile/update-password', [App\Http\Controllers\Api\V1\Staff\ProfileController::class, 'updatePassword']);

        Route::get('/my-timetable-today', [\App\Http\Controllers\Api\V1\Staff\DashboardController::class, 'getTodaysTimetable']);

        Route::get('/calendar-events', [\App\Http\Controllers\Api\V1\Staff\CalendarController::class, 'index']);

        Route::get('/my-timetable', [\App\Http\Controllers\Api\V1\Staff\TimetableController::class, 'index']);

        Route::get('/exam-marks/options', [\App\Http\Controllers\Api\V1\Staff\ExamMarksController::class, 'getOptions']);
        Route::get('/exam-marks/classes/{exam_id}', [\App\Http\Controllers\Api\V1\Staff\ExamMarksController::class, 'getClassesForExam']);
        Route::get('/exam-marks/sections/{class_id}', [\App\Http\Controllers\Api\V1\Staff\ExamMarksController::class, 'getSectionsForClass']);
        Route::get('/exam-marks/students', [\App\Http\Controllers\Api\V1\Staff\ExamMarksController::class, 'getStudentsAndStructure']);
        Route::post('/exam-marks/store', [\App\Http\Controllers\Api\V1\Staff\ExamMarksController::class, 'storeMarks']);

        // Phase 4 — result analytics (reads frozen exam_results snapshots)
        Route::get('/exam-results/class', [\App\Http\Controllers\Api\V1\Staff\ExamResultController::class, 'classAnalytics']);
        Route::get('/exam-results/student', [\App\Http\Controllers\Api\V1\Staff\ExamResultController::class, 'studentResult']);

        // Offline Exams Dashboard
        Route::get('/offline-exams/dashboard', [\App\Http\Controllers\Api\V1\Staff\OfflineExamDashboardController::class, 'index']);

        // Transport Dashboard
        Route::get('/transport/dashboard', [\App\Http\Controllers\Api\V1\Staff\TransportDashboardController::class, 'index']);

        // Front Office Dashboard
        Route::get('/front-office/dashboard', [\App\Http\Controllers\Api\V1\Staff\FrontOfficeController::class, 'dashboard']);
        
        Route::get('/inventory/dashboard', [\App\Http\Controllers\Api\V1\Staff\InventoryController::class, 'dashboard']);

        Route::get('/assets/dashboard', [\App\Http\Controllers\Api\V1\Staff\AssetController::class, 'dashboard']);

        Route::get('/library/dashboard', [\App\Http\Controllers\Api\V1\Staff\LibraryController::class, 'dashboard']);

        Route::get('/hostel/dashboard', [\App\Http\Controllers\Api\V1\Staff\HostelController::class, 'dashboard']);

        Route::get('/cbc/dashboard', [\App\Http\Controllers\Api\V1\Staff\CbcController::class, 'dashboard']);

        Route::prefix('ptm')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'dashboard']);
            Route::get('/reports/meetings', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'reportMeetings']);
            Route::get('/reports/data', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'reportData']);
            
            // PTM Recording (Attendance & Remarks)
            Route::get('/record', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'recordIndex']);
            Route::get('/record/{meeting}', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'recordShow']);
            Route::post('/record/{meeting}', [\App\Http\Controllers\Api\V1\Staff\PtmController::class, 'recordSave']);
        });

        Route::get('/lesson-plans/dashboard', [\App\Http\Controllers\Api\V1\Staff\LessonPlanController::class, 'dashboard']);

        // Live Classes — teacher scheduling + hosting from the app. Mirrors the
        // web panel's permissions; provider handling is delegated to
        // MeetingManager so Jitsi/Zoom/external all work without client changes.
        Route::prefix('live-classes')->middleware('module:live_class')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'index'])
                ->middleware('permission:live_class.view');
            // Static path must be registered before the {liveClass} routes.
            Route::get('/form-data', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'formData'])
                ->middleware('permission:live_class.manage_own');
            Route::post('/', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'store'])
                ->middleware('permission:live_class.manage_own');
            Route::put('/{liveClass}', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'update'])
                ->middleware('permission:live_class.manage_own');
            Route::delete('/{liveClass}', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'destroy'])
                ->middleware('permission:live_class.manage_own');
            Route::post('/{liveClass}/start', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'start'])
                ->middleware('permission:live_class.manage_own');
            Route::post('/{liveClass}/end', [\App\Http\Controllers\Api\V1\Staff\LiveClassController::class, 'end'])
                ->middleware('permission:live_class.manage_own');
        });

        // Online Exams — the teacher's side of the module. Same convention as
        // Assessment: the module gate lives in the controller (ScopesOnlineExams)
        // so the app gets the `module_disabled` shape it keys off, and that trait
        // also narrows every figure to the classes the teacher is allotted.
        //
        // Literal segments are declared BEFORE `/{exam}` so they are not eaten
        // by the wildcard — the same ordering rule the parent mastery route has
        // a test for.
        Route::prefix('online-exams')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'dashboard']);
            Route::get('/review-queue', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'reviewQueue']);
            Route::get('/', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'index']);

            // Marking. Keyed by attempt, not by paper — a teacher works through
            // a queue of attempts, not a paper at a time.
            Route::get('/attempts/{attempt}/review', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'attemptReview']);
            Route::post('/attempts/{attempt}/award', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'award'])
                ->middleware('permission:exam.online_exam.manage');

            // Authoring. Every write goes through ExamBuilderService, the same
            // one the web builder uses — a paper built on a phone must be the
            // same paper as one built in a browser.
            Route::middleware('permission:exam.online_exam.settings')->group(function () {
                Route::get('/builder/options', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'options']);
                Route::post('/', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'store']);

                Route::get('/{exam}/builder', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'show']);
                Route::put('/{exam}/details', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'updateDetails']);
                Route::put('/{exam}/settings', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'updateSettings']);

                Route::post('/{exam}/sections', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'storeSection']);
                Route::put('/{exam}/sections/{section}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'updateSection']);
                Route::delete('/{exam}/sections/{section}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'destroySection']);

                Route::get('/{exam}/question-pool', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'questionPool']);
                Route::post('/{exam}/questions', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'attachQuestions']);
                Route::delete('/{exam}/questions/{examQuestionId}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'detachQuestion']);

                Route::post('/{exam}/schedules', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'storeSchedule']);
                Route::put('/{exam}/schedules/{schedule}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'updateSchedule']);
                Route::delete('/{exam}/schedules/{schedule}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'destroySchedule']);

                Route::post('/{exam}/publish', [\App\Http\Controllers\Api\V1\Staff\OnlineExamBuilderController::class, 'publish']);
            });

            Route::get('/{exam}', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'show']);
            Route::get('/{exam}/results', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'results']);
            Route::get('/{exam}/analytics', [\App\Http\Controllers\Api\V1\Staff\OnlineExamController::class, 'analytics']);
        });

        // Continuous Assessment — full teacher management (mirrors web). The
        // module gate lives in the controllers (ChecksAssessmentModule) so the
        // app gets the `module_disabled` shape it keys off, like PTM/Lesson.
        Route::prefix('assessments')->group(function () {
            // Dashboard + browse
            Route::get('/dashboard', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'dashboard'])
                ->middleware('permission:assessment.dashboard.view');
            Route::get('/', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'index'])
                ->middleware('permission:assessment.dashboard.view');

            // Create/edit form data (Class → Subject/Section cascade)
            Route::get('/form-options', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'formOptions'])
                ->middleware('permission:assessment.manage');
            Route::get('/options', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'options'])
                ->middleware('permission:assessment.manage');

            // Assessment CRUD (row scoping enforced by AssessmentPolicy)
            Route::post('/', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'store'])
                ->middleware('permission:assessment.manage');
            Route::get('/{assessment}', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'show'])
                ->middleware('permission:assessment.dashboard.view');
            Route::put('/{assessment}', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'update'])
                ->middleware('permission:assessment.manage');
            Route::delete('/{assessment}', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'destroy'])
                ->middleware('permission:assessment.manage');

            // Mark entry for a sitting
            Route::get('/occurrences/{occurrence}/results', [\App\Http\Controllers\Api\V1\Staff\AssessmentController::class, 'occurrenceResults'])
                ->middleware('permission:assessment.report.view|assessment.marks.enter');
            Route::get('/occurrences/{occurrence}/grid', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'grid'])
                ->middleware('permission:assessment.marks.enter|assessment.report.view');
            Route::post('/occurrences/{occurrence}/marks', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'save'])
                ->middleware('permission:assessment.marks.enter');
            Route::post('/occurrences/{occurrence}/bulk', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'bulk'])
                ->middleware('permission:assessment.marks.enter');
            Route::post('/occurrences/{occurrence}/publish', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'publish'])
                ->middleware('permission:assessment.marks.publish');
            Route::post('/occurrences/{occurrence}/reopen', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'reopen'])
                ->middleware('permission:assessment.marks.publish');
            Route::get('/occurrences/{occurrence}/marksheet', [\App\Http\Controllers\Api\V1\Staff\AssessmentMarkController::class, 'marksheet'])
                ->middleware('permission:assessment.marks.enter|assessment.report.view');

            // Reports & analytics
            Route::get('/reports/filters', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'filters'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/overview', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'index'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/student', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'student'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/ranking', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'ranking'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/export/pdf', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'exportPdf'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/export/csv', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'exportCsv'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/student/pdf', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'studentPdf'])
                ->middleware('permission:assessment.report.view');
            Route::get('/reports/ranking/pdf', [\App\Http\Controllers\Api\V1\Staff\AssessmentReportController::class, 'rankingPdf'])
                ->middleware('permission:assessment.report.view');
        });

        // Module-gated: Knowledge Base
        Route::prefix('knowledge-base')->name('kb.')->middleware('module:knowledge_base')->group(function () {
            Route::get('/categories', [\App\Http\Controllers\Api\V1\Staff\KnowledgeBaseController::class, 'categories'])->name('categories');
            Route::get('/articles', [\App\Http\Controllers\Api\V1\Staff\KnowledgeBaseController::class, 'articles'])->name('articles');
            Route::get('/articles/{article}', [\App\Http\Controllers\Api\V1\Staff\KnowledgeBaseController::class, 'show'])->name('articles.show');
            Route::post('/articles/{article}/feedback', [\App\Http\Controllers\Api\V1\Staff\KnowledgeBaseController::class, 'feedback'])->name('articles.feedback');
        });

        // ✅ HR & Reports (Actionable Analytics)
        Route::get('/self-attendance/status', [\App\Http\Controllers\Api\V1\Staff\SelfAttendanceController::class, 'status']);
        Route::post('/self-attendance/punch', [\App\Http\Controllers\Api\V1\Staff\SelfAttendanceController::class, 'punch']);

        // ✅ QR / Barcode Attendance scanner ("Plan B"). Middleware only gates "may
        // this user scan at all"; the scope of a punch (whole-school vs own sections,
        // student vs staff, self-mark block, geofence) is enforced inside the
        // controller/coordinator — see docs/qr-attendance-staff-app-scanner-plan.md §4A.
        Route::middleware('module:qr_attendance')->prefix('qr-attendance')->group(function () {
            Route::get('/config', [\App\Http\Controllers\Api\V1\Staff\QrAttendanceController::class, 'config'])
                ->middleware('permission:qr_attendance.view|qr_attendance.mark|qr_attendance.mark.own');
            Route::post('/resolve', [\App\Http\Controllers\Api\V1\Staff\QrAttendanceController::class, 'resolve'])
                ->middleware('permission:qr_attendance.view|qr_attendance.mark|qr_attendance.mark.own', 'throttle:120,1');
            Route::post('/punch', [\App\Http\Controllers\Api\V1\Staff\QrAttendanceController::class, 'punch'])
                ->middleware('permission:qr_attendance.mark|qr_attendance.mark.own', 'throttle:120,1');
        });

        // ✅ Gate Pass verification — the guard's phone as a gate terminal. Shares
        // GatePassVerificationService with the web terminal so the allow/deny rules live
        // in one place. The client replays only the raw scanned code; the decision is
        // always re-derived server-side. See docs/gate-pass-module-plan.md P3.
        Route::middleware('module:front_office')->prefix('gate-pass')->group(function () {
            Route::get('/config', [\App\Http\Controllers\Api\V1\Staff\GatePassController::class, 'config'])
                ->middleware('permission:frontoffice.gatepass.verify|frontoffice.gatepass.view');
            Route::get('/out-now', [\App\Http\Controllers\Api\V1\Staff\GatePassController::class, 'outNow'])
                ->middleware('permission:frontoffice.gatepass.verify|frontoffice.gatepass.view');
            Route::post('/verify', [\App\Http\Controllers\Api\V1\Staff\GatePassController::class, 'verify'])
                ->middleware('permission:frontoffice.gatepass.verify', 'throttle:120,1');
            Route::post('/commit', [\App\Http\Controllers\Api\V1\Staff\GatePassController::class, 'commit'])
                ->middleware('permission:frontoffice.gatepass.verify', 'throttle:120,1');
        });

        Route::get('/hr/staff-list', [\App\Http\Controllers\Api\V1\Staff\StaffController::class, 'index']);
        Route::get('/hr/dashboard', [\App\Http\Controllers\Api\V1\Staff\HrDashboardController::class, 'index']);
        Route::get('/hr/staff-list/{staff}', [\App\Http\Controllers\Api\V1\Staff\StaffController::class, 'show']);
        Route::get('/hr/staff-attendance', [\App\Http\Controllers\Api\V1\Staff\StaffAttendanceController::class, 'index']);
        Route::get('/hr/staff-attendance/report', [\App\Http\Controllers\Api\V1\Staff\StaffAttendanceController::class, 'report']);
        Route::post('/hr/staff-attendance', [\App\Http\Controllers\Api\V1\Staff\StaffAttendanceController::class, 'store']);
        Route::get('/report/fees-due', [\App\Http\Controllers\Api\V1\Staff\ReportController::class, 'feesDue']);
        Route::get('/report/fees-dashboard', [\App\Http\Controllers\Api\V1\Staff\ReportController::class, 'feesDashboard']);

        // Class Due Fees — teacher follow-up (view + contact parent). Admins
        // (fees.due.view) see any class; teachers (fees.due.view.own) are
        // hard-scoped to their allotted sections inside the controller.
        Route::prefix('fees-due')->middleware('permission:fees.due.view|fees.due.view.own')->group(function () {
            Route::get('/classes', [\App\Http\Controllers\Api\V1\Staff\ClassFeesDueController::class, 'classes']);
            Route::get('/', [\App\Http\Controllers\Api\V1\Staff\ClassFeesDueController::class, 'index']);
            Route::get('/pdf', [\App\Http\Controllers\Api\V1\Staff\ClassFeesDueController::class, 'pdf']);
        });
        
        // Academics Dashboard
        Route::get('/academics/dashboard', [\App\Http\Controllers\Api\V1\Staff\AcademicDashboardController::class, 'index']);
        
        // System Audit Trail
        Route::get('/system/audit-trail', [\App\Http\Controllers\Api\V1\Staff\AuditTrailController::class, 'index'])
            ->middleware('permission:system.audit_trail.view');
        Route::post('/report/send-fee-reminder/{student}', [\App\Http\Controllers\Api\V1\Staff\ReportController::class, 'sendReminder']);

        // Communication Log (Admin reporting)
        Route::get('/communication-log', [\App\Http\Controllers\Api\V1\Staff\CommunicationLogController::class, 'index']);

        // Module-gated: AI Chatbot
        Route::middleware('module:ai_assistant')->group(function () {
            Route::post('/chatbot/send', [\App\Http\Controllers\Api\V1\Staff\ApiChatbotController::class, 'send']);
            Route::post('/chatbot/history', [\App\Http\Controllers\Api\V1\Staff\ApiChatbotController::class, 'history']);
            Route::get('/chatbot/conversations', [\App\Http\Controllers\Api\V1\Staff\ApiChatbotController::class, 'list']);
            Route::get('/chatbot/config', [\App\Http\Controllers\Api\V1\Staff\ApiChatbotController::class, 'config']);
        });

        // AI Data APIs (for chatbot function-calling)
        Route::prefix('ai')->name('ai.')->group(function () {
            Route::get('/school-info', [\App\Http\Controllers\Api\V1\AiDataController::class, 'schoolInfo'])->name('school-info');
            Route::get('/attendance/today', [\App\Http\Controllers\Api\V1\AiDataController::class, 'attendanceToday'])->name('attendance.today');
            Route::get('/fees/summary', [\App\Http\Controllers\Api\V1\AiDataController::class, 'feesSummary'])->name('fees.summary');
            Route::get('/students/stats', [\App\Http\Controllers\Api\V1\AiDataController::class, 'studentStats'])->name('students.stats');
            Route::get('/kb/search', [\App\Http\Controllers\Api\V1\AiDataController::class, 'kbSearch'])->name('kb.search');
            Route::post('/chat/proxy', [\App\Http\Controllers\Api\V1\AiDataController::class, 'chatProxy'])->name('chat.proxy');
        });

        // Finance Reports
        Route::get('/reports/finance/options', [\App\Http\Controllers\Api\V1\Staff\FinanceReportController::class, 'getOptions']);
        Route::get('/reports/finance/export-pdf', [\App\Http\Controllers\Api\V1\Staff\FinanceReportController::class, 'exportPdf']);

    });
});



use App\Http\Controllers\Api\V1\Driver\DriverAuthController;
use App\Http\Controllers\Api\V1\Driver\DriverTrackingController;
use App\Http\Controllers\Api\V1\Driver\DriverManifestController;
use App\Http\Controllers\Api\V1\Driver\DriverAdherenceController;
use App\Http\Controllers\Api\V1\Driver\DriverIncidentController;
use App\Http\Controllers\Api\V1\Driver\DriverRouteController;
use App\Http\Controllers\Api\V1\Driver\DriverTripHistoryController;

// ... existing routes ...

/*
|--------------------------------------------------------------------------
| Driver App Routes
|--------------------------------------------------------------------------
*/

Route::prefix('driver')->name('driver.')->group(function () {

    // 1. Driver Login. Accepts BOTH the new {login_code, pin} shape and the
    //    legacy {school_email, vehicle_number, password} one — see
    //    DriverAuthController::login().
    Route::post('/login', [DriverAuthController::class, 'login'])->middleware('throttle:auth-login');

    // 1a. First-run setup by scanning the QR the school office displays.
    Route::post('/enrol', [DriverAuthController::class, 'enrol'])->middleware('throttle:auth-login');

    // 1b. Demo one-tap login (hard-gated on demo_mode; 404 otherwise)
    Route::post('/demo-login', [DriverAuthController::class, 'demoLogin'])->middleware('throttle:auth-login');

    // 1c. Authenticated driver session (Sanctum). `role.driver` is what stops a
    //     parent or staff token from reaching these.
    Route::middleware(['auth:sanctum', 'role.driver'])->group(function () {
        Route::get('/me', [DriverAuthController::class, 'me']);
        Route::post('/logout', [DriverAuthController::class, 'logout']);
        Route::post('/pin', [DriverAuthController::class, 'changePin']);
        Route::post('/device', [DriverAuthController::class, 'registerDevice']);

        // Today's runs — the list the app's home screen is built from.
        Route::get('/today', [DriverTrackingController::class, 'today']);
    });

    // 2. Trip Management (Start/Stop)
    Route::post('/trip-status', [DriverTrackingController::class, 'toggleTrip'])
        ->middleware('throttle:driver-control');

    // 3. Location Sync
    // Higher ceiling than the control endpoints: the app pings every ~10s while
    // moving, and a queued offline burst flushes several pings back-to-back.
    Route::post('/location', [DriverTrackingController::class, 'updateLocation'])
        ->middleware('throttle:driver-ping');

    // 3b. Batch flush for the app's offline outbox. One request carries up to
    //     200 buffered pings, each with its own recorded time.
    Route::post('/location/batch', [DriverTrackingController::class, 'updateLocationBatch'])
        ->middleware('throttle:driver-control');

    // 4. Manifest & boarding (authenticated drivers only — a manifest exposes
    //    student names, photos and guardian numbers).
    Route::middleware(['auth:sanctum', 'role.driver'])->group(function () {
        Route::get('/trips/{trip}/manifest', [DriverManifestController::class, 'show']);
        Route::post('/trips/{trip}/students/{student}/status', [DriverManifestController::class, 'markStudent']);
        Route::post('/trips/{trip}/students/bulk', [DriverManifestController::class, 'markBulk']);
        Route::post('/trips/{trip}/students/{student}/call', [DriverManifestController::class, 'logCall']);

        // 5. Adherence (§7). `upcoming` is fetched a week ahead so the app can
        //    register real OS alarms that still ring with no signal.
        Route::get('/schedules/upcoming', [DriverAdherenceController::class, 'upcoming']);
        Route::post('/schedules/{schedule}/decline', [DriverAdherenceController::class, 'decline']);
        Route::post('/heartbeat', [DriverAdherenceController::class, 'heartbeat']);
        Route::post('/adherence-events', [DriverAdherenceController::class, 'report']);

        // 6. SOS & incidents. Not nested under a trip on purpose — the most
        //    urgent report (the bus will not start) happens when no trip is
        //    open, and a /trips/{id}/ URL would make that unreportable.
        //
        //    On `driver-control` rather than a tighter limiter: an SOS the app
        //    retries from a dead zone must not be the request that gets
        //    throttled.
        Route::post('/incidents', [DriverIncidentController::class, 'store'])
            ->middleware('throttle:driver-control');
        Route::get('/incidents', [DriverIncidentController::class, 'index']);

        // 7. The driver's own duty record. Scoped to the DRIVER, not the bus,
        //    so a relief driver sees only the runs they actually drove.
        Route::get('/trips/history', [DriverTripHistoryController::class, 'index']);

        // 8. The stop list, readable BEFORE a trip starts — which is exactly
        //    when a new or relief driver needs it. Counts only, never names:
        //    this is browsable with no trip open.
        Route::get('/route', [DriverRouteController::class, 'show']);
    });
});

use App\Http\Controllers\Api\V1\Agent\AgentApiController;
use App\Http\Controllers\Api\V1\Agent\ApiChatbotController;

// == AGENT API (Protected by Custom API Key logic inside controller) ==
Route::prefix('agent')->name('agent.')->group(function () {
    Route::get('/config', [AgentApiController::class, 'getConfig']);
    Route::post('/sync-logs', [AgentApiController::class, 'syncLogs']);
    Route::post('/system-logs', [AgentApiController::class, 'syncSystemLogs']);
    Route::post('/command-status', [AgentApiController::class, 'updateCommandStatus']);
    Route::get('/cameras', [AgentApiController::class, 'getActiveCameras']);
    
    // Face Recognition Sync Routes
    Route::get('/faces/version', [AgentApiController::class, 'getFacesVersion']);
    Route::get('/faces/download', [AgentApiController::class, 'downloadFaces']);

    // Camera Orchestrator Health & Monitoring Routes
    Route::post('/heartbeat', [AgentApiController::class, 'heartbeat']);
    Route::post('/detection-log', [AgentApiController::class, 'pushDetectionLog']);

    // Template Sync Routes
    Route::post('/templates/upload', [AgentApiController::class, 'syncTemplates']);
    Route::get('/templates/download', [AgentApiController::class, 'fetchTemplates']);

    // User Sync Routes (Restore)
    Route::post('/sync-users', [AgentApiController::class, 'syncUsers']);
    Route::get('/users/download', [AgentApiController::class, 'fetchUsers']);
});

// == PUBLIC BIOMETRIC DEVICE WEBHOOK (Token auth handled inside controller) ==
// Throttled to blunt punch-flood / log-table DoS from a spoofed/looping device.
use App\Http\Controllers\Api\V1\Biometric\BiometricWebhookController;
Route::post('/biometric/push-log', [BiometricWebhookController::class, 'pushLog'])
    ->middleware('throttle:120,1');


