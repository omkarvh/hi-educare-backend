<?php

use Illuminate\Support\Facades\Route;
use App\Models\{Section, Student, AcademicSession};
use App\Http\Controllers\School\{
    DashboardController,
    ExploreController,
    EventController,
    ReportController,
    CocurricularAreaController,
    StudentCocurricularGradeController,
    StudentReportRemarkController,
    SubscriptionController,
    CommsWalletController,
    SettingController,
    RoleController,
    GatewayController,
    MyProfileController,
    Academics\SubjectController,
    Academics\AcademicSessionController,
    Academics\SchoolClassController,
    Academics\SectionController,
    Academics\ClassSubjectController,
    Academics\AssignClassTeacherController,
    Academics\AssignElectiveController,
    Academics\PromoteStudentController,
    Academics\AcademicRolloverController,
    Academics\TimetableController,
    Academics\TimetableReportController,
    Academics\SubstitutionController,
    Academics\TimeSlotController,
    Academics\PeriodSetController,
    Student\StudentCategoryController,
    Student\StudentHouseController,
    Student\StudentController,
    Student\ParentController,
    Student\CustomFieldController,
    Student\DisableStudentController,
    Student\StudentExitController,
    Student\StudentAttendanceController,
    Student\StudentBehaviorController,
    Student\StudentDashboardController,
    Fees\FeeTypeController,
    Fees\FeeGroupController,
    Fees\AssignFeeController,
    Fees\CollectFeeController,
    Fees\FeeDiscountController,
    Fees\ApplyDiscountController,
    Fees\DueFeesController,
    Fees\FeeReceiptController,
    Fees\OnlinePaymentController,
    Fees\TransactionController,
    Fees\FeesCarryForwardController,
    Fees\FeeChallanController,
    Fees\FeesDashboardController,
    Fees\FeeSetupWizardController,
    HumanResource\HrDashboardController,
    HumanResource\EmploymentEventController,
    HumanResource\AppraisalCycleController,
    HumanResource\AppraisalCriteriaController,
    HumanResource\AppraisalController,
    HumanResource\StaffController,
    HumanResource\LeaveTypeController,
    HumanResource\StaffAttendanceController,
    HumanResource\LeaveRequestController,
    HumanResource\ApproveLeaveController,
    HumanResource\StaffSalaryController,
    HumanResource\SalaryTemplateController,
    HumanResource\PayrollController,
    HumanResource\PayrollItemController,
    HumanResource\DepartmentController,
    HumanResource\DesignationController,
    Certificate\CertificateTemplateController,
    Certificate\CardAssetController,
    Certificate\GenerateDocumentController,
    Communication\NoticeController,
    Exam\DatesheetController,
    Exam\ExamController,
    Exam\ExamDashboardController,
    Exam\AdmitCardController,
    Exam\ExamAdmitCardSettingController,
    Exam\ExamResultSettingController,
    Exam\ExamResultAnalyticsController,
    Exam\ExamScheduleController,
    Exam\ExamMarksController,
    Exam\MarkSheetController,
    Exam\ExamTypeController,
    Exam\GradeController,
    Exam\ExamSetupWizardController,
    Exam\ReportCardSetupController,
    Exam\UploadedMarksheetController,
    Exam\QuestionBankController,
    Exam\QuestionTopicController,
    Exam\OnlineExamController,
    Exam\OnlineExamBuilderController,
    Exam\OnlineExamDashboardController,
    StudyCenter\SyllabusController,
    StudyCenter\StudyMaterialController,
    StudyCenter\LiveClassController,
    StudyCenter\LiveClassSettingsController,
    StudyCenter\HomeworkController,
    StudyCenter\ClassworkController,
    StudyCenter\DashboardController as StudyCenterDashboardController,
    Ptm\PtmDashboardController,
    Ptm\PtmMeetingController,
    Ptm\PtmRecordController,
    Ptm\PtmFollowupController,
    Ptm\PtmReportController,
    Osm\OsmDashboardController,
    Osm\OsmSessionController,
    Osm\OsmUploadController,
    Osm\OsmEvaluateController,
    Osm\OsmModerationController,
    Osm\OsmAnalyticsController,
    Osm\OsmFileController,
    Osm\OsmReportController,
    Lesson\LessonPlanDashboardController,
    Lesson\LessonPlanController,
    Lesson\LessonPlanReviewController,
    Lesson\LessonPlanApprovalController,
    Lesson\LessonPlanCoverageController,
    Lesson\LessonPlanReportController,
    Lesson\LessonPlanSettingsController,
    Accounts\IncomeHeadController,
    Accounts\ExpenseHeadController,
    Accounts\IncomeController,
    Accounts\ExpenseController,
    Transport\TransportRouteController,
    Transport\VehicleController,
    Transport\RouteStopController,
    Transport\StudentTransportController,
    Transport\VehicleMapController,
    Transport\TripTimelineController,
    Transport\TransportFeeProfileController,
    Library\BookCategoryController,
    Library\LibraryBookController,
    Library\BookIssueController,
    Hostel\DashboardController as HostelDashboardController,
    Hostel\HostelController,
    Hostel\RoomTypeController,
    Hostel\HostelRoomController,
    Hostel\AllocationController,

    Inventory\SupplierController,
    Inventory\ItemCategoryController,
    Inventory\ItemController,
    Inventory\StockController,
    Inventory\ItemIssueController,
    Inventory\InventoryDashboardController,
    Inventory\StockAdjustmentController,
    Inventory\SalesController,
    Inventory\InvoiceController,
    Inventory\PurchaseOrderController,
    Inventory\GoodsReceivedController,
    Inventory\SupplierPaymentController,
    Inventory\Reports\InventoryReportsController,
    Inventory\Reports\StockReportController,
    Inventory\Reports\TransactionReportController,
    Inventory\Reports\SalesReportController as InventorySalesReportController,
    Inventory\Reports\ProcurementReportController,

    Asset\AssetDashboardController,
    Asset\AssetCategoryController,
    Asset\AssetController,
    Asset\AssetTagController,
    Asset\AssetAssignmentController,
    Asset\AssetDepreciationController,
    Asset\AssetMaintenanceController,
    Asset\AssetDisposalController,
    Asset\AssetAuditController,
    Asset\AssetReportsController,
    FrontOffice\AdmissionEnquiryController,
    FrontOffice\FrontOfficeDashboardController,
    FrontOffice\VisitorLogController,
    FrontOffice\GatePassController,
    FrontOffice\GatePassGateController,
    FrontOffice\CampusWorkerController,
    FrontOffice\ComplaintController,
    FrontOffice\PostalRecordController,
    Lead\LeadBoardController,
    Lead\LeadController,
    Lead\LeadDashboardController,
    Lead\LeadSettingController,
    Lead\LeadDocumentController,
    Lead\LeadEntranceController,
    Lead\LeadConversionController,
    Lead\LeadApplicationController,
    HumanResource\BulkStaffController,
    HumanResource\BulkStaffPhotoController,
    HumanResource\BulkStaffDocumentController,
    HumanResource\HrSettingController,
    HumanResource\StaffLoanController,
    IdCard\StudentIdCardController,
    IdCard\StaffIdCardController,
    IdCard\CardDesignController
};

/*
|--------------------------------------------------------------------------
| School Routes - SECURED WITH PERMISSION MIDDLEWARE
|--------------------------------------------------------------------------
*/

// == DASHBOARD & CORE (No permissions needed, accessible to all logged-in school users) ==
Route::get('/calendar-events', [DashboardController::class, 'getCalendarEvents'])->name('calendar.events');
Route::post('/dashboard/log-action', [DashboardController::class, 'logAction'])->name('dashboard.log-action');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/realtime-stats', [DashboardController::class, 'getRealTimeStats'])->name('dashboard.realtime-stats'); // NEW

// ERP Navigator ("Explore your school ERP") — a map of every module and screen
// the selected role can reach. Gated: a user's own map is harmless, but the
// role switcher would otherwise hand any employee a map of the admin panel
// (Payroll, Audit Trail, Backup, Subscription). school_admin only by default;
// the switcher needs the second permission on top — see ExploreController.
Route::get('/explore', [ExploreController::class, 'index'])
    ->name('explore')
    ->middleware('permission:system.navigator.view');

// "Try Designs" live theme switcher — session-only preview (safe for demo mode:
// nothing persists), plus an admin-only action to save the preview as default.
Route::get('/dashboard/preview-theme/{theme}', [DashboardController::class, 'previewTheme'])->name('dashboard.preview-theme');
Route::post('/dashboard/preview-theme-apply', [DashboardController::class, 'applyPreviewTheme'])->name('dashboard.preview-theme.apply')->middleware('permission:settings.school.manage');

// Executive Pro X (extended theme) — lazy module-card stats + personalization
Route::get('/dashboard/module-stats', [\App\Http\Controllers\School\Dashboard\ExecutiveDashboardController::class, 'moduleStats'])->name('dashboard.module-stats');
Route::post('/dashboard/preferences', [\App\Http\Controllers\School\Dashboard\ExecutiveDashboardController::class, 'savePreferences'])->name('dashboard.preferences');

// == ONBOARDING WIZARD ==
use App\Http\Controllers\School\OnboardingController;

Route::get('onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
Route::post('onboarding/save-step', [OnboardingController::class, 'saveStep'])->name('onboarding.save-step');
Route::post('onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
Route::post('onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
Route::get('my-profile', [StaffController::class, 'myProfile'])->name('my-profile');
Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [\App\Http\Controllers\School\NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/mark-read', [\App\Http\Controllers\School\NotificationController::class, 'markAsRead'])->name('mark-read');
    Route::post('/mark-all-read', [\App\Http\Controllers\School\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
});

Route::prefix('my-settings')->name('my-settings.')->group(function () {
    Route::get('/', [MyProfileController::class, 'edit'])->name('edit');
    Route::post('update-password', [MyProfileController::class, 'updatePassword'])->name('update-password');
});

// == SUPPORT DESK (tenant → platform) ==
// School admin raises queries to the superadmin here. Controller enforces the
// school_admin-only gate; SupportTicket's BelongsToSchool scopes every row.
Route::prefix('support')->name('support.')->group(function () {
    Route::get('/', [\App\Http\Controllers\School\SupportTicketController::class, 'index'])->name('index');
    Route::get('create', [\App\Http\Controllers\School\SupportTicketController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\School\SupportTicketController::class, 'store'])->name('store');
    Route::get('{ticket}', [\App\Http\Controllers\School\SupportTicketController::class, 'show'])->name('show');
    Route::post('{ticket}/reply', [\App\Http\Controllers\School\SupportTicketController::class, 'reply'])->name('reply');
    Route::post('{ticket}/close', [\App\Http\Controllers\School\SupportTicketController::class, 'close'])->name('close');
    Route::get('{ticket}/attachment/{message}', [\App\Http\Controllers\School\SupportTicketController::class, 'attachment'])->name('attachment');
});


// == ACADEMICS MODULE ==
use App\Http\Controllers\School\Academics\AcademicDashboardController;
use App\Http\Controllers\School\Academics\BulkSubjectController;

// Academic Dashboard
Route::get('academics/dashboard', [AcademicDashboardController::class, 'index'])
    ->name('academics.dashboard')
    ->middleware('permission:academics.dashboard.view');
Route::get('academics/guide', [AcademicDashboardController::class, 'guide'])
    ->name('academics.guide')
    ->middleware('permission:academics.dashboard.view');

// NEW: SUBJECT BULK UPLOAD/EXPORT ROUTES
Route::prefix('subjects/bulk')->name('subjects.bulk.')->middleware('permission:academics.subject.manage')->group(function () {
    Route::get('/', [BulkSubjectController::class, 'create'])->name('create');
    Route::post('/', [BulkSubjectController::class, 'store'])->name('store');
    Route::get('/template', [BulkSubjectController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkSubjectController::class, 'exportSubjects'])->name('export');
});

Route::resource('subjects', SubjectController::class)->middleware('permission:academics.subject.manage');
// Year-end rollover wizard — declared BEFORE the resource so 'rollover' is not
// captured as a {academic_session} route-model-binding parameter.
Route::get('academic-sessions/rollover', [AcademicRolloverController::class, 'create'])->name('academic-sessions.rollover.create')->middleware('permission:academics.session.manage');
Route::post('academic-sessions/rollover/preview', [AcademicRolloverController::class, 'preview'])->name('academic-sessions.rollover.preview')->middleware('permission:academics.session.manage');
Route::post('academic-sessions/rollover/commit', [AcademicRolloverController::class, 'commit'])->name('academic-sessions.rollover.commit')->middleware('permission:academics.session.manage');

Route::resource('academic-sessions', AcademicSessionController::class)->middleware('permission:academics.session.manage');
Route::post('academic-sessions/{academicSession}/set-current', [AcademicSessionController::class, 'setCurrent'])->name('academic-sessions.set-current')->middleware('permission:academics.session.manage');
Route::post('academic-sessions/{academicSession}/archive', [AcademicSessionController::class, 'archive'])->name('academic-sessions.archive')->middleware('permission:academics.session.manage');
// Per-user academic session context pin (topbar switcher). Feature-flagged via
// features.academic_context; never touches the global is_current flag.
Route::post('academic-context', [\App\Http\Controllers\School\AcademicContextController::class, 'switch'])->name('academic-context.switch')->middleware('permission:academics.session.switch');
// NEW: CLASS BULK UPLOAD/EXPORT ROUTES
use App\Http\Controllers\School\Academics\BulkSchoolClassController;

Route::prefix('classes/bulk')->name('classes.bulk.')->middleware('permission:academics.class.manage')->group(function () {
    Route::get('/', [BulkSchoolClassController::class, 'create'])->name('create');
    Route::post('/', [BulkSchoolClassController::class, 'store'])->name('store');
    Route::get('/template', [BulkSchoolClassController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkSchoolClassController::class, 'exportClasses'])->name('export');
});

// Must precede the resource route so `classes/reorder` is not captured as
// `classes/{class}` by any future GET/PUT variant on the same path.
Route::post('classes/reorder', [SchoolClassController::class, 'reorder'])
    ->name('classes.reorder')
    ->middleware('permission:academics.class.manage');

Route::resource('classes', SchoolClassController::class)->middleware('permission:academics.class.manage');
Route::resource('sections', SectionController::class)->middleware('permission:academics.section.manage');
Route::resource('assign-electives', AssignElectiveController::class)->middleware('permission:academics.assign_subject.manage');
Route::get('assign-subjects', [ClassSubjectController::class, 'index'])->name('assign-subjects.index')->middleware('permission:academics.assign_subject.manage');
Route::post('assign-subjects', [ClassSubjectController::class, 'store'])->name('assign-subjects.store')->middleware('permission:academics.assign_subject.manage');
Route::get('assign-class-teacher', [AssignClassTeacherController::class, 'index'])->name('assign-class-teacher.index')->middleware('permission:academics.assign_teacher.manage');
Route::post('assign-class-teacher', [AssignClassTeacherController::class, 'store'])->name('assign-class-teacher.store')->middleware('permission:academics.assign_teacher.manage');
Route::get('promote-students', [PromoteStudentController::class, 'index'])->name('promote-students.index')->middleware('permission:academics.promote.manage');
Route::post('promote-students', [PromoteStudentController::class, 'store'])->name('promote-students.store')->middleware('permission:academics.promote.manage');
// Same-session class/section move (the "Transfer" mode of the Promote page).
Route::post('transfer-students', [PromoteStudentController::class, 'transfer'])->name('transfer-students.store')->middleware('permission:academics.promote.manage');
Route::post('transfer-students/preflight', [PromoteStudentController::class, 'transferPreflight'])->name('transfer-students.preflight')->middleware('permission:academics.promote.manage');
// Timetable BUILDER — editing the class grid. Admin/coordinator only (teachers are
// view-only). The controller still clamps a `manage` holder of user_type=teacher to
// their own sections, but the teacher role no longer carries `manage`.
Route::get('timetable', [TimetableController::class, 'index'])->name('timetable.index')->middleware('permission:academics.timetable.manage');
Route::post('timetable', [TimetableController::class, 'store'])->name('timetable.store')->middleware('permission:academics.timetable.manage');
Route::post('timetable/check-conflict', [TimetableController::class, 'checkConflict'])->name('timetable.check-conflict')->middleware('permission:academics.timetable.manage');

// Read-only timetable surfaces — teacher schedules, finder, printable exports, master
// grid. Granted to teachers via `academics.timetable.view` (see them, can't edit).
Route::middleware('permission:academics.timetable.view')->group(function () {
    Route::get('timetable/teachers', [TimetableReportController::class, 'teachers'])->name('timetable.teachers');
    Route::get('timetable/free-teachers', [TimetableReportController::class, 'freeTeachers'])->name('timetable.free-teachers');
    Route::get('timetable/print', [TimetableReportController::class, 'printClass'])->name('timetable.print');
    Route::get('timetable/teachers/print', [TimetableReportController::class, 'printTeacher'])->name('timetable.teachers.print');
    Route::get('timetable/master', [TimetableReportController::class, 'master'])->name('timetable.master');
});

// Structural / school-wide timetable configuration — Period Sets (shifts), periods,
// load rules, substitutions. Admin-only via `academics.timetable.setup`; never a
// teacher-held power. See docs/timetable-enhancement-plan.md §9.
Route::middleware('permission:academics.timetable.setup')->group(function () {
    Route::post('timetable/rules', [TimetableController::class, 'updateRules'])->name('timetable.rules.update');

    Route::get('timetable/substitutions', [SubstitutionController::class, 'index'])->name('substitutions.index');
    Route::post('timetable/substitutions', [SubstitutionController::class, 'store'])->name('substitutions.store');
    Route::delete('timetable/substitutions/{substitution}', [SubstitutionController::class, 'destroy'])->name('substitutions.destroy');

    Route::get('period-sets', [PeriodSetController::class, 'index'])->name('period-sets.index');
    Route::post('period-sets', [PeriodSetController::class, 'store'])->name('period-sets.store');
    Route::post('period-sets/generate', [PeriodSetController::class, 'generate'])->name('period-sets.generate');
    Route::put('period-sets/{periodSet}', [PeriodSetController::class, 'update'])->name('period-sets.update');
    Route::delete('period-sets/{periodSet}', [PeriodSetController::class, 'destroy'])->name('period-sets.destroy');
    Route::post('period-sets/{periodSet}/duplicate', [PeriodSetController::class, 'duplicate'])->name('period-sets.duplicate');
    Route::post('period-sets/{periodSet}/reorder', [PeriodSetController::class, 'reorder'])->name('period-sets.reorder');
    Route::post('period-sets/{periodSet}/assign-classes', [PeriodSetController::class, 'assignClasses'])->name('period-sets.assign-classes');

    // Period (time slot) CRUD — created/edited inline on the Period Sets manager.
    Route::post('time-slots', [TimeSlotController::class, 'store'])->name('time-slots.store');
    Route::put('time-slots/{time_slot}', [TimeSlotController::class, 'update'])->name('time-slots.update');
    Route::delete('time-slots/{time_slot}', [TimeSlotController::class, 'destroy'])->name('time-slots.destroy');
});

// Legacy period list → redirect to the Period Sets manager (view-gated: it only bounces).
Route::get('time-slots', [TimeSlotController::class, 'index'])->name('time-slots.index')->middleware('permission:academics.timetable.view');


// == STUDENT INFORMATION MODULE ==
Route::get('student-dashboard', [StudentDashboardController::class, 'index'])->name('student-dashboard.index')->middleware('permission:student.dashboard.view');
Route::get('student-guide', [StudentDashboardController::class, 'guide'])->name('student-dashboard.guide')->middleware('permission:student.dashboard.view');
Route::resource('student-categories', StudentCategoryController::class)->middleware('permission:student.category.manage');
Route::resource('student-houses', StudentHouseController::class)->middleware('permission:student.manage');
Route::post('students/bulk-delete', [StudentController::class, 'bulkDelete'])->name('students.bulk-delete');
Route::post('students/bulk-edit', [StudentController::class, 'bulkEdit'])->name('students.bulk-edit');
Route::post('students/bulk-credentials/export', [\App\Http\Controllers\School\Student\BulkCredentialController::class, 'export'])->name('students.bulk-credentials.export')->middleware('permission:student.manage');
Route::post('students/bulk-credentials/send', [\App\Http\Controllers\School\Student\BulkCredentialController::class, 'send'])->name('students.bulk-credentials.send')->middleware('permission:student.manage');

// Select2 Search Routes (Must be above resource to avoid being caught by {student} binding)
Route::get('students/search-select2', [StudentController::class, 'searchForSelect2'])->name('students.search.select2');
Route::get('students/generate-numbers', [StudentController::class, 'generateNumbers'])->name('students.generate-numbers');
// Live inline validation for the admission form. Gated exactly like students.store
// (school middleware only) — never stricter, or the form breaks for roles that can admit.
Route::get('students/field-check', [\App\Http\Controllers\School\Student\StudentFieldCheckController::class, 'check'])->name('students.field-check');
Route::get('students/select2-search', [StudentController::class, 'select2Search'])->name('select2.search.students');

// Search Student by Photo — browser (face-api.js) 1:N over enrolled face
// vectors. Distinct path segment so it is never caught by students/{student}.
Route::get('students-face-search', [\App\Http\Controllers\School\Student\FaceSearchController::class, 'index'])->name('students.face-search.index')->middleware('permission:students.face_search');
Route::post('students-face-search/query', [\App\Http\Controllers\School\Student\FaceSearchController::class, 'search'])->name('students.face-search.query')->middleware('permission:students.face_search');
Route::get('students-face-search/enroll', [\App\Http\Controllers\School\Student\FaceSearchController::class, 'enroll'])->name('students.face-search.enroll')->middleware('permission:students.face_search');
Route::post('students-face-search/enroll/store', [\App\Http\Controllers\School\Student\FaceSearchController::class, 'storeVector'])->name('students.face-search.enroll.store')->middleware('permission:students.face_search');

Route::resource('students', StudentController::class);
Route::post('students/{user}/regenerate-password', [StudentController::class, 'regeneratePassword'])->name('students.regenerate-password')->middleware('permission:student.manage');
Route::get('students/{student}/print', [StudentController::class, 'print'])->name('students.print')->middleware('permission:student.manage');
Route::get('students/{student}/print-admission-form', [StudentController::class, 'printAdmissionForm'])->name('students.print-admission-form')->middleware('permission:student.manage');
Route::post('students/{student}/send-credentials', [StudentController::class, 'sendCredentials'])->name('students.send-credentials')->middleware('permission:student.manage');
Route::delete('students/documents/{document}', [StudentController::class, 'destroyDocument'])->name('students.documents.destroy')->middleware('permission:student.manage');

// == PARENTS / GUARDIANS MODULE ==
// Additive: standalone parent list + profile + CRUD (Phase 1-2). Attach/detach
// link management (Phase 3) slots in later. Permission is enforced in
// ParentController::__construct (permission:student.manage).
// Specific paths before {parent} so they aren't swallowed by the wildcard.
Route::get('parents', [ParentController::class, 'index'])->name('parents.index');
Route::get('parents/create', [ParentController::class, 'create'])->name('parents.create');
Route::get('parents/search-students', [ParentController::class, 'searchStudentsToAttach'])->name('parents.search-students');
Route::post('parents', [ParentController::class, 'store'])->name('parents.store');
Route::get('parents/{parent}', [ParentController::class, 'show'])->name('parents.show');
Route::get('parents/{parent}/edit', [ParentController::class, 'edit'])->name('parents.edit');
Route::put('parents/{parent}', [ParentController::class, 'update'])->name('parents.update');
Route::delete('parents/{parent}', [ParentController::class, 'destroy'])->name('parents.destroy');
Route::post('parents/{parent}/reset-password', [ParentController::class, 'resetPassword'])->name('parents.reset-password');
Route::post('parents/{parent}/attach-student', [ParentController::class, 'attachStudent'])->name('parents.attach-student');
Route::post('parents/{parent}/move-child', [ParentController::class, 'moveChild'])->name('parents.move-child');

// TC & Exit — the register of who has left. `disabled-students.index` is kept as a
// permanent redirect into the On Hold tab so old links, bookmarks and any tenant's
// stored role menu keep working.
Route::get('student-exits', [StudentExitController::class, 'index'])->name('student-exits.index')->middleware('permission:student.disable.manage');
Route::get('student-exits/export', [StudentExitController::class, 'export'])->name('student-exits.export')->middleware('permission:student.disable.manage');

Route::get('disabled-students', fn () => redirect()->route('school.student-exits.index', ['tab' => 'suspended']))
    ->name('disabled-students.index')->middleware('permission:student.disable.manage');
Route::post('students/{student}/update-status', [DisableStudentController::class, 'updateStatus'])->name('students.update-status')->middleware('permission:student.disable.manage');
// Exit is a stronger act than a hold — the controller additionally gates it on
// student.exit.manage, so this route stays on the broader disable permission.
Route::post('students/{student}/cancel-exit', [DisableStudentController::class, 'cancelExit'])->name('students.cancel-exit')->middleware('permission:student.disable.manage');
Route::get('student-attendance', [StudentAttendanceController::class, 'index'])->name('student-attendance.index')->middleware('permission:student.attendance.manage');
Route::post('student-attendance', [StudentAttendanceController::class, 'store'])->name('student-attendance.store')->middleware('permission:student.attendance.manage');
Route::post('student-attendance/clear', [StudentAttendanceController::class, 'clear'])->name('student-attendance.clear')->middleware('permission:student.attendance.manage');

// NEW: STUDENT ATTENDANCE BULK UPLOAD/EXPORT ROUTES
use App\Http\Controllers\School\Student\BulkStudentAttendanceController;

Route::prefix('student-attendance/bulk')->name('student-attendance.bulk.')->middleware('permission:student.attendance.manage')->group(function () {
    Route::get('/', [BulkStudentAttendanceController::class, 'create'])->name('create');
    Route::post('/', [BulkStudentAttendanceController::class, 'store'])->name('store');
    Route::get('/template', [BulkStudentAttendanceController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkStudentAttendanceController::class, 'exportAttendance'])->name('export');
});

Route::resource('student-behavior', StudentBehaviorController::class)->parameters(['student-behavior' => 'studentBehavior'])->middleware('permission:student.behavior.manage');

use App\Http\Controllers\School\StudentHealthController;

// NEW: STUDENT HEALTH RECORDS ROUTES
Route::prefix('students/{student}/health')->name('students.health.')->middleware('module:health_records')->group(function () {
    Route::get('/', [StudentHealthController::class, 'show'])->name('show');
    Route::post('/profile', [StudentHealthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/checkups', [StudentHealthController::class, 'storeCheckup'])->name('checkups.store');
    Route::delete('/checkups/{checkup}', [StudentHealthController::class, 'destroyCheckup'])->name('checkups.destroy');
    Route::post('/vaccinations', [StudentHealthController::class, 'storeVaccination'])->name('vaccinations.store');
    Route::delete('/vaccinations/{vaccination}', [StudentHealthController::class, 'destroyVaccination'])->name('vaccinations.destroy');
});
// Global list view
Route::get('student-health', [StudentHealthController::class, 'index'])->name('student-health.index')->middleware('module:health_records');

Route::get('students/{student}/delete', [StudentController::class, 'confirmDelete'])->name('students.confirm-delete')->middleware('permission:student.profile.delete');

use App\Http\Controllers\School\Student\BulkStudentController;
use App\Http\Controllers\School\Student\BulkStudentPhotoController;
use App\Http\Controllers\School\Student\BulkStudentDocumentController;
// CORRECTED PREFIX - Remove the 'students/' segment

// NEW DEDICATED BULK UPLOAD/EXPORT ROUTES FOR STUDENTS
// These routes point to the new BulkStudentController
Route::prefix('bulk-upload')->name('students.bulk-upload.')->middleware('module:student_info')->group(function () { // <--- ENSURE PREFIX IS JUST 'bulk-upload'
    Route::get('/', [BulkStudentController::class, 'create'])->name('create');
    Route::post('/', [BulkStudentController::class, 'store'])->name('store');
    Route::get('/template', [BulkStudentController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkStudentController::class, 'exportStudents'])->name('export');
});

// BULK STUDENT PHOTO UPLOAD (ZIP + CSV)
Route::prefix('bulk-photo-upload')->name('students.bulk-photo-upload.')->middleware('module:student_info')->group(function () {
    Route::get('/', [BulkStudentPhotoController::class, 'create'])->name('create');
    Route::post('/', [BulkStudentPhotoController::class, 'store'])->name('store');
    Route::get('/template', [BulkStudentPhotoController::class, 'downloadTemplate'])->name('template');
    Route::get('/sample-zip', [BulkStudentPhotoController::class, 'downloadSampleZip'])->name('sample-zip');
});

// BULK STUDENT DOCUMENT UPLOAD (ZIP + CSV)
Route::prefix('bulk-document-upload')->name('students.bulk-document-upload.')->middleware('module:student_info')->group(function () {
    Route::get('/', [BulkStudentDocumentController::class, 'create'])->name('create');
    Route::post('/', [BulkStudentDocumentController::class, 'store'])->name('store');
    Route::get('/template', [BulkStudentDocumentController::class, 'downloadTemplate'])->name('template');
    Route::get('/sample-zip', [BulkStudentDocumentController::class, 'downloadSampleZip'])->name('sample-zip');
});

// == FINANCE & FEES MODULE ==
Route::get('fees-dashboard', [FeesDashboardController::class, 'index'])->name('fees-dashboard.index')->middleware('permission:fees.dashboard.view');
Route::get('fees-guide', [FeesDashboardController::class, 'guide'])->name('fees-dashboard.guide')->middleware('permission:fees.dashboard.view');

// NEW: FEE TYPES BULK UPLOAD/EXPORT ROUTES
use App\Http\Controllers\School\Fees\BulkFeeTypeController;

// Guided fee setup wizard — presets that generate the installment schedule for
// non-technical schools. Same permission as the manual fee-setup screens.
Route::prefix('fee-setup-wizard')->name('fee-setup-wizard.')->middleware('permission:fees.setup.manage')->group(function () {
    Route::get('/', [FeeSetupWizardController::class, 'index'])->name('index');
    Route::post('/preview', [FeeSetupWizardController::class, 'preview'])->name('preview');
    Route::post('/', [FeeSetupWizardController::class, 'store'])->name('store');
});

Route::prefix('fee-types/bulk')->name('fee-types.bulk.')->middleware('permission:fees.setup.manage')->group(function () {
    Route::get('/', [BulkFeeTypeController::class, 'create'])->name('create');
    Route::post('/', [BulkFeeTypeController::class, 'store'])->name('store');
    Route::get('/template', [BulkFeeTypeController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkFeeTypeController::class, 'exportFeeTypes'])->name('export');
});

Route::resource('fee-types', FeeTypeController::class)->middleware('permission:fees.setup.manage');
Route::get('fee-groups/{feeGroup}/clone', [FeeGroupController::class, 'clone'])->name('fee-groups.clone')->middleware('permission:fees.setup.manage');
Route::resource('fee-groups', FeeGroupController::class)->middleware('permission:fees.setup.manage');
// Bank Accounts
Route::get('bank-accounts/{id}/ledger', [\App\Http\Controllers\School\Fees\SchoolBankAccountController::class, 'ledger'])->name('bank-accounts.ledger');
Route::get('bank-accounts/{id}/ledger-data', [\App\Http\Controllers\School\Fees\SchoolBankAccountController::class, 'ledgerData'])->name('bank-accounts.ledger-data');
Route::resource('bank-accounts', \App\Http\Controllers\School\Fees\SchoolBankAccountController::class)->middleware('permission:fees.setup.manage');
// Fee Data Integrity Audit (lost receipts / cascade-delete incident screen)
Route::get('fee-audit', [\App\Http\Controllers\School\Fees\FeeIntegrityAuditController::class, 'index'])->name('fee-audit.index')->middleware('permission:fees.setup.manage');
Route::get('fee-audit/export', [\App\Http\Controllers\School\Fees\FeeIntegrityAuditController::class, 'export'])->name('fee-audit.export')->middleware('permission:fees.setup.manage');
Route::post('fee-audit/reverse-journals', [\App\Http\Controllers\School\Fees\FeeIntegrityAuditController::class, 'reverseJournals'])->name('fee-audit.reverse-journals')->middleware('permission:fees.setup.manage');
Route::resource('fee-discounts', FeeDiscountController::class)->middleware('permission:fees.setup.manage');
Route::get('assign-fees', [AssignFeeController::class, 'index'])->name('assign-fees.index')->middleware('permission:fees.assign.manage');
Route::post('assign-fees', [AssignFeeController::class, 'store'])->name('assign-fees.store')->middleware('permission:fees.assign.manage');
Route::post('assign-fees/remove', [AssignFeeController::class, 'unassign'])->name('assign-fees.remove');
Route::get('collect-fees', [CollectFeeController::class, 'index'])->name('collect-fees.index')->middleware('permission:fees.collection.manage');
Route::get('collect-fees/rapid', [CollectFeeController::class, 'rapidIndex'])->name('collect-fees.rapid')->middleware('permission:fees.collection.manage');
Route::get('collect-fees/rapid/student-detail', [CollectFeeController::class, 'getRapidStudentDetail'])->name('collect-fees.rapid.student-detail')->middleware('permission:fees.collection.manage');
Route::get('collect-fees/rapid/student-suggestions', [CollectFeeController::class, 'getStudentSuggestions'])->name('collect-fees.rapid.student-suggestions')->middleware('permission:fees.collection.manage');
Route::get('collect-fees/data', [CollectFeeController::class, 'dueList'])->name('collect-fees.data')->middleware('permission:fees.collection.manage');
Route::post('collect-fees/revert/{id}', [CollectFeeController::class, 'revert'])->name('collect-fees.revert');
Route::post('collect-fees/store', [CollectFeeController::class, 'store'])->name('collect-fees.store')->middleware('permission:fees.collection.manage');
Route::post('apply-discount', [ApplyDiscountController::class, 'store'])->name('apply-discount.store')->middleware('permission:fees.collection.manage');
Route::get('due-fees', [DueFeesController::class, 'index'])->name('due-fees.index')->middleware('permission:fees.due.view');
Route::get('due-fees/data', [DueFeesController::class, 'dueFeesData'])->name('due-fees.data')->middleware('permission:fees.due.view');
Route::get('due-fees/summary', [DueFeesController::class, 'dueFeesSummary'])->name('due-fees.summary')->middleware('permission:fees.due.view');
Route::get('receipts/{feeDeposit}', [FeeReceiptController::class, 'show'])->name('fees.receipt'); // Public receipt link
Route::get('receipts/{feeDeposit}/download', [FeeReceiptController::class, 'download'])->name('fees.receipt.download');
Route::get('online-payments', [OnlinePaymentController::class, 'index'])->name('online-payments.index')->middleware('permission:fees.collection.manage');
Route::post('online-payments/{paymentRecord}/approve', [OnlinePaymentController::class, 'approvePayment'])->name('online-payments.approve')->middleware('permission:fees.collection.manage');
Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');

Route::get('fees-carry-forward', [FeesCarryForwardController::class, 'index'])->name('fees-carry-forward.index')->middleware('permission:fees.collection.manage');
Route::post('fees-carry-forward', [FeesCarryForwardController::class, 'store'])->name('fees-carry-forward.store')->middleware('permission:fees.collection.manage');


Route::post('online-payments/{paymentRecord}/reject', [OnlinePaymentController::class, 'rejectPayment'])
    ->name('online-payments.reject')
    ->middleware('permission:fees.collection.manage');

// == DUE SLIPS MODULE ==
use App\Http\Controllers\School\Fees\DueSlipController;

Route::get('due-slips', [DueSlipController::class, 'index'])->name('due-slips.index')->middleware('permission:fees.collection.manage');
Route::get('due-slips/download', [DueSlipController::class, 'download'])->name('due-slips.download')->middleware('permission:fees.collection.manage');
Route::get('due-slips/history', [DueSlipController::class, 'history'])->name('due-slips.history')->middleware('permission:fees.collection.manage');
Route::get('due-slips/history-data', [DueSlipController::class, 'historyData'])->name('due-slips.history-data')->middleware('permission:fees.collection.manage');
Route::post('due-slips/send', [DueSlipController::class, 'send'])->name('due-slips.send')->middleware('permission:fees.collection.manage');

// == FEE CHALLANS MODULE ==
Route::prefix('fee-challans')->name('fee-challans.')->middleware('permission:fees.collection.manage')->group(function () {
    Route::get('/', [FeeChallanController::class, 'index'])->name('index');
    Route::get('/data', [FeeChallanController::class, 'data'])->name('data');
    Route::get('/create', [FeeChallanController::class, 'create'])->name('create');
    Route::post('/', [FeeChallanController::class, 'store'])->name('store');
    Route::get('/{challan}', [FeeChallanController::class, 'show'])->name('show');
    Route::get('/{challan}/print', [FeeChallanController::class, 'print'])->name('print');
    Route::post('/{challan}/pay', [FeeChallanController::class, 'recordPayment'])->name('pay');
    Route::post('/{challan}/cancel', [FeeChallanController::class, 'cancel'])->name('cancel');
});


// == HUMAN RESOURCE MODULE ==
Route::get('hr-dashboard', [HrDashboardController::class, 'index'])->name('hr-dashboard.index')->middleware('permission:hr.dashboard.view');
Route::get('hr-guide', [HrDashboardController::class, 'guide'])->name('hr-dashboard.guide')->middleware('permission:hr.dashboard.view');
Route::resource('staff', StaffController::class); // Permissions are handled inside the controller methods
Route::post('staff/{staff}/documents', [StaffController::class, 'storeDocument'])->name('staff.documents.store')->middleware('permission:hr.staff.manage');
Route::delete('staff/{staff}/documents/{document}', [StaffController::class, 'destroyDocument'])->name('staff.documents.destroy')->middleware('permission:hr.staff.manage');
Route::get('staff/{staff}/documents/{document}/download', [StaffController::class, 'downloadDocument'])->name('staff.documents.download');

// Employee promotion / employment-event history
Route::post('staff/{staff}/employment-events', [EmploymentEventController::class, 'store'])->name('staff.employment-events.store')->middleware('permission:hr.promotion.manage');
Route::delete('staff/{staff}/employment-events/{employmentEvent}', [EmploymentEventController::class, 'destroy'])->name('staff.employment-events.destroy')->middleware('permission:hr.promotion.manage');
Route::post('staff/{staff}/update-password', [StaffController::class, 'updatePassword'])->name('staff.update-password')->middleware('permission:hr.staff.manage');
Route::post('staff/{staff}/send-credentials', [StaffController::class, 'sendCredentials'])->name('staff.send-credentials')->middleware('permission:hr.staff.manage');
Route::post('staff/{staff}/reset-device', [StaffController::class, 'resetDevice'])->name('staff.reset-device')->middleware('permission:hr.staff.manage');

// NEW: STAFF BULK UPLOAD ROUTES
Route::prefix('staff-bulk-upload')->name('staff.bulk-upload.')->middleware('permission:hr.staff.manage')->group(function () {
    Route::get('/', [BulkStaffController::class, 'create'])->name('create');
    Route::post('/', [BulkStaffController::class, 'store'])->name('store');
    Route::get('/template', [BulkStaffController::class, 'downloadTemplate'])->name('template');
    Route::get('/export', [BulkStaffController::class, 'exportStaff'])->name('export');
});

// NEW: STAFF BULK PHOTO UPLOAD (ZIP + CSV)
Route::prefix('staff-bulk-photo-upload')->name('staff.bulk-photo-upload.')->middleware('permission:hr.staff.manage')->group(function () {
    Route::get('/', [BulkStaffPhotoController::class, 'create'])->name('create');
    Route::post('/', [BulkStaffPhotoController::class, 'store'])->name('store');
    Route::get('/template', [BulkStaffPhotoController::class, 'downloadTemplate'])->name('template');
    Route::get('/sample-zip', [BulkStaffPhotoController::class, 'downloadSampleZip'])->name('sample-zip');
});

// NEW: STAFF BULK DOCUMENT UPLOAD (ZIP + CSV)
Route::prefix('staff-bulk-document-upload')->name('staff.bulk-document-upload.')->middleware('permission:hr.staff.manage')->group(function () {
    Route::get('/', [BulkStaffDocumentController::class, 'create'])->name('create');
    Route::post('/', [BulkStaffDocumentController::class, 'store'])->name('store');
    Route::get('/template', [BulkStaffDocumentController::class, 'downloadTemplate'])->name('template');
    Route::get('/sample-zip', [BulkStaffDocumentController::class, 'downloadSampleZip'])->name('sample-zip');
});

// Legacy staff ID card entry points — the pages now live in the ID Cards module
// (below). Kept so the HR tab, the HR dashboard button and old bookmarks land in
// the right place instead of 404-ing.
Route::get('staff-id-card', fn () => redirect()->route('school.id-cards.staff'))
    ->name('staff-id-card.index')->middleware('permission:hr.staff.manage');
Route::post('staff-id-card/generate', [StaffIdCardController::class, 'generate'])
    ->name('staff-id-card.generate')->middleware('permission:hr.staff.manage');

Route::resource('departments', DepartmentController::class)->except(['show', 'create', 'edit'])->middleware('permission:hr.staff.manage');
Route::resource('designations', DesignationController::class)->except(['show', 'create', 'edit'])->middleware('permission:hr.staff.manage');
Route::resource('leave-types', LeaveTypeController::class)->middleware('permission:hr.leave.approve');
Route::get('staff-attendance', [StaffAttendanceController::class, 'index'])->name('staff-attendance.index')->middleware('permission:hr.staff_attendance.manage');
Route::post('staff-attendance', [StaffAttendanceController::class, 'store'])->name('staff-attendance.store')->middleware('permission:hr.staff_attendance.manage');
Route::post('staff-attendance/update-detail', [StaffAttendanceController::class, 'updateDetail'])->name('staff-attendance.update-detail')->middleware('permission:hr.staff_attendance.manage');
Route::post('staff-attendance/clear', [StaffAttendanceController::class, 'clear'])->name('staff-attendance.clear')->middleware('permission:hr.staff_attendance.manage');
Route::resource('apply-leave', LeaveRequestController::class)->middleware('permission:hr.leave.apply');
Route::get('approve-leave', [ApproveLeaveController::class, 'index'])->name('approve-leave.index')->middleware('permission:hr.leave.approve');
Route::post('approve-leave/{leaveRequest}', [ApproveLeaveController::class, 'update'])->name('approve-leave.update')->middleware('permission:hr.leave.approve');
Route::get('staff-salary', [StaffSalaryController::class, 'index'])->name('staff-salary.index')->middleware('permission:hr.payroll.manage');
Route::post('staff-salary', [StaffSalaryController::class, 'store'])->name('staff-salary.store')->middleware('permission:hr.payroll.manage');

// Salary Templates routes
Route::resource('salary-templates', SalaryTemplateController::class)->except(['show'])->middleware('permission:hr.payroll.manage');
Route::get('salary-templates/{template}/json', [SalaryTemplateController::class, 'getJson'])->name('salary-templates.json')->middleware('permission:hr.payroll.manage');
Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index')->middleware('permission:hr.payroll.manage');
Route::post('payroll', [PayrollController::class, 'generate'])->name('payroll.generate')->middleware('permission:hr.payroll.manage');
Route::get('payroll-preview', [PayrollController::class, 'preview'])->name('payroll.preview')->middleware('permission:hr.payroll.manage');
Route::get('payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show')->middleware('permission:hr.payroll.manage');
Route::get('payroll-item/{payrollItem}/edit', [PayrollItemController::class, 'edit'])->name('payroll-item.edit')->middleware('permission:hr.payroll.manage');
Route::put('payroll-item/{payrollItem}', [PayrollItemController::class, 'update'])->name('payroll-item.update')->middleware('permission:hr.payroll.manage');
Route::get('payslip/{payrollItem}', [PayrollItemController::class, 'show'])->name('payslip.show'); // Staff access their own, so no middleware here
Route::get('payslip/{payrollItem}/pdf', [PayrollItemController::class, 'downloadPdf'])->name('payslip.pdf');
Route::post('payslip/{payrollItem}/pay', [PayrollItemController::class, 'markAsPaid'])->name('payslip.markAsPaid')->middleware('permission:hr.payroll.manage');

// HR / Payroll Settings (Weekly Offs, Saturday Pattern)
Route::get('hr-settings', [HrSettingController::class, 'index'])->name('hr-settings.index')->middleware('permission:hr.payroll.manage');
Route::get('hr-settings/preview', [HrSettingController::class, 'preview'])->name('hr-settings.preview')->middleware('permission:hr.leave.apply');
Route::put('hr-settings', [HrSettingController::class, 'update'])->name('hr-settings.update')->middleware('permission:hr.payroll.manage');

// Performance Appraisal routes
Route::resource('appraisal-cycles', AppraisalCycleController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:hr.appraisal.manage');
Route::resource('appraisal-criteria', AppraisalCriteriaController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:hr.appraisal.manage');
// NOTE: the custom `permission` middleware (App\Http\Middleware\CheckPermission) does not
// support the `a|b` OR syntax, so manage/review/owner authorization is handled inside the
// controller (AppraisalController) instead of via route middleware.
Route::get('appraisals', [AppraisalController::class, 'index'])->name('appraisals.index');
Route::post('appraisals/generate', [AppraisalController::class, 'generate'])->name('appraisals.generate')->middleware('permission:hr.appraisal.manage');
Route::get('appraisals/{appraisal}', [AppraisalController::class, 'show'])->name('appraisals.show');
Route::put('appraisals/{appraisal}', [AppraisalController::class, 'update'])->name('appraisals.update');
Route::post('appraisals/{appraisal}/submit', [AppraisalController::class, 'submit'])->name('appraisals.submit');
Route::post('appraisals/{appraisal}/acknowledge', [AppraisalController::class, 'acknowledge'])->name('appraisals.acknowledge');

// Employee Loans & Advances routes
Route::get('loans', [StaffLoanController::class, 'index'])->name('loans.index');
Route::get('loans/apply', [StaffLoanController::class, 'create'])->name('loans.create');
Route::post('loans', [StaffLoanController::class, 'store'])->name('loans.store');
Route::post('loans/{loan}/approve', [StaffLoanController::class, 'approve'])->name('loans.approve');
Route::post('loans/{loan}/reject', [StaffLoanController::class, 'reject'])->name('loans.reject');
Route::post('loans/{loan}/foreclose', [StaffLoanController::class, 'foreclose'])->name('loans.foreclose');


// == CERTIFICATES MODULE ==
Route::resource('certificate-templates', CertificateTemplateController::class)->middleware('permission:certificates.template.manage');
Route::get('generate-document', [GenerateDocumentController::class, 'index'])->name('generate-document.index')->middleware('permission:certificates.generate.manage');
Route::post('generate-document', [GenerateDocumentController::class, 'generate'])->name('generate-document.generate')->middleware('permission:certificates.generate.manage');
Route::post('generate-document/interactive', [GenerateDocumentController::class, 'processInteractiveGeneration'])->name('generate-document.interactive')->middleware('permission:certificates.generate.manage');

// == ID CARDS MODULE ==
// Its own front door for what the certificate engine could always do, because a
// feature nobody can find in the menu may as well not exist.
Route::prefix('id-cards')->name('id-cards.')->group(function () {
    Route::get('students', [StudentIdCardController::class, 'index'])
        ->name('students')->middleware('permission:certificates.generate.manage');
    Route::post('students/generate', [StudentIdCardController::class, 'generate'])
        ->name('students.generate')->middleware('permission:certificates.generate.manage');

    Route::get('staff', [StaffIdCardController::class, 'index'])
        ->name('staff')->middleware('permission:hr.staff.manage');
    Route::post('staff/generate', [StaffIdCardController::class, 'generate'])
        ->name('staff.generate')->middleware('permission:hr.staff.manage');

    Route::get('designs', [CardDesignController::class, 'index'])
        ->name('designs')->middleware('permission:certificates.template.manage');
});

// Card Designer Uploads library (Phase 4 E6) — school's own reusable logos/signatures (+ read-only globals).
Route::get('certificate-assets', [CardAssetController::class, 'index'])->name('certificate-assets.index')->middleware('permission:certificates.template.manage');
Route::get('certificate-assets/{asset}/data', [CardAssetController::class, 'data'])->name('certificate-assets.data')->middleware('permission:certificates.template.manage');
Route::post('certificate-assets', [CardAssetController::class, 'store'])->name('certificate-assets.store')->middleware('permission:certificates.template.manage');
Route::delete('certificate-assets/{asset}', [CardAssetController::class, 'destroy'])->name('certificate-assets.destroy')->middleware('permission:certificates.template.manage');


// == PARENT–TEACHER MEETINGS (PTM) MODULE ==
Route::prefix('ptm')->name('ptm.')->middleware('module:ptm')->group(function () {
    // Dashboard + guide (admin + teacher).
    Route::get('dashboard', [PtmDashboardController::class, 'index'])->name('dashboard')->middleware('permission:ptm.dashboard.view');
    Route::get('guide', [PtmDashboardController::class, 'guide'])->name('guide')->middleware('permission:ptm.dashboard.view');

    // Day-of recording: parent attendance + per-student remarks (admin + teacher).
    Route::middleware('permission:ptm.attendance.manage|ptm.remark.manage')->group(function () {
        Route::get('record', [PtmRecordController::class, 'index'])->name('record.index');
        Route::get('meetings/{meeting}/record', [PtmRecordController::class, 'show'])->name('record.show');
        Route::post('meetings/{meeting}/record', [PtmRecordController::class, 'save'])->name('record.save');
    });

    // Follow-up / action-plan board (admin + teacher, scoped).
    Route::middleware('permission:ptm.followup.manage')->group(function () {
        Route::get('followups', [PtmFollowupController::class, 'index'])->name('followups.index');
        Route::get('followups/roster', [PtmFollowupController::class, 'roster'])->name('followups.roster');
        Route::post('followups', [PtmFollowupController::class, 'store'])->name('followups.store');
        Route::put('followups/{followup}', [PtmFollowupController::class, 'update'])->name('followups.update');
        Route::delete('followups/{followup}', [PtmFollowupController::class, 'destroy'])->name('followups.destroy');
    });

    // Class-wise / student-wise reports + PDF (admin + teacher, scoped).
    Route::middleware('permission:ptm.report.view')->group(function () {
        Route::get('reports', [PtmReportController::class, 'index'])->name('reports.index');
        Route::get('reports/pdf', [PtmReportController::class, 'pdf'])->name('reports.pdf');
    });

    // Meeting scheduling + roster generation (ADMIN ONLY — controls billable invites).
    Route::middleware('permission:ptm.meeting.manage')->group(function () {
        Route::post('meetings/{meeting}/roster', [PtmMeetingController::class, 'generateRoster'])->name('meetings.roster');
        Route::post('meetings/{meeting}/invitations', [PtmMeetingController::class, 'sendInvitations'])->name('meetings.invitations');
        Route::resource('meetings', PtmMeetingController::class)->parameters(['meetings' => 'meeting']);
    });
});

// == STUDENT–TEACHER CHAT — TEACHER MESSAGING (web panel) ==
// No permission gate: access is decided by ChatService (needs a Staff profile
// + the school's chat toggles), exactly like the staff app.
Route::prefix('messages')->name('messages.')->middleware('module:chat')->group(function () {
    Route::get('/', [\App\Http\Controllers\School\ChatController::class, 'index'])->name('index');
    Route::get('threads', [\App\Http\Controllers\School\ChatController::class, 'threads'])->name('threads');
    Route::get('contacts', [\App\Http\Controllers\School\ChatController::class, 'contacts'])->name('contacts');
    Route::post('threads', [\App\Http\Controllers\School\ChatController::class, 'openThread'])->name('threads.open');
    Route::get('threads/{thread}/messages', [\App\Http\Controllers\School\ChatController::class, 'messages'])->name('threads.messages');
    Route::post('threads/{thread}/messages', [\App\Http\Controllers\School\ChatController::class, 'send'])->name('threads.send');
    Route::post('threads/{thread}/read', [\App\Http\Controllers\School\ChatController::class, 'markRead'])->name('threads.read');
    Route::post('{message}/unsend', [\App\Http\Controllers\School\ChatController::class, 'unsend'])->name('unsend');
});

// == STUDENT–TEACHER CHAT MODULE (admin oversight & moderation) ==
Route::prefix('chat')->name('chat.')->middleware(['module:chat', 'permission:chat.moderate'])->group(function () {
    Route::get('/', [\App\Http\Controllers\School\ChatModerationController::class, 'index'])->name('index');
    Route::get('reports', [\App\Http\Controllers\School\ChatModerationController::class, 'reports'])->name('reports');
    Route::post('reports/{report}', [\App\Http\Controllers\School\ChatModerationController::class, 'resolveReport'])->name('reports.resolve');
    Route::post('settings', [\App\Http\Controllers\School\ChatModerationController::class, 'updateSettings'])->name('settings');
    Route::get('threads/{thread}', [\App\Http\Controllers\School\ChatModerationController::class, 'show'])->name('show');
    Route::post('threads/{thread}/freeze', [\App\Http\Controllers\School\ChatModerationController::class, 'freeze'])->name('freeze');
    Route::post('threads/{thread}/unfreeze', [\App\Http\Controllers\School\ChatModerationController::class, 'unfreeze'])->name('unfreeze');
});

// == DIGITAL EVALUATION (ON-SCREEN MARKING / OSM) MODULE ==
Route::prefix('osm')->name('osm.')->middleware('module:digital_evaluation')->group(function () {
    // Dashboard + guide (admin + teacher).
    Route::get('dashboard', [OsmDashboardController::class, 'index'])->name('dashboard')->middleware('permission:osm.dashboard.view');
    Route::get('guide', [OsmDashboardController::class, 'guide'])->name('guide')->middleware('permission:osm.dashboard.view');

    // Secure answer-sheet file streaming (private disk). Reachable by evaluators,
    // moderators, report viewers, and admins — authorized inside the controller.
    Route::get('file/{answerSheet}', [OsmFileController::class, 'show'])
        ->name('file')->middleware('permission:osm.evaluate.manage|osm.report.view|osm.session.manage|osm.moderate.manage');
    Route::get('file/{answerSheet}/evaluated-pdf', [OsmFileController::class, 'evaluatedPdf'])
        ->name('file.evaluated-pdf')->middleware('permission:osm.evaluate.manage|osm.report.view|osm.session.manage|osm.moderate.manage');

    // Answer-sheet upload (admin + teacher, scoped to allotment).
    Route::middleware('permission:osm.upload.manage')->group(function () {
        Route::post('sessions/{session}/upload-sheets', [OsmUploadController::class, 'store'])->name('sessions.upload-sheets');
    });

    // Evaluator workspace (admin + teacher own assignments).
    Route::middleware('permission:osm.evaluate.manage')->group(function () {
        Route::get('evaluate', [OsmEvaluateController::class, 'index'])->name('evaluate.index');
        Route::get('evaluate/{answerSheet}', [OsmEvaluateController::class, 'start'])->name('evaluate.start');
        Route::post('evaluate/{answerSheet}/mark', [OsmEvaluateController::class, 'saveMark'])->name('evaluate.save-mark');
        Route::post('evaluate/{answerSheet}/finish', [OsmEvaluateController::class, 'finishPaper'])->name('evaluate.finish');
        Route::post('evaluate/{answerSheet}/reject', [OsmEvaluateController::class, 'rejectPaper'])->name('evaluate.reject');
        // Annotations (Phase 2): load + full-page replace (debounced client-side).
        Route::get('evaluate/{answerSheet}/annotations', [OsmEvaluateController::class, 'annotations'])->name('evaluate.annotations');
        Route::post('evaluate/{answerSheet}/annotations', [OsmEvaluateController::class, 'saveAnnotations'])->name('evaluate.save-annotations');
    });

    // Moderation (Phase 3 — head examiner reviews/overrides; admin by default).
    Route::middleware('permission:osm.moderate.manage')->group(function () {
        Route::get('moderation', [OsmModerationController::class, 'index'])->name('moderation.index');
        Route::get('moderation/{answerSheet}', [OsmModerationController::class, 'review'])->name('moderation.review');
        Route::post('moderation/{answerSheet}/approve', [OsmModerationController::class, 'approve'])->name('moderation.approve');
        Route::post('moderation/{answerSheet}/override', [OsmModerationController::class, 'override'])->name('moderation.override');
    });

    // Reports (admin + teacher, scoped).
    Route::middleware('permission:osm.report.view')->group(function () {
        Route::get('reports', [OsmReportController::class, 'index'])->name('reports.index');
        Route::get('reports/pdf', [OsmReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('reports/student/{answerSheet}', [OsmReportController::class, 'studentResult'])->name('reports.student');
        Route::get('reports/evaluator/{session}', [OsmReportController::class, 'evaluatorReport'])->name('reports.evaluator');
        Route::get('reports/analytics/{session}', [OsmAnalyticsController::class, 'show'])->name('reports.analytics');
    });

    // Session management (ADMIN ONLY — create sessions, configure paper, assign evaluators).
    Route::middleware('permission:osm.session.manage')->group(function () {
        Route::post('sessions/{session}/questions', [OsmSessionController::class, 'configureQuestions'])->name('sessions.questions');
        Route::post('sessions/{session}/assign-evaluators', [OsmSessionController::class, 'assignEvaluators'])->name('sessions.assign-evaluators');
        Route::post('sessions/{session}/sync-marks', [OsmSessionController::class, 'syncMarks'])->name('sessions.sync-marks');
        Route::resource('sessions', OsmSessionController::class)->parameters(['sessions' => 'session']);
    });
});

// == LESSON PLANNER MODULE ==
Route::prefix('lesson-plans')->name('lesson-plans.')->middleware('module:lesson_plan')->group(function () {
    // Dashboard + guide (admin + teacher + HOD).
    Route::get('dashboard', [LessonPlanDashboardController::class, 'index'])->name('dashboard')->middleware('permission:lesson_plan.dashboard.view');
    Route::get('guide', [LessonPlanDashboardController::class, 'guide'])->name('guide')->middleware('permission:lesson_plan.dashboard.view');

    // Teacher authoring: draft → submit, clone, and the form's AJAX helpers.
    Route::middleware('permission:lesson_plan.plan.manage')->group(function () {
        Route::get('options/subjects', [LessonPlanController::class, 'subjects'])->name('options.subjects');
        Route::get('options/topics', [LessonPlanController::class, 'topics'])->name('options.topics');
        Route::get('options/periods', [LessonPlanController::class, 'periods'])->name('options.periods');

        Route::post('plans/{lessonPlan}/submit', [LessonPlanController::class, 'submit'])->name('plans.submit');
        Route::post('plans/{lessonPlan}/clone', [LessonPlanController::class, 'clone'])->name('plans.clone');

        Route::resource('plans', LessonPlanController::class)->parameters(['plans' => 'lessonPlan']);
    });

    // HOD review queue (scoped to plans routed to this head via hod_id).
    Route::middleware('permission:lesson_plan.review')->group(function () {
        Route::get('review', [LessonPlanReviewController::class, 'index'])->name('review.index');
        Route::get('review/{lessonPlan}', [LessonPlanReviewController::class, 'show'])->name('review.show');
        Route::put('review/{lessonPlan}', [LessonPlanReviewController::class, 'update'])->name('review.update');
    });

    // Principal / admin approval queue (school-wide), with bulk approve.
    Route::middleware('permission:lesson_plan.approve')->group(function () {
        Route::get('approvals', [LessonPlanApprovalController::class, 'index'])->name('approvals.index');
        Route::post('approvals/bulk', [LessonPlanApprovalController::class, 'bulkApprove'])->name('approvals.bulk');
        Route::get('approvals/{lessonPlan}', [LessonPlanApprovalController::class, 'show'])->name('approvals.show');
        Route::put('approvals/{lessonPlan}', [LessonPlanApprovalController::class, 'update'])->name('approvals.update');
    });

    // Post-week coverage reconciliation (teacher own; admin any).
    Route::middleware('permission:lesson_plan.coverage.manage')->group(function () {
        Route::get('coverage', [LessonPlanCoverageController::class, 'index'])->name('coverage.index');
        Route::get('coverage/{lessonPlan}', [LessonPlanCoverageController::class, 'show'])->name('coverage.show');
        Route::put('coverage/{lessonPlan}', [LessonPlanCoverageController::class, 'save'])->name('coverage.save');
    });

    // Syllabus-completion reports + PDF.
    Route::middleware('permission:lesson_plan.report.view')->group(function () {
        Route::get('reports', [LessonPlanReportController::class, 'index'])->name('reports.index');
        Route::get('reports/pdf', [LessonPlanReportController::class, 'pdf'])->name('reports.pdf');
    });

    // Admin configuration: HOD step, department-head mapping, reminder schedule.
    Route::middleware('permission:lesson_plan.settings.manage')->group(function () {
        Route::get('settings', [LessonPlanSettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [LessonPlanSettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/department-heads', [LessonPlanSettingsController::class, 'storeDepartmentHead'])->name('settings.department-heads.store');
        Route::delete('settings/department-heads/{departmentHead}', [LessonPlanSettingsController::class, 'destroyDepartmentHead'])->name('settings.department-heads.destroy');
    });
});

// == EXAMINATIONS MODULE (CONTINUED) ==
Route::get('exams-dashboard', [ExamDashboardController::class, 'index'])->name('exams-dashboard.index')->middleware('permission:exam.dashboard.view');
Route::get('exams-guide', [ExamDashboardController::class, 'guide'])->name('exams-dashboard.guide')->middleware('permission:exam.dashboard.view');
Route::get('admit-cards', [AdmitCardController::class, 'index'])->name('admit-cards.index')->middleware('permission:exam.setup.manage');
Route::post('admit-cards/download', [AdmitCardController::class, 'download'])->name('admit-cards.download')->middleware('permission:exam.setup.manage');
Route::post('admit-cards/toggle-hold', [AdmitCardController::class, 'toggleHold'])->name('admit-cards.toggle-hold')->middleware('permission:exam.admit_card.manage');
// Whole-class PDF, rendered off the request (large classes time out a browser print).
Route::post('admit-cards/bulk-download-queued', [AdmitCardController::class, 'bulkDownloadQueued'])->name('admit-cards.bulk-download-queued')->middleware('permission:exam.setup.manage');
Route::get('admit-cards/bulk-download-file', [AdmitCardController::class, 'downloadBulkFile'])->name('admit-cards.bulk-download.file')->middleware('permission:exam.setup.manage');
// Per-exam admit card release & lock settings (Phase 1)
Route::get('exams/{exam}/admit-card-settings', [ExamAdmitCardSettingController::class, 'edit'])->name('exams.admit-card-settings.edit')->middleware('permission:exam.admit_card.manage');
Route::put('exams/{exam}/admit-card-settings', [ExamAdmitCardSettingController::class, 'update'])->name('exams.admit-card-settings.update')->middleware('permission:exam.admit_card.manage');
// Design preview — renders the chosen admit card design against a real student,
// ignoring the release/fee gate. Office-only, same permission as the settings page.
Route::get('exams/{exam}/admit-card-settings/preview', [ExamAdmitCardSettingController::class, 'preview'])->name('exams.admit-card-settings.preview')->middleware('permission:exam.admit_card.manage');
// Result analytics (Phase 4)
Route::get('exam-analytics', [ExamResultAnalyticsController::class, 'index'])->name('exam-analytics.index')->middleware('permission:exam.marksheet.generate');
Route::post('exam-analytics/merit-pdf', [ExamResultAnalyticsController::class, 'exportMeritList'])->name('exam-analytics.merit-pdf')->middleware('permission:exam.marksheet.generate');
// Per-exam result release & restriction settings (Phase 2)
Route::get('exams/{exam}/result-settings', [ExamResultSettingController::class, 'edit'])->name('exams.result-settings.edit')->middleware('permission:exam.result.publish');
Route::put('exams/{exam}/result-settings', [ExamResultSettingController::class, 'update'])->name('exams.result-settings.update')->middleware('permission:exam.result.publish');
Route::post('exams/{exam}/result-settings/recompute', [ExamResultSettingController::class, 'recompute'])->name('exams.result-settings.recompute')->middleware('permission:exam.result.publish');
Route::post('exams/{exam}/result-settings/toggle-hold', [ExamResultSettingController::class, 'toggleHold'])->name('exams.result-settings.toggle-hold')->middleware('permission:exam.result.publish');
// Datesheet Manager — a publishable view over ExamSchedule (T2.2). Registered
// before the exams resource so the 3-segment datesheet paths are unambiguous.
Route::middleware('permission:exam.datesheet.manage')->group(function () {
    Route::get('datesheets', [DatesheetController::class, 'index'])->name('datesheets.index');
    Route::get('exams/{exam}/datesheet', [DatesheetController::class, 'show'])->name('datesheets.show');
    Route::get('exams/{exam}/datesheet/print', [DatesheetController::class, 'print'])->name('datesheets.print');
    Route::post('exams/{exam}/datesheet/publish', [DatesheetController::class, 'publish'])->name('datesheets.publish');
    Route::delete('exams/{exam}/datesheet/{publication}', [DatesheetController::class, 'withdraw'])->name('datesheets.withdraw');
});
Route::resource('exams', ExamController::class)->middleware('permission:exam.setup.manage');
Route::get('exam-schedule', [ExamScheduleController::class, 'index'])->name('exam-schedule.index')->middleware('permission:exam.schedule.manage');
Route::post('exam-schedule', [ExamScheduleController::class, 'store'])->name('exam-schedule.store')->middleware('permission:exam.schedule.manage');
Route::get('exam-marks/entry', [ExamMarksController::class, 'entry'])->name('exam-marks.entry')->middleware('permission:exam.marks.entry');
Route::get('exam-marks/data', [ExamMarksController::class, 'marksData'])->name('exam-marks.data')->middleware('permission:exam.marks.entry');
Route::get('exam-marks/get-subjects', [ExamMarksController::class, 'getSubjects'])->name('exam-marks.get-subjects')->middleware('permission:exam.marks.entry');
Route::post('exam-marks/save-ajax', [ExamMarksController::class, 'saveAjax'])->name('exam-marks.save-ajax')->middleware('permission:exam.marks.entry');
Route::post('exam-marks/submit', [ExamMarksController::class, 'submit'])->name('exam-marks.submit')->middleware('permission:exam.marks.entry');
Route::post('exam-marks/lock', [ExamMarksController::class, 'lock'])->name('exam-marks.lock')->middleware('permission:exam.marks.lock');
Route::post('exam-marks/unlock', [ExamMarksController::class, 'unlock'])->name('exam-marks.unlock')->middleware('permission:exam.marks.lock');
Route::get('exam-marks/export-template', [ExamMarksController::class, 'exportTemplate'])->name('exam-marks.export-template')->middleware('permission:exam.marks.entry');
Route::post('exam-marks/import', [ExamMarksController::class, 'importMarks'])->name('exam-marks.import')->middleware('permission:exam.marks.entry');
Route::get('marksheet', [MarkSheetController::class, 'index'])->name('marksheet.index')->middleware('permission:exam.marksheet.generate');
Route::match(['get', 'post'], 'marksheet/generate', [MarkSheetController::class, 'generate'])->name('marksheet.generate')->middleware('permission:exam.marksheet.generate');
Route::post('marksheet/download', [MarkSheetController::class, 'download'])->name('marksheet.download')->middleware('permission:exam.marksheet.generate');
Route::get('marksheet/upload', [UploadedMarksheetController::class, 'create'])->name('marksheet.upload')->middleware('permission:exam.marksheet.upload');
Route::post('marksheet/upload', [UploadedMarksheetController::class, 'store'])->name('marksheet.upload.store')->middleware('permission:exam.marksheet.upload');
Route::get('marksheet/upload-list', [UploadedMarksheetController::class, 'index'])->name('marksheet.upload.list')->middleware('permission:exam.marksheet.upload');
Route::post('marksheet/upload/{marksheet}/toggle-publish', [UploadedMarksheetController::class, 'togglePublish'])->name('marksheet.upload.toggle-publish')->middleware('permission:exam.marksheet.upload');
Route::delete('marksheet/upload/{marksheet}', [UploadedMarksheetController::class, 'destroy'])->name('marksheet.upload.destroy')->middleware('permission:exam.marksheet.upload');
// Guided exam setup wizard — presets that generate the whole mark-distribution
// grid (class × subject × component) in one shot for non-technical schools.
Route::prefix('exam-setup-wizard')->name('exam-setup-wizard.')->middleware('permission:exam.setup.manage')->group(function () {
    Route::get('/', [ExamSetupWizardController::class, 'index'])->name('index');
    Route::post('/preview', [ExamSetupWizardController::class, 'preview'])->name('preview');
    Route::post('/', [ExamSetupWizardController::class, 'store'])->name('store');
});

Route::resource('exam-types', ExamTypeController::class)->middleware('permission:exam.setup.manage');
Route::resource('grades', GradeController::class)->middleware('permission:exam.setup.manage');
Route::resource('cocurricular-areas', CocurricularAreaController::class)->middleware('permission:exam.setup.manage');
Route::get('cocurricular-grades', [StudentCocurricularGradeController::class, 'index'])->name('cocurricular-grades.index')->middleware('permission:exam.marks.entry');
Route::post('cocurricular-grades', [StudentCocurricularGradeController::class, 'store'])->name('cocurricular-grades.store')->middleware('permission:exam.marks.entry');
Route::get('marksheet-remarks', [StudentReportRemarkController::class, 'index'])->name('marksheet-remarks.index')->middleware('permission:exam.marks.entry');
Route::post('marksheet-remarks', [StudentReportRemarkController::class, 'store'])->name('marksheet-remarks.store')->middleware('permission:exam.marks.entry');
Route::resource('report-card-setups', ReportCardSetupController::class)->middleware('permission:exam.marksheet.generate');
Route::post('report-card-setups/{reportCardSetup}/publish', [ReportCardSetupController::class, 'publish'])->name('report-card-setups.publish')->middleware('permission:exam.marksheet.generate');
Route::post('report-card-setups/{reportCardSetup}/unpublish', [ReportCardSetupController::class, 'unpublish'])->name('report-card-setups.unpublish')->middleware('permission:exam.marksheet.generate');
// Designer API routes — context-aware column config
Route::get('report-card-setups/{reportCardSetup}/designer-data', [ReportCardSetupController::class, 'designerData'])->name('report-card-setups.designer-data')->middleware('permission:exam.marksheet.generate');
Route::post('report-card-setups/{reportCardSetup}/column-config', [ReportCardSetupController::class, 'saveColumnConfig'])->name('report-card-setups.save-column-config')->middleware('permission:exam.marksheet.generate');
// Queued bulk download (replaces direct Browsershot loop)
Route::post('marksheet/bulk-download', [MarkSheetController::class, 'bulkDownload'])->name('marksheet.bulk-download')->middleware('permission:exam.marksheet.generate');
Route::post('marksheet/bulk-download-queued', [MarkSheetController::class, 'bulkDownloadQueued'])->name('marksheet.bulk-download-queued')->middleware('permission:exam.marksheet.generate');
// File serve route — called from the notification link sent by GenerateBulkMarksheetJob
Route::get('marksheet/bulk-download-file', [MarkSheetController::class, 'downloadBulkFile'])->name('marksheet.bulk-download.file')->middleware('permission:exam.marksheet.generate');

// == STUDY CENTER MODULE ==
Route::prefix('study-center')->name('study-center.')->middleware('module:study_center')->group(function () {
    Route::get('/', [StudyCenterDashboardController::class, 'index'])->name('dashboard')->middleware('permission:study.syllabus.manage');
    Route::get('guide', [StudyCenterDashboardController::class, 'guide'])->name('guide')->middleware('permission:study.syllabus.manage');
    Route::resource('syllabus', SyllabusController::class)->parameters(['syllabus' => 'syllabus'])->middleware('permission:study.syllabus.manage');
    Route::resource('materials', StudyMaterialController::class)->middleware('permission:study.material.manage');

    Route::get('homework/data', [HomeworkController::class, 'getData'])->name('homework.data');
    Route::get('homework/stats', [HomeworkController::class, 'getStats'])->name('homework.stats');
    Route::resource('homework', HomeworkController::class)->middleware('permission:study.homework.manage');
    Route::get('homework/{homework}/submissions', [HomeworkController::class, 'showSubmissions'])->name('homework.submissions')->middleware('permission:study.homework.manage');
    Route::post('homework/submissions/{homework_submission}/evaluate', [HomeworkController::class, 'evaluateSubmission'])->name('homework.submissions.evaluate')->middleware('permission:study.homework.manage');
    Route::post('homework/{homework}/submissions/batch-evaluate', [HomeworkController::class, 'batchEvaluateSubmission'])->name('homework.submissions.batch-evaluate')->middleware('permission:study.homework.manage');
    Route::get('get-syllabus-topics/{subject}', [SyllabusController::class, 'getTopicsBySubject'])->name('syllabus.topics-by-subject');
    Route::get('get-materials-by-subject/{subject}', [StudyMaterialController::class, 'getMaterialsBySubject'])->name('materials.by-subject');

    // Classwork routes
    Route::get('classwork/data', [ClassworkController::class, 'getData'])->name('classwork.data');
    Route::resource('classwork', ClassworkController::class)->middleware('permission:study.classwork.manage');
});

// == LIVE CLASS MODULE ==
// Own module gate + granular permissions. URL/name prefixes kept as
// `study-center.live-classes.*` so existing route() references stay valid;
// gating moved off study_center onto the dedicated live_class module.
Route::prefix('study-center')->name('study-center.')->middleware('module:live_class')->group(function () {
    // Read/view surface
    Route::get('live-classes/events', [LiveClassController::class, 'calendarEvents'])->name('live-classes.events')->middleware('permission:live_class.view');
    Route::get('live-classes/{live_class}/room', [LiveClassController::class, 'room'])->name('live-classes.room')->middleware('permission:live_class.view');
    Route::get('live-classes/{live_class}/attendance', [LiveClassController::class, 'attendance'])->name('live-classes.attendance')->middleware('permission:live_class.reports');
    Route::get('live-classes/{live_class}/attendance/export', [LiveClassController::class, 'exportAttendance'])->name('live-classes.attendance.export')->middleware('permission:live_class.reports');

    // Attendance capture (any joined participant with view access)
    Route::post('live-classes/{live_class}/attendance/join', [LiveClassController::class, 'recordJoin'])->name('live-classes.attendance.join')->middleware('permission:live_class.view');
    Route::post('live-classes/{live_class}/attendance/leave', [LiveClassController::class, 'recordLeave'])->name('live-classes.attendance.leave')->middleware('permission:live_class.view');

    // Provider settings (per-school Zoom/Meet/Jitsi config) — static path before the {live_class} routes
    Route::get('live-classes/settings', [LiveClassSettingsController::class, 'index'])->name('live-classes.settings')->middleware('permission:live_class.settings');
    Route::put('live-classes/settings', [LiveClassSettingsController::class, 'update'])->name('live-classes.settings.update')->middleware('permission:live_class.settings');

    // List view — read-only roles (principal/coordinator) can see classes without edit rights
    Route::get('live-classes', [LiveClassController::class, 'index'])->name('live-classes.index')->middleware('permission:live_class.view');

    // Manage surface (teacher manages own; admin manages all — ownership enforced in controller)
    Route::post('live-classes/{live_class}/start', [LiveClassController::class, 'startClass'])->name('live-classes.start')->middleware('permission:live_class.manage_own');
    Route::post('live-classes/{live_class}/end', [LiveClassController::class, 'endClass'])->name('live-classes.end')->middleware('permission:live_class.manage_own');
    Route::post('live-classes/{live_class}/attendance/manual', [LiveClassController::class, 'manualAttendance'])->name('live-classes.attendance.manual')->middleware('permission:live_class.reports');
    Route::resource('live-classes', LiveClassController::class)->except(['index', 'show'])->middleware('permission:live_class.manage_own');
});


// == KNOWLEDGE BASE MODULE ==
use App\Http\Controllers\School\KnowledgeBase\CategoryController as KBCategoryController;
use App\Http\Controllers\School\KnowledgeBase\ArticleController as KBArticleController;
use App\Http\Controllers\School\KnowledgeBase\ChatbotController as KBChatbotController;

Route::prefix('knowledge-base')->name('knowledge-base.')->middleware('module:knowledge_base')->group(function () {
    Route::resource('categories', KBCategoryController::class)->except(['show']);
    Route::post('categories/reorder', [KBCategoryController::class, 'reorder'])->name('categories.reorder');
    Route::get('articles/data', [KBArticleController::class, 'getData'])->name('articles.data');
    Route::resource('articles', KBArticleController::class);
    Route::post('articles/{article}/feedback', [KBArticleController::class, 'feedback'])->name('articles.feedback');

    // Chatbot
    Route::get('chatbot', [KBChatbotController::class, 'index'])->name('chatbot.index');
    Route::post('chatbot/send', [KBChatbotController::class, 'sendMessage'])->name('chatbot.send');
    Route::post('chatbot/proxy', [KBChatbotController::class, 'proxyToAi'])->name('chatbot.proxy'); // NEW: For Gemini Integration
    Route::get('chatbot/{conversation}/history', [KBChatbotController::class, 'getHistory'])->name('chatbot.history');
    Route::post('chatbot/feedback', [KBChatbotController::class, 'feedback'])->name('chatbot.feedback');
    Route::post('chatbot/new', [KBChatbotController::class, 'newConversation'])->name('chatbot.new');
    Route::get('chatbot/my-usage', [KBChatbotController::class, 'getMyUsage'])->name('chatbot.usage');
    Route::get('chatbot/available-models', [KBChatbotController::class, 'getAvailableModels'])->name('chatbot.available-models');
});


// == ACCOUNTS MODULE ==
Route::prefix('accounts')->name('accounts.')->middleware('module:accounts')->group(function () {
    Route::resource('income-heads', IncomeHeadController::class)->middleware('permission:accounts.income.manage');
    Route::resource('expense-heads', ExpenseHeadController::class)->middleware('permission:accounts.expense.manage');
    Route::resource('incomes', IncomeController::class)->middleware('permission:accounts.income.manage');
    Route::resource('expenses', ExpenseController::class)->middleware('permission:accounts.expense.manage');
});

// == ACCOUNTING (Double-Entry) MODULE ==
Route::prefix('accounting')->name('accounting.')->group(function () {
    Route::get('dashboard', [\App\Http\Controllers\School\Accounting\AccountsDashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:accounting.dashboard.view');
    Route::get('guide', [\App\Http\Controllers\School\Accounting\AccountsDashboardController::class, 'guide'])
        ->name('guide')->middleware('permission:accounting.dashboard.view');
    Route::get('chart-of-accounts', [\App\Http\Controllers\School\Accounting\ChartOfAccountsController::class, 'index'])
        ->name('chart-of-accounts.index')->middleware('permission:accounting.chart_of_accounts.view');
    Route::get('day-book', [\App\Http\Controllers\School\Accounting\DayBookController::class, 'index'])
        ->name('day-book.index')->middleware('permission:accounting.day_book.view');
});


// == TRANSPORT MODULE ==
Route::prefix('transport')->name('transport.')->middleware(['permission:transport.manage', 'module:transport'])->group(function () {
    Route::get('dashboard', [VehicleController::class, 'dashboard'])->name('dashboard');
    Route::get('guide', [VehicleController::class, 'guide'])->name('guide');
    Route::get('fleet-locations', [VehicleController::class, 'getFleetLocations'])->name('fleet-locations');
    
    Route::resource('routes', TransportRouteController::class);
    Route::resource('vehicles', VehicleController::class);

    // Live Operations — today's runs, delays and silent buses.
    Route::get('live', [\App\Http\Controllers\School\Transport\LiveOperationsController::class, 'index'])->name('live.index');
    Route::get('live/data', [\App\Http\Controllers\School\Transport\LiveOperationsController::class, 'data'])->name('live.data');
    Route::post('live/incidents/{incident}', [\App\Http\Controllers\School\Transport\LiveOperationsController::class, 'updateIncident'])->name('live.incident.update');

    // Route timetable (when a route actually runs) — nested, since a schedule
    // is meaningless without its route.
    Route::post('routes/{route}/schedules', [\App\Http\Controllers\School\Transport\RouteScheduleController::class, 'store'])->name('routes.schedules.store');
    Route::put('schedules/{schedule}', [\App\Http\Controllers\School\Transport\RouteScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('schedules/{schedule}', [\App\Http\Controllers\School\Transport\RouteScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Driver identities (Driver ID + PIN sign-in for the driver app).
    // Gated on its own permission: managing who can sign in to a bus is a
    // different job from editing routes and fares.
    Route::post('drivers/{driver}/enrolment', [\App\Http\Controllers\School\Transport\DriverController::class, 'regenerateEnrolment'])->name('drivers.enrolment');
    Route::post('drivers/{driver}/reset-pin', [\App\Http\Controllers\School\Transport\DriverController::class, 'resetPin'])->name('drivers.reset-pin');
    Route::delete('drivers/{driver}/devices/{device}', [\App\Http\Controllers\School\Transport\DriverController::class, 'revokeDevice'])->name('drivers.devices.revoke');
    Route::resource('drivers', \App\Http\Controllers\School\Transport\DriverController::class);
    Route::post('routes/{route}/stops', [RouteStopController::class, 'store'])->name('routes.stops.store');
    Route::put('stops/{stop}', [RouteStopController::class, 'update'])->name('stops.update');
    Route::delete('stops/{stop}', [RouteStopController::class, 'destroy'])->name('stops.destroy');
    Route::post('routes/{route}/assign', [StudentTransportController::class, 'store'])->name('routes.students.assign');
    Route::delete('assignments/{assignment}', [StudentTransportController::class, 'destroy'])->name('routes.students.unassign');
    Route::get('tracking', [VehicleMapController::class, 'index'])->name('tracking.index');
    Route::get('tracking/location/{vehicleId}', [VehicleMapController::class, 'getLatestLocation'])->name('tracking.location');
    Route::get('tracking/timeline', [TripTimelineController::class, 'index'])->name('tracking.timeline');
    Route::get('tracking/timeline/data', [TripTimelineController::class, 'getData'])->name('tracking.timeline.data');
    Route::get('tracking/{vehicle}', [VehicleMapController::class, 'show'])->name('tracking.show');
    Route::post('vehicles/generate-api-token', [VehicleController::class, 'generateApiToken'])->name('vehicles.generate-api-token');

    // Vehicle paperwork (plan §4.7). Nested under the bus for create, flat for
    // edit/delete — a document id is already unique.
    Route::get('documents', [\App\Http\Controllers\School\Transport\VehicleDocumentController::class, 'index'])->name('vehicle-documents.index');
    Route::post('vehicles/{vehicle}/documents', [\App\Http\Controllers\School\Transport\VehicleDocumentController::class, 'store'])->name('vehicle-documents.store');
    Route::put('documents/{document}', [\App\Http\Controllers\School\Transport\VehicleDocumentController::class, 'update'])->name('vehicle-documents.update');
    Route::delete('documents/{document}', [\App\Http\Controllers\School\Transport\VehicleDocumentController::class, 'destroy'])->name('vehicle-documents.destroy');

    // Boarding register — the record of what actually happened on the buses,
    // and the page the attendance conversion is driven from.
    Route::get('reports/boarding', [\App\Http\Controllers\School\Transport\BoardingRegisterController::class, 'index'])->name('reports.boarding');
    Route::get('reports/boarding/export', [\App\Http\Controllers\School\Transport\BoardingRegisterController::class, 'exportCsv'])->name('reports.boarding.export');
    Route::post('reports/boarding/attendance', [\App\Http\Controllers\School\Transport\BoardingRegisterController::class, 'toAttendance'])->name('reports.boarding.to-attendance');

    // Transport Fee Profile Settings
    Route::get('fee-settings', [TransportFeeProfileController::class, 'edit'])->name('fee-settings.edit');
    Route::put('fee-settings', [TransportFeeProfileController::class, 'update'])->name('fee-settings.update');
});


// == LIBRARY MODULE ==
Route::prefix('library')->name('library.')->middleware(['permission:library.manage', 'module:library'])->group(function () {
    // Dashboard
    Route::get('dashboard', [LibraryBookController::class, 'dashboard'])->name('dashboard');
    Route::get('guide', [LibraryBookController::class, 'guide'])->name('guide');

    Route::resource('categories', BookCategoryController::class)->except(['show', 'create', 'edit']);
    Route::get('books/template', [LibraryBookController::class, 'downloadTemplate'])->name('books.bulk.template');
    Route::get('books/data', [LibraryBookController::class, 'getData'])->name('books.data');
    Route::get('books/bulk', [LibraryBookController::class, 'bulkUpload'])->name('books.bulk');
    Route::post('books/bulk', [LibraryBookController::class, 'storeBulkUpload'])->name('books.bulk.store');
    Route::get('books/fetch-isbn', [LibraryBookController::class, 'fetchFromGoogleBooks'])->name('books.fetch-isbn');
    Route::get('books/barcodes', [LibraryBookController::class, 'printBarcodes'])->name('books.barcodes');
    Route::get('requests', [LibraryBookController::class, 'requests'])->name('requests.index');
    Route::post('requests/{id}', [LibraryBookController::class, 'updateRequest'])->name('requests.update');
    Route::resource('books', LibraryBookController::class);
    Route::get('issue-return/rapid', [BookIssueController::class, 'rapid'])->name('issue-return.rapid');
    Route::post('issue-return/rapid/process', [BookIssueController::class, 'processRapidScan'])->name('issue-return.rapid.process');
    Route::get('issue-return', [BookIssueController::class, 'index'])->name('issue-return.index');
    Route::post('issue-return', [BookIssueController::class, 'store'])->name('issue-return.store');
    Route::put('issue-return/{issue}', [BookIssueController::class, 'update'])->name('issue-return.update');
});


// == HOSTEL MODULE ==
Route::prefix('hostel')->name('hostel.')->middleware(['permission:hostel.manage', 'module:hostel'])->group(function () {
    Route::get('/dashboard', [HostelDashboardController::class, 'index'])->name('dashboard');
    Route::get('/guide', [HostelDashboardController::class, 'guide'])->name('guide');
    Route::resource('hostels', HostelController::class)->except(['show']);
    Route::resource('room-types', RoomTypeController::class);
    Route::resource('rooms', HostelRoomController::class)->except(['show', 'create', 'edit']);
    Route::get('allocations', [AllocationController::class, 'index'])->name('allocations.index');
    Route::post('allocations', [AllocationController::class, 'store'])->name('allocations.store');
    Route::delete('allocations/{allocation}', [AllocationController::class, 'destroy'])->name('allocations.destroy');
});


// == ONLINE EXAM MODULE ==
Route::prefix('online-exam')->name('online-exam.')->middleware('module:online_exam')->group(function () {
    // The module's landing page. Declared first so it is never shadowed by a
    // resource route's {id} segment.
    Route::get('dashboard', [OnlineExamDashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('permission:exam.online_exam.manage');

    // The illustrated "how this works" page.
    Route::get('guide', [OnlineExamDashboardController::class, 'guide'])
        ->name('guide')
        ->middleware('permission:exam.online_exam.manage');

    // --- FIX: Define specific routes BEFORE the resource route ---

    // NEW: Bulk Question Upload Routes
    Route::get('question-bank/bulk-upload', [QuestionBankController::class, 'createBulkUpload'])->name('question-bank.bulk-upload.create');
    Route::post('question-bank/bulk-upload', [QuestionBankController::class, 'storeBulkUpload'])->name('question-bank.bulk-upload.store');
    Route::get('question-bank/bulk-upload/template', [QuestionBankController::class, 'downloadTemplate'])->name('question-bank.bulk-upload.template');
    // --- END NEW ROUTES ---

    // Now define the resource route
    Route::get('question-bank/data', [QuestionBankController::class, 'getData'])->name('question-bank.data');
    Route::post('question-bank/bulk-difficulty', [QuestionBankController::class, 'bulkDifficulty'])->name('question-bank.bulk-difficulty')->middleware('permission:exam.online_exam.settings');
    Route::post('question-bank/{questionBank}/clone', [QuestionBankController::class, 'clone'])->name('question-bank.clone')->middleware('permission:exam.online_exam.settings');
    // Publish a draft / pull one back, without opening the full editor.
    Route::post('question-bank/{questionBank}/toggle-state', [QuestionBankController::class, 'toggleState'])->name('question-bank.toggle-state')->middleware('permission:exam.online_exam.settings');
    Route::resource('question-bank', QuestionBankController::class)->middleware('permission:exam.online_exam.settings');

    // Chapters & topics. Before this, a topic could only appear as a side effect
    // of a CSV bulk upload, which left the picker on the question form empty and
    // the whole adaptive-practice ladder inert.
    Route::prefix('question-topics')->name('question-topics.')
        ->middleware('permission:exam.online_exam.settings')
        ->group(function () {
            Route::get('/', [QuestionTopicController::class, 'index'])->name('index');
            Route::post('/', [QuestionTopicController::class, 'store'])->name('store');
            Route::put('{question_topic}', [QuestionTopicController::class, 'update'])->name('update');
            Route::delete('{question_topic}', [QuestionTopicController::class, 'destroy'])->name('destroy');
            Route::post('{question_topic}/reassign', [QuestionTopicController::class, 'reassign'])->name('reassign');
        });

    // Quick Setup drawer: scaffold an empty draft, then hand off to the builder.
    // Declared before the resource route so 'quick' isn't swallowed as a {manage_exam} id.
    Route::post('manage-exams/quick', [OnlineExamController::class, 'quickStore'])->name('manage-exams.quick')->middleware('permission:exam.online_exam.manage');

    Route::resource('manage-exams', OnlineExamController::class)->except(['show', 'edit', 'update'])->middleware('permission:exam.online_exam.manage');

    // --- 5-step builder: Details / Settings / Sections / Questions / Schedules
    Route::prefix('builder/{exam}')->name('builder.')->middleware('permission:exam.online_exam.manage')->group(function () {
        Route::get('/', [OnlineExamBuilderController::class, 'edit'])->name('edit');
        Route::put('details', [OnlineExamBuilderController::class, 'updateDetails'])->name('details');
        Route::put('settings', [OnlineExamBuilderController::class, 'updateSettings'])->name('settings');
        Route::post('publish', [OnlineExamBuilderController::class, 'publish'])->name('publish');

        Route::post('sections', [OnlineExamBuilderController::class, 'storeSection'])->name('sections.store');
        Route::put('sections/{section}', [OnlineExamBuilderController::class, 'updateSection'])->name('sections.update');
        Route::delete('sections/{section}', [OnlineExamBuilderController::class, 'destroySection'])->name('sections.destroy');
        // Empty a section's questions without deleting the section (undo an auto-fill).
        Route::delete('sections/{section}/questions', [OnlineExamBuilderController::class, 'clearSection'])->name('sections.clear');

        Route::get('question-pool', [OnlineExamBuilderController::class, 'questionPool'])->name('question-pool');
        Route::post('questions', [OnlineExamBuilderController::class, 'attachQuestions'])->name('questions.attach');
        // Parameter-driven auto-fill: pull questions by subject/topic/type/difficulty.
        Route::post('questions/auto-fill', [OnlineExamBuilderController::class, 'autoFillSection'])->name('questions.auto-fill');
        Route::put('questions/{examQuestion}', [OnlineExamBuilderController::class, 'updateQuestionRow'])->name('questions.update');
        Route::delete('questions/{examQuestion}', [OnlineExamBuilderController::class, 'detachQuestion'])->name('questions.detach');

        Route::post('schedules', [OnlineExamBuilderController::class, 'storeSchedule'])->name('schedules.store');
        Route::put('schedules/{schedule}', [OnlineExamBuilderController::class, 'updateSchedule'])->name('schedules.update');
        Route::delete('schedules/{schedule}', [OnlineExamBuilderController::class, 'destroySchedule'])->name('schedules.destroy');
    });
    Route::get('get-questions', [OnlineExamController::class, 'getQuestions'])->name('get-questions')->middleware('permission:exam.online_exam.manage');
    Route::get('manage-exams/{manage_exam}/results', [OnlineExamController::class, 'showResults'])->name('manage-exams.results')->middleware('permission:exam.online_exam.manage');
    Route::get('student-result/{attempt}', [OnlineExamController::class, 'showStudentResult'])->name('manage-exams.student-result')->middleware('permission:exam.online_exam.manage');
    // Re-score every attempt from its stored responses — the fix for a wrong
    // answer key, which previously left affected students stuck with the score
    // it produced.
    Route::post('manage-exams/{manage_exam}/regrade', [OnlineExamController::class, 'regrade'])->name('manage-exams.regrade')->middleware('permission:exam.online_exam.manage');
    // Manual result release: publish/hold scores for a manual-mode paper.
    Route::post('manage-exams/{manage_exam}/publish-results', [OnlineExamController::class, 'publishResults'])->name('manage-exams.publish-results')->middleware('permission:exam.online_exam.manage');
    // Advisory: accept a question's calibration suggestion (re-tag difficulty).
    Route::post('manage-exams/{manage_exam}/calibration/{question}/accept', [OnlineExamController::class, 'acceptCalibration'])->name('manage-exams.calibration.accept')->middleware('permission:exam.online_exam.manage');

    // Teacher analytics: item analysis, distractor spread, heatmap, leaderboard.
    Route::get('manage-exams/{manage_exam}/analytics', [OnlineExamController::class, 'analytics'])->name('manage-exams.analytics')->middleware('permission:exam.online_exam.manage');
    Route::get('manage-exams/{manage_exam}/export', [OnlineExamController::class, 'exportResults'])->name('manage-exams.export')->middleware('permission:exam.online_exam.manage');

    // Manual grading queue for subjective answers (paragraph / short answer).
    Route::get('manage-exams/{manage_exam}/review', [OnlineExamController::class, 'reviewQueue'])->name('manage-exams.review')->middleware('permission:exam.online_exam.manage');
    Route::get('review-attempt/{attempt}', [OnlineExamController::class, 'reviewAttempt'])->name('manage-exams.review-attempt')->middleware('permission:exam.online_exam.manage');
    Route::post('review-answer/{answer}/award', [OnlineExamController::class, 'awardReview'])->name('manage-exams.review-award')->middleware('permission:exam.online_exam.manage');
});

// == INVENTORY MODULE ==
Route::prefix('inventory')->name('inventory.')->middleware('module:inventory')->group(function () {
    // Dashboard
    Route::get('dashboard', [InventoryDashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:inventory.dashboard.view');
    Route::get('guide', [InventoryDashboardController::class, 'guide'])
        ->name('guide')->middleware('permission:inventory.dashboard.view');

    // Items + Categories
    Route::resource('items', ItemController::class)->except(['show'])
        ->middleware('permission:inventory.items.manage');
    Route::resource('categories', ItemCategoryController::class)->except(['show', 'create', 'edit'])
        ->middleware('permission:inventory.items.manage');

    // Stock
    Route::get('add-stock', [StockController::class, 'create'])->name('stock.create')
        ->middleware('permission:inventory.stock.manage');
    Route::post('add-stock', [StockController::class, 'store'])->name('stock.store')
        ->middleware('permission:inventory.stock.manage');

    // Adjustments
    Route::resource('adjustments', StockAdjustmentController::class)->only(['index', 'store', 'destroy'])
        ->middleware('permission:inventory.stock.manage');

    // Issue / Return
    Route::get('issue-item', [ItemIssueController::class, 'index'])->name('issues.index')
        ->middleware('permission:inventory.issues.manage');
    Route::post('issue-item', [ItemIssueController::class, 'store'])->name('issues.store')
        ->middleware('permission:inventory.issues.manage');
    Route::put('return-item/{issue}', [ItemIssueController::class, 'update'])->name('issues.update')
        ->middleware('permission:inventory.issues.manage');

    // Suppliers
    Route::resource('suppliers', SupplierController::class)
        ->middleware('permission:inventory.suppliers.manage');

    // Sales / POS (Phase 2)
    Route::middleware('permission:inventory.sales.manage')->group(function () {
        Route::get('sales', [SalesController::class, 'index'])->name('sales.index');
        Route::get('sales/create', [SalesController::class, 'create'])->name('sales.create');
        Route::post('sales', [SalesController::class, 'store'])->name('sales.store');
        Route::get('vendor-collections', [SalesController::class, 'vendorCollections'])->name('vendor-collections');
        Route::get('sales/{sale}', [SalesController::class, 'show'])->name('sales.show');
        Route::get('sales/{sale}/invoice', [InvoiceController::class, 'show'])->name('sales.invoice');
        Route::put('sales/{sale}/refund', [SalesController::class, 'refund'])->name('sales.refund');
    });

    // Procurement (Phase 3)
    Route::middleware('permission:inventory.purchase.manage')->group(function () {
        // PO approval requires the dedicated approval permission.
        Route::put('purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])
            ->name('purchase-orders.approve')->middleware('permission:inventory.purchase.approve');
        Route::put('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])
            ->name('purchase-orders.cancel');

        // Goods receipt against a PO
        Route::get('purchase-orders/{purchase_order}/receive', [GoodsReceivedController::class, 'create'])->name('grns.create');
        Route::post('purchase-orders/{purchase_order}/receive', [GoodsReceivedController::class, 'store'])->name('grns.store');

        Route::resource('purchase-orders', PurchaseOrderController::class);
        Route::resource('grns', GoodsReceivedController::class)->only(['index', 'show']);
        Route::resource('supplier-payments', SupplierPaymentController::class)->only(['index', 'store', 'destroy']);
    });

    // Reports (read-only analytics) — PDF + CSV ("Excel") export per report.
    Route::prefix('reports')->name('reports.')->middleware('permission:inventory.reports.view')->group(function () {
        Route::get('/', [InventoryReportsController::class, 'index'])->name('index');

        // --- A. Stock & Items ---
        Route::get('stock-valuation', [StockReportController::class, 'stockValuation'])->name('stock-valuation');
        Route::get('stock-valuation/pdf', [StockReportController::class, 'stockValuationPdf'])->name('stock-valuation.pdf');
        Route::get('stock-valuation/excel', [StockReportController::class, 'stockValuationExcel'])->name('stock-valuation.excel');

        Route::get('low-stock', [StockReportController::class, 'lowStock'])->name('low-stock');
        Route::get('low-stock/pdf', [StockReportController::class, 'lowStockPdf'])->name('low-stock.pdf');
        Route::get('low-stock/excel', [StockReportController::class, 'lowStockExcel'])->name('low-stock.excel');

        Route::get('expiry', [StockReportController::class, 'expiry'])->name('expiry');
        Route::get('expiry/pdf', [StockReportController::class, 'expiryPdf'])->name('expiry.pdf');
        Route::get('expiry/excel', [StockReportController::class, 'expiryExcel'])->name('expiry.excel');

        Route::get('item-master', [StockReportController::class, 'itemMaster'])->name('item-master');
        Route::get('item-master/pdf', [StockReportController::class, 'itemMasterPdf'])->name('item-master.pdf');
        Route::get('item-master/excel', [StockReportController::class, 'itemMasterExcel'])->name('item-master.excel');

        Route::get('stock-ledger', [StockReportController::class, 'stockLedger'])->name('stock-ledger');
        Route::get('stock-ledger/pdf', [StockReportController::class, 'stockLedgerPdf'])->name('stock-ledger.pdf');
        Route::get('stock-ledger/excel', [StockReportController::class, 'stockLedgerExcel'])->name('stock-ledger.excel');

        Route::get('dead-stock', [StockReportController::class, 'deadStock'])->name('dead-stock');
        Route::get('dead-stock/pdf', [StockReportController::class, 'deadStockPdf'])->name('dead-stock.pdf');
        Route::get('dead-stock/excel', [StockReportController::class, 'deadStockExcel'])->name('dead-stock.excel');

        // --- B. Transactions ---
        Route::get('stock-additions', [TransactionReportController::class, 'stockAdditions'])->name('stock-additions');
        Route::get('stock-additions/pdf', [TransactionReportController::class, 'stockAdditionsPdf'])->name('stock-additions.pdf');
        Route::get('stock-additions/excel', [TransactionReportController::class, 'stockAdditionsExcel'])->name('stock-additions.excel');

        Route::get('issues', [TransactionReportController::class, 'issues'])->name('issues');
        Route::get('issues/pdf', [TransactionReportController::class, 'issuesPdf'])->name('issues.pdf');
        Route::get('issues/excel', [TransactionReportController::class, 'issuesExcel'])->name('issues.excel');

        Route::get('adjustments', [TransactionReportController::class, 'adjustments'])->name('adjustments');
        Route::get('adjustments/pdf', [TransactionReportController::class, 'adjustmentsPdf'])->name('adjustments.pdf');
        Route::get('adjustments/excel', [TransactionReportController::class, 'adjustmentsExcel'])->name('adjustments.excel');

        Route::get('consumption', [TransactionReportController::class, 'consumption'])->name('consumption');
        Route::get('consumption/pdf', [TransactionReportController::class, 'consumptionPdf'])->name('consumption.pdf');
        Route::get('consumption/excel', [TransactionReportController::class, 'consumptionExcel'])->name('consumption.excel');

        // --- C. Sales / POS ---
        Route::get('sales-register', [InventorySalesReportController::class, 'register'])->name('sales-register');
        Route::get('sales-register/pdf', [InventorySalesReportController::class, 'registerPdf'])->name('sales-register.pdf');
        Route::get('sales-register/excel', [InventorySalesReportController::class, 'registerExcel'])->name('sales-register.excel');

        Route::get('sales-summary', [InventorySalesReportController::class, 'summary'])->name('sales-summary');
        Route::get('sales-summary/pdf', [InventorySalesReportController::class, 'summaryPdf'])->name('sales-summary.pdf');
        Route::get('sales-summary/excel', [InventorySalesReportController::class, 'summaryExcel'])->name('sales-summary.excel');

        Route::get('tax', [InventorySalesReportController::class, 'tax'])->name('tax');
        Route::get('tax/pdf', [InventorySalesReportController::class, 'taxPdf'])->name('tax.pdf');
        Route::get('tax/excel', [InventorySalesReportController::class, 'taxExcel'])->name('tax.excel');

        Route::get('refunds', [InventorySalesReportController::class, 'refunds'])->name('refunds');
        Route::get('refunds/pdf', [InventorySalesReportController::class, 'refundsPdf'])->name('refunds.pdf');
        Route::get('refunds/excel', [InventorySalesReportController::class, 'refundsExcel'])->name('refunds.excel');

        Route::get('vendor-collections', [InventorySalesReportController::class, 'vendorCollections'])->name('vendor-collections');
        Route::get('vendor-collections/pdf', [InventorySalesReportController::class, 'vendorCollectionsPdf'])->name('vendor-collections.pdf');
        Route::get('vendor-collections/excel', [InventorySalesReportController::class, 'vendorCollectionsExcel'])->name('vendor-collections.excel');

        // --- D. Procurement ---
        Route::get('purchase-orders', [ProcurementReportController::class, 'purchaseOrders'])->name('purchase-orders');
        Route::get('purchase-orders/pdf', [ProcurementReportController::class, 'purchaseOrdersPdf'])->name('purchase-orders.pdf');
        Route::get('purchase-orders/excel', [ProcurementReportController::class, 'purchaseOrdersExcel'])->name('purchase-orders.excel');

        Route::get('grns', [ProcurementReportController::class, 'grns'])->name('grns');
        Route::get('grns/pdf', [ProcurementReportController::class, 'grnsPdf'])->name('grns.pdf');
        Route::get('grns/excel', [ProcurementReportController::class, 'grnsExcel'])->name('grns.excel');

        Route::get('outstanding', [ProcurementReportController::class, 'outstanding'])->name('outstanding');
        Route::get('outstanding/pdf', [ProcurementReportController::class, 'outstandingPdf'])->name('outstanding.pdf');
        Route::get('outstanding/excel', [ProcurementReportController::class, 'outstandingExcel'])->name('outstanding.excel');

        Route::get('payments', [ProcurementReportController::class, 'payments'])->name('payments');
        Route::get('payments/pdf', [ProcurementReportController::class, 'paymentsPdf'])->name('payments.pdf');
        Route::get('payments/excel', [ProcurementReportController::class, 'paymentsExcel'])->name('payments.excel');

        Route::get('supplier-ledger', [ProcurementReportController::class, 'ledger'])->name('supplier-ledger');
        Route::get('supplier-ledger/pdf', [ProcurementReportController::class, 'ledgerPdf'])->name('supplier-ledger.pdf');
        Route::get('supplier-ledger/excel', [ProcurementReportController::class, 'ledgerExcel'])->name('supplier-ledger.excel');
    });
});


// == ASSET MANAGEMENT MODULE ==
Route::prefix('assets')->name('assets.')->middleware('module:asset_management')->group(function () {
    // Dashboard + Guide
    Route::get('dashboard', [AssetDashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:asset.dashboard.view');
    Route::get('guide', [AssetDashboardController::class, 'guide'])
        ->name('guide')->middleware('permission:asset.dashboard.view');

    // Categories (simple CRUD; no dedicated create/edit/show pages)
    Route::resource('categories', AssetCategoryController::class)
        ->except(['show', 'create', 'edit'])
        ->middleware('permission:asset.assets.manage');

    // Asset register + tag printing
    Route::middleware('permission:asset.assets.manage')->group(function () {
        Route::get('assets/tags/print', [AssetTagController::class, 'printSheet'])->name('assets.tags.print');
        Route::get('assets/{asset}/tag', [AssetTagController::class, 'show'])->name('assets.tag');
        Route::resource('assets', AssetController::class);
    });

    // Allocation / custody (Phase 2)
    Route::middleware('permission:asset.assignments.manage')->group(function () {
        Route::get('assignments', [AssetAssignmentController::class, 'index'])->name('assignments.index');
        Route::post('assignments', [AssetAssignmentController::class, 'store'])->name('assignments.store');
        Route::put('assignments/{assignment}/return', [AssetAssignmentController::class, 'return'])->name('assignments.return');
        Route::put('assignments/{assignment}/transfer', [AssetAssignmentController::class, 'transfer'])->name('assignments.transfer');
    });

    // Depreciation (Phase 3)
    Route::middleware('permission:asset.depreciation.manage')->group(function () {
        Route::get('depreciation', [AssetDepreciationController::class, 'index'])->name('depreciation.index');
        Route::post('depreciation/preview', [AssetDepreciationController::class, 'preview'])->name('depreciation.preview');
        Route::post('depreciation/run', [AssetDepreciationController::class, 'run'])->name('depreciation.run');
        Route::get('assets/{asset}/depreciation', [AssetDepreciationController::class, 'schedule'])->name('assets.depreciation');
    });

    // Maintenance + warranty (Phase 4)
    Route::middleware('permission:asset.maintenance.manage')->group(function () {
        Route::get('maintenance', [AssetMaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('maintenance/schedules', [AssetMaintenanceController::class, 'storeSchedule'])->name('maintenance.schedules.store');
        Route::put('maintenance/schedules/{schedule}', [AssetMaintenanceController::class, 'updateSchedule'])->name('maintenance.schedules.update');
        Route::delete('maintenance/schedules/{schedule}', [AssetMaintenanceController::class, 'destroySchedule'])->name('maintenance.schedules.destroy');
        Route::post('maintenance/logs', [AssetMaintenanceController::class, 'storeLog'])->name('maintenance.logs.store');
        Route::put('maintenance/logs/{maintenance}/complete', [AssetMaintenanceController::class, 'completeLog'])->name('maintenance.logs.complete');
        Route::put('maintenance/logs/{maintenance}/cancel', [AssetMaintenanceController::class, 'cancelLog'])->name('maintenance.logs.cancel');
    });

    // Disposal (Phase 5)
    Route::middleware('permission:asset.disposal.manage')->group(function () {
        Route::get('disposals', [AssetDisposalController::class, 'index'])->name('disposals.index');
        Route::post('disposals', [AssetDisposalController::class, 'store'])->name('disposals.store');
        Route::put('disposals/{disposal}/approve', [AssetDisposalController::class, 'approve'])
            ->name('disposals.approve')->middleware('permission:asset.disposal.approve');
        Route::put('disposals/{disposal}/reject', [AssetDisposalController::class, 'reject'])
            ->name('disposals.reject')->middleware('permission:asset.disposal.approve');
    });

    // Physical-verification audits (Phase 5)
    Route::middleware('permission:asset.audit.manage')->group(function () {
        Route::get('audits', [AssetAuditController::class, 'index'])->name('audits.index');
        Route::get('audits/create', [AssetAuditController::class, 'create'])->name('audits.create');
        Route::post('audits', [AssetAuditController::class, 'store'])->name('audits.store');
        Route::get('audits/{audit}', [AssetAuditController::class, 'show'])->name('audits.show');
        Route::put('audits/{audit}/verify', [AssetAuditController::class, 'verify'])->name('audits.verify');
        Route::put('audits/{audit}/complete', [AssetAuditController::class, 'complete'])->name('audits.complete');
    });

    // Reports (Phase 5) — HTML + PDF + CSV per report
    Route::prefix('reports')->name('reports.')->middleware('permission:asset.reports.view')->group(function () {
        Route::get('/', [AssetReportsController::class, 'index'])->name('index');
        Route::get('{report}/pdf', [AssetReportsController::class, 'pdf'])->name('pdf');
        Route::get('{report}/excel', [AssetReportsController::class, 'excel'])->name('excel');
        Route::get('{report}', [AssetReportsController::class, 'show'])->name('show');
    });
});


// == FRONT OFFICE MODULE ==
Route::prefix('front-office')->name('front-office.')->middleware('module:front_office')->group(function () {
    Route::get('dashboard', [FrontOfficeDashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('permission:frontoffice.dashboard.view');
    Route::get('guide', [FrontOfficeDashboardController::class, 'guide'])
        ->name('guide')
        ->middleware('permission:frontoffice.dashboard.view');

    Route::resource('admission-enquiries', AdmissionEnquiryController::class)->middleware('permission:frontoffice.enquiry.manage');
    Route::post('admission-enquiries/{admission_enquiry}/follow-up', [AdmissionEnquiryController::class, 'storeFollowUp'])
        ->name('admission-enquiries.follow-up')
        ->middleware('permission:frontoffice.enquiry.manage');
    Route::resource('visitor-logs', VisitorLogController::class)->middleware('permission:frontoffice.visitor.manage');
    Route::match(['patch', 'post'], 'visitor-logs/{visitor_log}/checkout', [VisitorLogController::class, 'checkout'])->name('visitor-logs.checkout')->middleware('permission:frontoffice.visitor.manage');
    Route::post('visitor-logs/{visitor_log}/checkin', [VisitorLogController::class, 'checkin'])->name('visitor-logs.checkin')->middleware('permission:frontoffice.visitor.manage');
    Route::get('visitor-logs/{visitor_log}/visitor-card', [VisitorLogController::class, 'visitorCard'])->name('visitor-logs.visitor-card')->middleware('permission:frontoffice.visitor.manage');

    // Gate passes — student mid-day exits + staff short leave.
    // Permissions are split on purpose: `verify` is the gate (mark out / mark in) and
    // grants nothing else; `manage` issues; `approve` signs. QR-scan routes land in P3.
    Route::prefix('gate-passes')->name('gate-passes.')->group(function () {
        Route::get('/', [GatePassController::class, 'index'])
            ->name('index')->middleware('permission:frontoffice.gatepass.view');
        // Static paths before the {gate_pass} binding.
        Route::get('create', [GatePassController::class, 'create'])
            ->name('create')->middleware('permission:frontoffice.gatepass.manage');
        Route::post('/', [GatePassController::class, 'store'])
            ->name('store')->middleware('permission:frontoffice.gatepass.manage');
        Route::get('search-students', [GatePassController::class, 'searchStudents'])
            ->name('search-students')->middleware('permission:frontoffice.gatepass.manage');

        // Gate terminal — a full-screen desk screen at the gate itself.
        Route::get('gate', [GatePassGateController::class, 'terminal'])
            ->name('gate')->middleware('permission:frontoffice.gatepass.verify');
        Route::post('gate/scan', [GatePassGateController::class, 'scan'])
            ->name('gate.scan')->middleware('permission:frontoffice.gatepass.verify', 'throttle:120,1');

        Route::get('{gate_pass}', [GatePassController::class, 'show'])
            ->name('show')->middleware('permission:frontoffice.gatepass.view');
        Route::get('{gate_pass}/pass', [GatePassController::class, 'pass'])
            ->name('pass')->middleware('permission:frontoffice.gatepass.view');
        Route::post('{gate_pass}/approve', [GatePassController::class, 'approve'])
            ->name('approve')->middleware('permission:frontoffice.gatepass.approve');
        Route::post('{gate_pass}/reject', [GatePassController::class, 'reject'])
            ->name('reject')->middleware('permission:frontoffice.gatepass.approve');
        Route::post('{gate_pass}/cancel', [GatePassController::class, 'cancel'])
            ->name('cancel')->middleware('permission:frontoffice.gatepass.manage');
        Route::post('{gate_pass}/mark-out', [GatePassController::class, 'markOut'])
            ->name('mark-out')->middleware('permission:frontoffice.gatepass.verify');
        Route::post('{gate_pass}/mark-in', [GatePassController::class, 'markIn'])
            ->name('mark-in')->middleware('permission:frontoffice.gatepass.verify');
    });

    // Campus workers — contract / third-party people. Gate scanning of their badge is
    // handled by the gate terminal, not here (one scanner for passes and badges alike).
    Route::prefix('campus-workers')->name('campus-workers.')->group(function () {
        Route::get('/', [CampusWorkerController::class, 'index'])
            ->name('index')->middleware('permission:frontoffice.worker.view');
        // Static paths before the {campus_worker} binding.
        Route::get('logs', [CampusWorkerController::class, 'logs'])
            ->name('logs')->middleware('permission:frontoffice.worker.view');
        Route::get('create', [CampusWorkerController::class, 'create'])
            ->name('create')->middleware('permission:frontoffice.worker.manage');
        Route::post('/', [CampusWorkerController::class, 'store'])
            ->name('store')->middleware('permission:frontoffice.worker.manage');
        Route::get('{campus_worker}/edit', [CampusWorkerController::class, 'edit'])
            ->name('edit')->middleware('permission:frontoffice.worker.manage');
        Route::put('{campus_worker}', [CampusWorkerController::class, 'update'])
            ->name('update')->middleware('permission:frontoffice.worker.manage');
        Route::post('{campus_worker}/toggle-block', [CampusWorkerController::class, 'toggleBlock'])
            ->name('toggle-block')->middleware('permission:frontoffice.worker.manage');
        Route::get('{campus_worker}/badge', [CampusWorkerController::class, 'badge'])
            ->name('badge')->middleware('permission:frontoffice.worker.view');
    });

    Route::resource('complaints', ComplaintController::class)->middleware('permission:frontoffice.complaint.manage');
    Route::resource('postal-records', PostalRecordController::class)->middleware('permission:frontoffice.postal.manage');
});


// == LEAD MANAGEMENT MODULE ==
Route::prefix('leads')->name('leads.')->middleware('module:lead_management')->group(function () {
    Route::get('dashboard', [LeadDashboardController::class, 'index'])->name('dashboard')->middleware('permission:lead.pipeline.view');
    Route::get('guide', [LeadDashboardController::class, 'guide'])->name('guide')->middleware('permission:lead.pipeline.view');

    Route::get('board', [LeadBoardController::class, 'index'])->name('board')->middleware('permission:lead.pipeline.view');
    Route::post('board/{lead}/move', [LeadBoardController::class, 'move'])->name('board.move')->middleware('permission:lead.enquiry.manage');

    // In-module quick-create (root POST).
    Route::post('/', [LeadController::class, 'store'])->name('store')->middleware('permission:lead.enquiry.manage');

    // List / table power-view (static path — before the {lead} catch-all).
    Route::get('list', [LeadController::class, 'index'])->name('index')->middleware('permission:lead.pipeline.view');

    // Follow-up inbox (static path — before the {lead} catch-all).
    Route::get('tasks', [LeadController::class, 'tasks'])->name('tasks')->middleware('permission:lead.pipeline.view');

    // Bulk actions + import/export (static paths — before the {lead} catch-all).
    Route::post('bulk', [LeadController::class, 'bulk'])->name('bulk')->middleware('permission:lead.enquiry.manage');
    Route::get('export', [LeadController::class, 'export'])->name('export')->middleware('permission:lead.report.view');
    Route::get('import', [LeadController::class, 'importForm'])->name('import.form')->middleware('permission:lead.enquiry.manage');
    Route::get('import/template', [LeadController::class, 'importTemplate'])->name('import.template')->middleware('permission:lead.enquiry.manage');
    Route::post('import', [LeadController::class, 'import'])->name('import')->middleware('permission:lead.enquiry.manage');

    // Entrance merit list (static path — before the {lead} catch-all).
    Route::get('merit', [LeadEntranceController::class, 'merit'])->name('merit')->middleware('permission:lead.report.view');

    // Settings (sources + pipeline stages + document checklist) — before the {lead} catch-all.
    Route::prefix('settings')->name('settings.')->middleware('permission:lead.settings.manage')->group(function () {
        Route::get('/', [LeadSettingController::class, 'index'])->name('index');
        Route::post('sources', [LeadSettingController::class, 'storeSource'])->name('sources.store');
        Route::put('sources/{source}', [LeadSettingController::class, 'updateSource'])->name('sources.update');
        Route::delete('sources/{source}', [LeadSettingController::class, 'destroySource'])->name('sources.destroy');
        Route::post('stages', [LeadSettingController::class, 'storeStage'])->name('stages.store');
        Route::put('stages/{stage}', [LeadSettingController::class, 'updateStage'])->name('stages.update');
        Route::post('stages/reorder', [LeadSettingController::class, 'reorderStages'])->name('stages.reorder');
        Route::delete('stages/{stage}', [LeadSettingController::class, 'destroyStage'])->name('stages.destroy');

        // Which application fields parents see / must answer.
        Route::post('application-fields', [LeadSettingController::class, 'saveApplicationFields'])->name('application-fields.save');
        Route::post('conversion', [LeadSettingController::class, 'saveConversionSettings'])->name('conversion.save');

        // Required-document checklist.
        Route::post('requirements', [LeadSettingController::class, 'storeRequirement'])->name('requirements.store');
        Route::put('requirements/{requirement}', [LeadSettingController::class, 'updateRequirement'])->name('requirements.update');
        Route::delete('requirements/{requirement}', [LeadSettingController::class, 'destroyRequirement'])->name('requirements.destroy');
    });

    // Lead detail + timeline (catch-all param — keep LAST).
    Route::get('{lead}', [LeadController::class, 'show'])->name('show')->middleware('permission:lead.pipeline.view');
    Route::post('{lead}/activities', [LeadController::class, 'storeActivity'])->name('activities.store')->middleware('permission:lead.enquiry.manage');
    Route::post('{lead}/activities/{activity}/complete', [LeadController::class, 'completeTask'])->name('activities.complete')->middleware('permission:lead.enquiry.manage');

    // Inline owner assignment (board / list / detail).
    Route::post('{lead}/assign', [LeadController::class, 'assign'])->name('assign')->middleware('permission:lead.enquiry.manage');

    // Documents (upload + verify/reject).
    Route::post('{lead}/documents', [LeadDocumentController::class, 'store'])->name('documents.store')->middleware('permission:lead.enquiry.manage');
    Route::post('{lead}/documents/{document}/verify', [LeadDocumentController::class, 'verify'])->name('documents.verify')->middleware('permission:lead.enquiry.manage');
    Route::post('{lead}/documents/{document}/reject', [LeadDocumentController::class, 'reject'])->name('documents.reject')->middleware('permission:lead.enquiry.manage');
    Route::delete('{lead}/documents/{document}', [LeadDocumentController::class, 'destroy'])->name('documents.destroy')->middleware('permission:lead.enquiry.manage');

    // Admission application (progressive capture — one section per save).
    Route::post('{lead}/application', [LeadApplicationController::class, 'save'])->name('application.save')->middleware('permission:lead.enquiry.manage');
    Route::post('{lead}/application/request', [LeadApplicationController::class, 'requestDetails'])->name('application.request')->middleware('permission:lead.enquiry.manage');

    // Entrance test + counselling.
    Route::post('{lead}/entrance', [LeadEntranceController::class, 'save'])->name('entrance.save')->middleware('permission:lead.enquiry.manage');
    Route::post('{lead}/counselling', [LeadController::class, 'storeCounselling'])->name('counselling.store')->middleware('permission:lead.enquiry.manage');

    // Conversion bridge — won lead → real Student (isolated, high-privilege gate).
    Route::get('{lead}/convert', [LeadConversionController::class, 'review'])->name('convert.review')->middleware('permission:lead.convert');
    Route::post('{lead}/convert', [LeadConversionController::class, 'convert'])->name('convert')->middleware('permission:lead.convert');
});


// == COMMUNICATION & SYSTEM SETTINGS ==
Route::get('events/data', [EventController::class, 'getData'])->name('events.data');
Route::resource('events', EventController::class)->middleware('permission:communicate.event.manage');
Route::get('notices/data', [NoticeController::class, 'getData'])->name('notices.data');
Route::resource('notices', NoticeController::class)->middleware('permission:communicate.notice.manage');

// == IMAGE GALLERY MODULE ==
use App\Http\Controllers\School\GalleryController;

Route::prefix('gallery')->name('gallery.')->middleware('permission:gallery.manage')->group(function () {
    Route::get('/', [GalleryController::class, 'index'])->name('index');
    Route::get('/create', [GalleryController::class, 'create'])->name('create');
    Route::post('/', [GalleryController::class, 'store'])->name('store');
    Route::get('/{album}', [GalleryController::class, 'show'])->name('show');
    Route::get('/{album}/edit', [GalleryController::class, 'edit'])->name('edit');
    Route::put('/{album}', [GalleryController::class, 'update'])->name('update');
    Route::delete('/{album}', [GalleryController::class, 'destroy'])->name('destroy');
    Route::post('/{album}/upload', [GalleryController::class, 'uploadImages'])->name('upload');
    Route::delete('/images/{image}', [GalleryController::class, 'destroyImage'])->name('images.destroy');
    Route::put('/images/{image}/caption', [GalleryController::class, 'updateImageCaption'])->name('images.caption');
    Route::post('/{album}/reorder', [GalleryController::class, 'reorderImages'])->name('reorder');
});

Route::resource('roles', RoleController::class)->middleware('permission:settings.roles.manage');
Route::resource('custom-fields', CustomFieldController::class)->middleware('permission:settings.school.manage');

// Content Safety (NSFW) — school-admin reviews its OWN flagged uploads and can
// run a self-service browser scan of its own pending images.
Route::middleware('permission:nsfw.review')->prefix('nsfw')->name('nsfw.')->group(function () {
    Route::get('/', [\App\Http\Controllers\School\NsfwController::class, 'index'])->name('index');
    Route::get('/pending', [\App\Http\Controllers\School\NsfwController::class, 'pending'])->name('pending');
    Route::post('/verdict', [\App\Http\Controllers\School\NsfwController::class, 'verdict'])->name('verdict');
    Route::post('/verdict-error', [\App\Http\Controllers\School\NsfwController::class, 'verdictError'])->name('verdict-error');
    Route::get('/image/{scan}', [\App\Http\Controllers\School\NsfwController::class, 'image'])->name('image');
    Route::post('/{scan}/restore', [\App\Http\Controllers\School\NsfwController::class, 'restore'])->name('restore');
    Route::delete('/{scan}', [\App\Http\Controllers\School\NsfwController::class, 'destroy'])->name('destroy');
});
Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.school.manage');
Route::post('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.school.manage');
Route::post('settings/regenerate-api-key', [SettingController::class, 'regenerateApiKey'])->name('settings.regenerate-api-key')->middleware('permission:settings.school.manage');

// School Settings Command Center — slide-in drawer grouping every settings surface.
// The shell is injected site-wide by the layout (school_admin only); these routes
// serve the deep-link landing and the native panel partials (Phase 2). See
// config/school_settings_hub.php.
Route::get('settings-hub', [\App\Http\Controllers\School\SettingsHubController::class, 'index'])->name('settings-hub.index')->middleware('permission:settings.school.manage');
Route::get('settings-hub/section/{key}', [\App\Http\Controllers\School\SettingsHubController::class, 'section'])->name('settings-hub.section')->middleware('permission:settings.school.manage');

// Focused, panel-scoped saves for the command-center native panels. Each writes
// ONLY its own tab's fields (see SettingController) so panels stay isolated.
Route::post('settings/panel/profile', [SettingController::class, 'updateProfile'])->name('settings.panel.profile')->middleware('permission:settings.school.manage');
Route::post('settings/panel/finance', [SettingController::class, 'updateFinance'])->name('settings.panel.finance')->middleware('permission:settings.school.manage');
Route::post('settings/panel/attendance', [SettingController::class, 'updateAttendance'])->name('settings.panel.attendance')->middleware('permission:settings.school.manage');
Route::post('settings/panel/gate-pass', [SettingController::class, 'updateGatePass'])->name('settings.panel.gate-pass')->middleware('permission:settings.school.manage');
Route::post('settings/panel/security', [SettingController::class, 'updateSecurity'])->name('settings.panel.security')->middleware('permission:settings.school.manage');
Route::post('settings/panel/terminology', [SettingController::class, 'updateTerminology'])->name('settings.panel.terminology')->middleware('permission:settings.school.manage');

Route::get('gateway-settings', [GatewayController::class, 'index'])->name('gateways.index')->middleware('permission:settings.gateway.manage');
Route::put('gateway-settings', [GatewayController::class, 'update'])->name('gateways.update')->middleware('permission:settings.gateway.manage');

// == MODULE MANAGEMENT (SCHOOL ADMIN) ==
Route::get('module-settings', [\App\Http\Controllers\School\Settings\ModuleController::class, 'index'])->name('modules.index')->middleware('permission:settings.school.manage');
Route::put('module-settings', [\App\Http\Controllers\School\Settings\ModuleController::class, 'update'])->name('modules.update')->middleware('permission:settings.school.manage');
// Per-audience visibility — subtracts from what the parent app shows. Deliberately a
// separate action from modules.update so neither list can overwrite the other.
Route::put('module-settings/parent-visibility', [\App\Http\Controllers\School\Settings\ModuleController::class, 'updateParentVisibility'])->name('modules.parent-visibility.update')->middleware('permission:settings.school.manage');

// == SCHOOL WEBSITE / LANDING PAGE ==
use App\Http\Controllers\School\LandingPageController as SchoolLandingPageController;
use App\Http\Controllers\School\SchoolFullTemplateController;

// The advanced Full-HTML site. Same permission set as the builder — it is the
// same product, just the raw-HTML escape hatch (see the School Website group).
Route::prefix('landing-page')->name('landing-page.')->middleware(['permission:website.manage|settings.school.manage', 'module:website'])->group(function () {
    Route::get('/', [SchoolLandingPageController::class, 'index'])->name('index');
    Route::put('/', [SchoolLandingPageController::class, 'update'])->name('update');
    Route::post('/upload-hero', [SchoolLandingPageController::class, 'uploadHeroImage'])->name('upload-hero');

    // Full HTML Templates
    Route::prefix('templates')->name('templates.')->group(function () {
        Route::get('/', [SchoolFullTemplateController::class, 'index'])->name('index');
        Route::get('/create', [SchoolFullTemplateController::class, 'create'])->name('create');
        Route::post('/', [SchoolFullTemplateController::class, 'store'])->name('store');
        Route::post('/switch-mode', [SchoolFullTemplateController::class, 'switchMode'])->name('switch_mode');
        Route::post('/preview', [SchoolFullTemplateController::class, 'preview'])->name('preview');
        Route::get('/{template}/edit', [SchoolFullTemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}', [SchoolFullTemplateController::class, 'update'])->name('update');
        Route::post('/{template}/activate', [SchoolFullTemplateController::class, 'activate'])->name('activate');
        Route::delete('/{template}', [SchoolFullTemplateController::class, 'destroy'])->name('destroy');
    });
});

// == SCHOOL WEBSITE BUILDER (section-builder CMS) ==
use App\Http\Controllers\School\Website\WebsiteDashboardController;
use App\Http\Controllers\School\Website\WebsitePageController;
use App\Http\Controllers\School\Website\WebsiteSectionController;
use App\Http\Controllers\School\Website\WebsiteSettingsController;
use App\Http\Controllers\School\Website\WebsiteSlideController;
use App\Http\Controllers\School\Website\WebsiteFacilityController;
use App\Http\Controllers\School\Website\WebsiteTestimonialController;
use App\Http\Controllers\School\Website\WebsiteDisclosureController;
use App\Http\Controllers\School\Website\WebsiteTemplateController;

// `website.manage` is the module's own permission; settings.school.manage is
// accepted too so every existing school_admin keeps access without a re-grant.
Route::prefix('website')->name('website.')->middleware(['permission:website.manage|settings.school.manage', 'module:website'])->group(function () {
    Route::get('/', [WebsiteDashboardController::class, 'index'])->name('dashboard');

    // Template gallery (blueprints — one-click complete sites)
    Route::get('/templates', [WebsiteTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates/{key}/apply', [WebsiteTemplateController::class, 'apply'])->name('templates.apply');

    // Pages
    Route::get('/pages', [WebsitePageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [WebsitePageController::class, 'create'])->name('pages.create');
    Route::post('/pages', [WebsitePageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}/edit', [WebsitePageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [WebsitePageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [WebsitePageController::class, 'destroy'])->name('pages.destroy');

    // Sections (nested under a page for creation; flat for edit/update/delete)
    Route::post('/pages/{page}/sections', [WebsiteSectionController::class, 'store'])->name('sections.store');
    Route::post('/sections/reorder', [WebsiteSectionController::class, 'reorder'])->name('sections.reorder');
    Route::get('/sections/{section}/edit', [WebsiteSectionController::class, 'edit'])->name('sections.edit');
    Route::put('/sections/{section}', [WebsiteSectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [WebsiteSectionController::class, 'destroy'])->name('sections.destroy');

    // Hero slides
    Route::get('/slides', [WebsiteSlideController::class, 'index'])->name('slides.index');
    Route::post('/slides', [WebsiteSlideController::class, 'store'])->name('slides.store');
    Route::post('/slides/reorder', [WebsiteSlideController::class, 'reorder'])->name('slides.reorder');
    Route::put('/slides/{slide}', [WebsiteSlideController::class, 'update'])->name('slides.update');
    Route::delete('/slides/{slide}', [WebsiteSlideController::class, 'destroy'])->name('slides.destroy');

    // Facilities
    Route::get('/facilities', [WebsiteFacilityController::class, 'index'])->name('facilities.index');
    Route::post('/facilities', [WebsiteFacilityController::class, 'store'])->name('facilities.store');
    Route::put('/facilities/{facility}', [WebsiteFacilityController::class, 'update'])->name('facilities.update');
    Route::delete('/facilities/{facility}', [WebsiteFacilityController::class, 'destroy'])->name('facilities.destroy');

    // Testimonials
    Route::get('/testimonials', [WebsiteTestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('/testimonials', [WebsiteTestimonialController::class, 'store'])->name('testimonials.store');
    Route::put('/testimonials/{testimonial}', [WebsiteTestimonialController::class, 'update'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [WebsiteTestimonialController::class, 'destroy'])->name('testimonials.destroy');

    // Navigation menu
    Route::get('/navigation', [\App\Http\Controllers\School\Website\WebsiteNavController::class, 'index'])->name('nav.index');
    Route::post('/navigation', [\App\Http\Controllers\School\Website\WebsiteNavController::class, 'store'])->name('nav.store');
    Route::post('/navigation/reorder', [\App\Http\Controllers\School\Website\WebsiteNavController::class, 'reorder'])->name('nav.reorder');
    Route::put('/navigation/{navItem}', [\App\Http\Controllers\School\Website\WebsiteNavController::class, 'update'])->name('nav.update');
    Route::delete('/navigation/{navItem}', [\App\Http\Controllers\School\Website\WebsiteNavController::class, 'destroy'])->name('nav.destroy');

    // CBSE Mandatory Disclosure
    Route::get('/disclosure', [WebsiteDisclosureController::class, 'edit'])->name('disclosure.edit');
    Route::put('/disclosure', [WebsiteDisclosureController::class, 'update'])->name('disclosure.update');
    Route::delete('/disclosure/custom/{id}', [WebsiteDisclosureController::class, 'destroyCustom'])->whereNumber('id')->name('disclosure.custom.destroy');

    // Settings
    Route::get('/settings', [WebsiteSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [WebsiteSettingsController::class, 'update'])->name('settings.update');
});


// Place this near your existing settings routes
Route::post('notification-settings/test-whatsapp', [SettingController::class, 'testWhatsAppConfig'])
    ->name('settings.notifications.test-whatsapp');

// Verify Meta Cloud (official WhatsApp) credentials against the Graph API.
Route::post('notification-settings/test-whatsapp-meta', [SettingController::class, 'testWhatsAppMetaConfig'])
    ->name('settings.notifications.test-whatsapp-meta');


// ADD THESE TWO NEW ROUTES FOR NOTIFICATION SETTINGS
Route::get('notification-settings', [SettingController::class, 'notificationSettings'])->name('settings.notifications')->middleware('permission:settings.school.manage');
Route::put('notification-settings', [SettingController::class, 'updateNotificationSettings'])->name('settings.notifications.update')->middleware('permission:settings.school.manage');

// NEW: SMTP Settings Routes
Route::put('notification-settings/mail', [SettingController::class, 'updateMailSettings'])
    ->name('settings.notifications.update-mail')
    ->middleware('permission:settings.school.manage');
Route::post('notification-settings/test-mail', [SettingController::class, 'testMailConfig'])
    ->name('settings.notifications.test-mail')
    ->middleware('permission:settings.school.manage');

// SMS Gateway Settings (School Level)
Route::put('notification-settings/sms', [SettingController::class, 'updateSmsSettings'])
    ->name('settings.notifications.update-sms')
    ->middleware('permission:settings.school.manage');
Route::post('notification-settings/test-sms', [SettingController::class, 'testSmsConfig'])
    ->name('settings.notifications.test-sms')
    ->middleware('permission:settings.school.manage');

// Notification message templates (per type, per channel) — editor used by the
// "Customize Message" action on the notification settings matrix.
Route::get('notification-templates/{type}', [\App\Http\Controllers\School\NotificationTemplateController::class, 'edit'])
    ->name('settings.notifications.templates.edit')
    ->middleware('permission:settings.school.manage');
Route::put('notification-templates/{type}', [\App\Http\Controllers\School\NotificationTemplateController::class, 'update'])
    ->name('settings.notifications.templates.update')
    ->middleware('permission:settings.school.manage');

// Telegram Bot Settings (School Level)
Route::get('telegram-settings', [SettingController::class, 'telegramSettings'])->name('settings.telegram')->middleware('permission:settings.school.manage');
Route::post('telegram-settings', [SettingController::class, 'updateTelegramSettings'])->name('settings.telegram.update')->middleware('permission:settings.school.manage');
Route::post('telegram-settings/test', [SettingController::class, 'testTelegram'])->name('settings.telegram.test')->middleware('permission:settings.school.manage');
Route::post('telegram-settings/validate', [SettingController::class, 'validateTelegramToken'])->name('settings.telegram.validate')->middleware('permission:settings.school.manage');

// Social Media (Facebook / Instagram) Settings
Route::get('social-media-settings', [SettingController::class, 'socialMediaSettings'])->name('settings.social-media')->middleware('permission:settings.school.manage');
Route::get('social-media-settings/connect', [SettingController::class, 'socialMediaConnect'])->name('settings.social-media.connect')->middleware('permission:settings.school.manage');
Route::post('social-media-settings/disconnect', [SettingController::class, 'socialMediaDisconnect'])->name('settings.social-media.disconnect')->middleware('permission:settings.school.manage');
Route::post('social-media-settings/switch-page', [SettingController::class, 'socialMediaSwitchPage'])->name('settings.social-media.switch-page')->middleware('permission:settings.school.manage');
Route::post('social-media-settings/test-post', [SettingController::class, 'socialMediaTestPost'])->name('settings.social-media.test-post')->middleware('permission:settings.school.manage');

use App\Http\Controllers\School\Communication\BroadcastController;


// -- BROADCAST ROUTES (CORRECTED AND FINAL) --
Route::prefix('communicate/broadcast')->name('communicate.broadcast.')->middleware('module:communication')->group(function () {
    Route::get('/', [BroadcastController::class, 'index'])->name('index');         // History Page
    Route::get('/create', [BroadcastController::class, 'create'])->name('create');     // Compose Page
    Route::post('/send', [BroadcastController::class, 'send'])->name('send');       // The action to send the email
});


Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index')->middleware('permission:subscription.manage');

//Route::post('subscription/order', [SubscriptionController::class, 'createOrder'])->name('subscription.order')->middleware('permission:subscription.manage');
// NEW TWO-STEP CHECKOUT ROUTES
Route::match(['GET', 'POST'], 'subscription/options', [SubscriptionController::class, 'showSubscriptionOptions'])->name('subscription.options')->middleware('permission:subscription.manage');
Route::get('subscription/checkout/{order}', [SubscriptionController::class, 'showCheckout'])->name('subscription.checkout.show')->middleware('permission:subscription.manage');
Route::get('subscription/invoice/{order}', [SubscriptionController::class, 'downloadInvoice'])->name('subscription.invoice')->middleware('permission:subscription.manage');
Route::post('subscription/process', [SubscriptionController::class, 'processSubscriptionPayment'])->name('subscription.process');
Route::get('subscription/success', [SubscriptionController::class, 'paymentSuccess'])->name('subscription.success');
Route::get('subscription/select-gateway', [SubscriptionController::class, 'showSubscriptionOptions'])->name('subscription.select_gateway');

//Route::get('subscription/success', [SubscriptionController::class, 'paymentSuccess'])->name('subscription.success')->middleware('permission:subscription.manage');
Route::get('payment-history', [SubscriptionController::class, 'paymentHistory'])->name('subscription.history')->middleware('permission:subscription.manage');

// --- Communication Wallet (prepaid platform WhatsApp/SMS) ---
Route::get('comms', [CommsWalletController::class, 'index'])->name('comms.index')->middleware('permission:subscription.manage');
Route::post('comms/topup', [CommsWalletController::class, 'createOrder'])->name('comms.topup')->middleware('permission:subscription.manage');
Route::get('comms/checkout/{order}', [CommsWalletController::class, 'showCheckout'])->name('comms.checkout.show')->middleware('permission:subscription.manage');
Route::post('comms/verify', [CommsWalletController::class, 'verify'])->name('comms.verify');
Route::any('comms/callback', [CommsWalletController::class, 'handleGatewayCallback'])->name('comms.callback');
Route::post('comms/settings', [CommsWalletController::class, 'updateSettings'])->name('comms.settings')->middleware('permission:subscription.manage');
Route::post('comms/channel-source', [CommsWalletController::class, 'updateChannelSource'])->name('comms.channel-source')->middleware('permission:subscription.manage');
Route::get('comms/success', [CommsWalletController::class, 'paymentSuccess'])->name('comms.success');

// --- Add these to your 'use' statements at the top ---
use App\Http\Controllers\School\Reports\ReportDashboardController;
use App\Http\Controllers\School\Reports\AttendanceReportController;
use App\Http\Controllers\School\Reports\StaffAttendanceReportController;
use App\Http\Controllers\School\Reports\FinanceReportController;
use App\Http\Controllers\School\Reports\AcademicsReportController;
use App\Http\Controllers\School\Reports\StudentReportController;
use App\Http\Controllers\School\Reports\HrReportController;
use App\Http\Controllers\School\Reports\AttendanceLiveLogController;
// Add these 'use' statements at the top
use App\Http\Controllers\School\Reports\LibraryReportController;
use App\Http\Controllers\School\Reports\TransportReportController;
use App\Http\Controllers\School\Reports\HostelReportController;
use App\Http\Controllers\School\Reports\InventoryReportController;
use App\Http\Controllers\School\CommunicationReportController;
use App\Http\Controllers\School\Reports\SystemReportController;
use App\Http\Controllers\School\Reports\GeneratedDocumentReportController;

// == REPORTS & ANALYTICS MODULE ==
Route::prefix('reports')->name('reports.')->middleware('permission:reports.view.dashboard')->group(function () {

    // Main Reporting Dashboard
    Route::get('/', [ReportDashboardController::class, 'index'])->name('index');

    // --- Student Attendance Report Routes ---
    Route::prefix('attendance')->name('attendance.')->middleware('permission:reports.view.student')->group(function () {
        Route::get('/student', [AttendanceReportController::class, 'student'])->name('student');
        Route::post('/student/export', [AttendanceReportController::class, 'exportStudent'])->name('student.export');

        // --- Attendance Live Log (Unified) ---
        Route::get('/live-log', [AttendanceLiveLogController::class, 'index'])->name('live-log.index');
        Route::get('/live-log/data', [AttendanceLiveLogController::class, 'data'])->name('live-log.data');
        Route::get('/live-log/export-csv', [AttendanceLiveLogController::class, 'exportCsv'])->name('live-log.export');
        Route::get('/attendance-submission-report', [AttendanceReportController::class, 'attendanceSubmissionReport'])->name('attendance-submission-report');
        Route::get('/export-attendance-submission-report', [AttendanceReportController::class, 'exportAttendanceSubmissionReport'])->name('export-attendance-submission-report');
    });

    // --- NEW: Staff Attendance Report Routes ---
    Route::prefix('staff-attendance')->name('staff-attendance.')->middleware('permission:reports.view.hr')->group(function () {
        Route::get('/', [StaffAttendanceReportController::class, 'index'])->name('index');
        Route::post('/export', [StaffAttendanceReportController::class, 'export'])->name('export');
    });

    // --- Finance Reports Routes ---
    Route::prefix('finance')->name('finance.')->middleware('permission:reports.view.finance')->group(function () {
        Route::get('/daily-collection', [FinanceReportController::class, 'dailyCollection'])->name('daily-collection');
        Route::get('/fee-type-collection', [FinanceReportController::class, 'feeTypeCollection'])->name('fee-type-collection');
        Route::post('/export/daily-collection', [FinanceReportController::class, 'exportDailyCollection'])->name('export.daily-collection');
        Route::post('/export-excel/daily-collection', [FinanceReportController::class, 'exportDailyCollectionExcel'])->name('export-excel.daily-collection');
        Route::post('/export/tally-daily-collection', [FinanceReportController::class, 'exportTallyDailyCollection'])->name('export.tally-daily-collection'); // NEW TALLY ROUTE
        Route::post('/export/fee-type-collection', [FinanceReportController::class, 'exportFeeTypeCollection'])->name('export.fee-type-collection');
        Route::get('/fee-dues', [FinanceReportController::class, 'feeDues'])->name('fee-dues');
        Route::post('/export/fee-dues', [FinanceReportController::class, 'exportFeeDues'])->name('export.fee-dues');
        Route::post('/export-excel/fee-dues', [FinanceReportController::class, 'exportFeeDuesExcel'])->name('export-excel.fee-dues');
        Route::get('/income-report', [FinanceReportController::class, 'incomeReport'])->name('income-report');
        Route::post('/export/income-report', [FinanceReportController::class, 'exportIncomeReport'])->name('export.income-report');
        Route::get('/expense-report', [FinanceReportController::class, 'expenseReport'])->name('expense-report');
        Route::post('/export/expense-report', [FinanceReportController::class, 'exportExpenseReport'])->name('export.expense-report');
        Route::get('/income-vs-expense', [FinanceReportController::class, 'incomeVsExpense'])->name('income-vs-expense');
        Route::post('/export/income-vs-expense', [FinanceReportController::class, 'exportIncomeVsExpense'])->name('export.income-vs-expense');
        Route::get('/student-fee-ledger', [FinanceReportController::class, 'studentFeeLedger'])->name('student-fee-ledger');
        Route::post('/export/student-fee-ledger', [FinanceReportController::class, 'exportStudentFeeLedger'])->name('export.student-fee-ledger');
        Route::post('/export-excel/student-fee-ledger', [FinanceReportController::class, 'exportStudentFeeLedgerExcel'])->name('export-excel.student-fee-ledger');
        Route::get('/payroll-report', [FinanceReportController::class, 'payrollReport'])->name('payroll-report');
        Route::post('/export/payroll-report', [FinanceReportController::class, 'exportPayrollReport'])->name('export.payroll-report');
        Route::get('/class-wise-collection', [FinanceReportController::class, 'classWiseCollection'])->name('class-wise-collection');
        Route::post('/export/class-wise-collection', [FinanceReportController::class, 'exportClassWiseCollection'])->name('export.class-wise-collection');
        Route::post('/export-excel/class-wise-collection', [FinanceReportController::class, 'exportClassWiseCollectionExcel'])->name('export-excel.class-wise-collection');
        Route::get('/defaulters-list', [FinanceReportController::class, 'defaultersList'])->name('defaulters-list');
        Route::post('/export/defaulters-list', [FinanceReportController::class, 'exportDefaultersList'])->name('export.defaulters-list');
        Route::post('/export-excel/defaulters-list', [FinanceReportController::class, 'exportDefaultersListExcel'])->name('export-excel.defaulters-list');
        Route::get('/monthly-financial-summary', [FinanceReportController::class, 'monthlyFinancialSummary'])->name('monthly-financial-summary');
        Route::post('/export/monthly-financial-summary', [FinanceReportController::class, 'exportMonthlyFinancialSummary'])->name('export.monthly-financial-summary');
        Route::post('/export-excel/monthly-financial-summary', [FinanceReportController::class, 'exportMonthlyFinancialSummaryExcel'])->name('export-excel.monthly-financial-summary');
        Route::get('/cancelled-receipts-report', [FinanceReportController::class, 'cancelledReceiptsReport'])->name('cancelled-receipts-report');
        Route::get('/export-cancelled-receipts-report', [FinanceReportController::class, 'exportCancelledReceiptsReport'])->name('export-cancelled-receipts-report');
        Route::get('/concession-report', [FinanceReportController::class, 'concessionReport'])->name('concession-report');
        Route::get('/export-concession-report', [FinanceReportController::class, 'exportConcessionReport'])->name('export-concession-report');
        Route::get('/head-wise-fee-report', [FinanceReportController::class, 'headWiseFeeReport'])->name('head-wise-fee-report');
        Route::get('/export-head-wise-fee-report', [FinanceReportController::class, 'exportHeadWiseFeeReport'])->name('export-head-wise-fee-report');
        Route::get('/fees-analysis', [FinanceReportController::class, 'feesAnalysis'])->name('fees-analysis');
        Route::get('/export-fees-analysis', [FinanceReportController::class, 'exportFeesAnalysis'])->name('export-fees-analysis');
        Route::get('/export-fees-analysis-pdf', [FinanceReportController::class, 'exportFeesAnalysisPdf'])->name('export-fees-analysis-pdf');
        Route::get('/collector-wise-report', [FinanceReportController::class, 'collectorWiseReport'])->name('collector-wise-report');
        Route::post('/export-excel/collector-wise-report', [FinanceReportController::class, 'exportCollectorWiseReportExcel'])->name('export-excel.collector-wise-report');
    });

    //  Academics Reports Routes ---
    Route::prefix('academics')->name('academics.')->middleware('permission:reports.view.academics')->group(function () {
        Route::get('/exam-marks-report', [AcademicsReportController::class, 'examMarksReport'])->name('exam-marks-report');
        Route::post('/export/exam-marks-report', [AcademicsReportController::class, 'exportExamMarksReport'])->name('export.exam-marks-report');
        Route::post('/export-excel/exam-marks-report', [AcademicsReportController::class, 'exportExamMarksReportExcel'])->name('export-excel.exam-marks-report');
        Route::get('/student-progress-report', [AcademicsReportController::class, 'studentProgressReport'])->name('student-progress-report');
        Route::post('/export/student-progress-report', [AcademicsReportController::class, 'exportStudentProgressReport'])->name('export.student-progress-report');
        Route::get('/class-performance-summary', [AcademicsReportController::class, 'classPerformanceSummary'])->name('class-performance-summary');
        Route::post('/export/class-performance-summary', [AcademicsReportController::class, 'exportClassPerformanceSummary'])->name('export.class-performance-summary');
        Route::post('/export-excel/class-performance-summary', [AcademicsReportController::class, 'exportClassPerformanceSummaryExcel'])->name('export-excel.class-performance-summary');
        Route::get('/consolidated-class-performance', [AcademicsReportController::class, 'consolidatedPerformanceSummary'])->name('consolidated-class-performance');
        Route::post('/export/consolidated-class-performance', [AcademicsReportController::class, 'exportConsolidatedPerformanceSummary'])->name('export.consolidated-class-performance');
        Route::post('/export-excel/consolidated-class-performance', [AcademicsReportController::class, 'exportConsolidatedPerformanceSummaryExcel'])->name('export-excel.consolidated-class-performance');
    });

    // --- NEW: Student Information Report Routes ---
    Route::prefix('student-info')->name('student-info.')->middleware('permission:reports.view.student')->group(function () {
        Route::get('/student-list-report', [StudentReportController::class, 'studentListReport'])->name('student-list-report');
        Route::post('/export/student-list-report', [StudentReportController::class, 'exportStudentListReport'])->name('export.student-list-report');
        Route::get('/attendance-percentage-report', [StudentReportController::class, 'attendancePercentageReport'])->name('attendance-percentage-report');
        Route::post('/export/attendance-percentage-report', [StudentReportController::class, 'exportAttendancePercentageReport'])->name('export.attendance-percentage-report');
        Route::get('/admission-report', [StudentReportController::class, 'admissionReport'])->name('admission_report');
        Route::get('/export-admission-report', [StudentReportController::class, 'exportAdmissionReport'])->name('export_admission_report');
        Route::get('/export-admission-report-excel', [StudentReportController::class, 'exportAdmissionReportExcel'])->name('export_admission_report_excel');
        Route::get('/total-strength-report', [StudentReportController::class, 'totalStrengthReport'])->name('total-strength-report');
        Route::get('/export-total-strength-report', [StudentReportController::class, 'exportTotalStrengthReport'])->name('export-total-strength-report');
        Route::get('/age-wise-summary-report', [StudentReportController::class, 'ageWiseSummaryReport'])->name('age-wise-summary-report');
        Route::post('/export/age-wise-summary-report', [StudentReportController::class, 'exportAgeWiseSummaryReport'])->name('export.age-wise-summary-report');
        Route::get('/sibling-report', [StudentReportController::class, 'siblingReport'])->name('sibling-report');
        Route::get('/export-sibling-report', [StudentReportController::class, 'exportSiblingReport'])->name('export-sibling-report');
    });

    // --- NEW: HR Report Routes ---
    Route::prefix('hr')->name('hr.')->middleware('permission:reports.view.hr')->group(function () {
        Route::get('/staff-list-report', [HrReportController::class, 'staffListReport'])->name('staff-list-report');
        Route::post('/export/staff-list-report', [HrReportController::class, 'exportStaffListReport'])->name('export.staff-list-report');
        Route::get('/staff-attendance-summary', [HrReportController::class, 'staffAttendanceSummary'])->name('staff-attendance-summary');
        Route::post('/export/staff-attendance-summary', [HrReportController::class, 'exportStaffAttendanceSummary'])->name('export.staff-attendance-summary');
        Route::get('/staff-loans-report', [HrReportController::class, 'staffLoansReport'])->name('staff-loans-report');
        Route::get('/statutory-compliance', [HrReportController::class, 'statutoryComplianceReport'])->name('statutory-compliance');
        Route::post('/export/pf-ecr', [HrReportController::class, 'exportPfECR'])->name('export.pf-ecr');
        Route::post('/export/esic-return', [HrReportController::class, 'exportEsicReturn'])->name('export.esic-return');
        Route::get('/leave-balance', [HrReportController::class, 'leaveBalanceReport'])->name('leave-balance');
    });

    // --- Library Reports ---
    Route::prefix('library')->name('library.')->middleware(['module:library', 'permission:library.manage'])->group(function () {
        Route::get('/book-issue-report', [LibraryReportController::class, 'bookIssueReport'])->name('book-issue-report');
        Route::post('/export/book-issue-report', [LibraryReportController::class, 'exportBookIssueReport'])->name('export.book-issue-report');
    });

    // --- Transport Reports ---
    Route::prefix('transport')->name('transport.')->middleware(['module:transport', 'permission:transport.manage'])->group(function () {
        Route::get('/student-transport-report', [TransportReportController::class, 'studentTransportReport'])->name('student-transport-report');
        Route::get('/export/student-transport-report', [TransportReportController::class, 'exportStudentTransportReport'])->name('export.student-transport-report');
        Route::get('/export-excel/student-transport-report', [TransportReportController::class, 'exportStudentTransportReportExcel'])->name('export-excel.student-transport-report');
    });

    // --- Communication Reports ---
    Route::prefix('communication')->name('communication.')->group(function () {
        Route::get('/deliverability', [CommunicationReportController::class, 'deliverabilityReport'])->name('deliverability');
        Route::post('/deliverability/clear', [CommunicationReportController::class, 'clearDeliverabilityLog'])->name('deliverability.clear');
    });
    // --- Hostel Reports ---
    Route::prefix('hostel')->name('hostel.')->middleware(['module:hostel', 'permission:hostel.manage'])->group(function () {
        Route::get('/hostel-occupancy-report', [HostelReportController::class, 'hostelOccupancyReport'])->name('hostel-occupancy-report');
        Route::post('/export/hostel-occupancy-report', [HostelReportController::class, 'exportHostelOccupancyReport'])->name('export.hostel-occupancy-report');
    });

    // --- Inventory Reports ---
    Route::prefix('inventory')->name('inventory.')->middleware(['module:inventory', 'permission:inventory.manage'])->group(function () {
        Route::get('/inventory-stock-report', [InventoryReportController::class, 'inventoryStockReport'])->name('inventory-stock-report');
        Route::post('/export/inventory-stock-report', [InventoryReportController::class, 'exportInventoryStockReport'])->name('export.inventory-stock-report');
    });

    // --- System Reports ---
    Route::prefix('system')->name('system.')->group(function () {
        Route::get('/logins', [SystemReportController::class, 'loginReport'])->name('logins');
        Route::get('/logins/export', [SystemReportController::class, 'exportLogins'])->name('logins.export');
        Route::get('/resolve-ip/{ip}', [SystemReportController::class, 'resolveIp'])->name('resolve-ip');
        
        // Generated Documents Ledger
        Route::get('/generated-documents', [GeneratedDocumentReportController::class, 'index'])->name('generated-documents');
        Route::get('/generated-documents/export', [GeneratedDocumentReportController::class, 'export'])->name('generated-documents.export');
        Route::get('/generated-documents/{id}/download', [GeneratedDocumentReportController::class, 'download'])->name('generated-documents.download');
        Route::post('/generated-documents/{id}/cancel', [GeneratedDocumentReportController::class, 'cancel'])->name('generated-documents.cancel');
    });

    // --- Knowledge Base & Chatbot ---
    Route::prefix('knowledge-base')->name('knowledge-base.')->group(function () {
        Route::resource('categories', \App\Http\Controllers\School\KnowledgeBase\CategoryController::class);
        Route::resource('articles', \App\Http\Controllers\School\KnowledgeBase\ArticleController::class);

        // Chatbot
        Route::get('chatbot', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'index'])->name('chatbot.index');
        Route::post('chatbot/send', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'sendMessage'])->name('chatbot.send');
        Route::get('chatbot/history/{conversationId}', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'getHistory'])->name('chatbot.history');
        Route::post('chatbot/clear', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'clearHistory'])->name('chatbot.clear');

        // Proxy & Models
        Route::post('chatbot/proxy', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'proxyToAi'])->name('chatbot.proxy');
        Route::get('chatbot/available-models', [\App\Http\Controllers\School\KnowledgeBase\ChatbotController::class, 'getAvailableModels'])->name('chatbot.models');
    });
});


use App\Http\Controllers\School\System\AuditTrailController;

// --- SYSTEM ROUTES ---
Route::get('audit-trail', [AuditTrailController::class, 'index'])
    ->name('audit-trail.index')
    ->middleware('permission:system.audit_trail.view');

Route::delete('audit-trail/clear', [AuditTrailController::class, 'destroy'])
    ->name('audit-trail.clear')
    ->middleware('permission:system.audit_trail.clear');

// == AJAX & API-LIKE ROUTES (Secured by the pages that call them) ==
Route::get('/get-sections/{class_id}', \App\Http\Controllers\School\Academics\SectionOptionsController::class)->name('get-sections');
Route::get('/get-students', [AttendanceReportController::class, 'getStudentsList'])->name('get-students');

Route::get('/get-students-by-section/{section_id}', function ($section_id) {
    $currentSession = AcademicSession::where('is_current', true)->firstOrFail();
    $students = Student::where('status', 'active')
        ->whereHas('sessions', fn($q) => $q->where('section_id', $section_id)->where('academic_session_id', $currentSession->id))
        ->get(['id', 'roll_no', 'first_name', 'last_name']);
    return response()->json($students);
})->name('get-students-by-section');
Route::get('/search-parents', [StudentController::class, 'searchParents'])->name('parents.search');
Route::get('/select2/students', [StudentTransportController::class, 'select2Search'])->name('select2.students');
Route::get('library/search-members', [BookIssueController::class, 'searchMembers'])->name('library.search.members');
Route::get('library/search-books', [BookIssueController::class, 'searchBooks'])->name('library.search.books');
Route::get('library/get-issued-books', [BookIssueController::class, 'getIssuedBooks'])->name('library.get.issued-books');
Route::get('hostel/search-students', [AllocationController::class, 'searchStudents'])->name('hostel.allocations.search-students');

Route::get('/get-subjects-by-class/{school_class}', [LiveClassController::class, 'getSubjectsByClass'])->name('get-subjects-by-class');

Route::any('/subscription/callback', [SubscriptionController::class, 'handleGatewayCallback'])->name('subscription.callback');
Route::post('/subscription/verify', [SubscriptionController::class, 'verify'])->name('subscription.verify');

// Webhook moved to web.php for public access


use App\Http\Controllers\School\BackupController;
use App\Http\Controllers\School\SchoolBackupDestinationController;
// == BACKUP MANAGEMENT ==
Route::prefix('backups')->name('backups.')->middleware('permission:system.backup.manage')->group(function () {
    Route::get('/', [BackupController::class, 'index'])->name('index');

    // demo_block: demo mode gives out one-click logins, so backup files
    // (full school data) must not be creatable or downloadable in a demo.
    Route::middleware('demo_block')->group(function () {
        Route::post('/create', [BackupController::class, 'create'])->name('create');
        Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download')->where('filename', '[A-Za-z0-9._-]+');
        Route::delete('/destroy/{filename}', [BackupController::class, 'destroy'])->name('destroy')->where('filename', '[A-Za-z0-9._-]+');
        Route::post('/settings/update', [BackupController::class, 'updateSettings'])->name('settings.update');

        // Off-site copies (per-school R2 / B2 / Telegram). Writes + the live
        // connection test carry credentials, so all are demo-blocked too.
        Route::post('/destinations', [SchoolBackupDestinationController::class, 'store'])->name('destinations.store');
        Route::put('/destinations/{destination}', [SchoolBackupDestinationController::class, 'update'])->name('destinations.update');
        Route::delete('/destinations/{destination}', [SchoolBackupDestinationController::class, 'destroy'])->name('destinations.destroy');
        Route::post('/destinations/test', [SchoolBackupDestinationController::class, 'test'])->name('destinations.test');
    });
});



use App\Http\Controllers\School\AdmissionFormSettingController;

Route::prefix('admission-settings')->name('admission-settings.')->group(function () {
    Route::get('/', [AdmissionFormSettingController::class, 'index'])->name('index');
    Route::post('/store-field', [AdmissionFormSettingController::class, 'storeField'])->name('store-field');
    Route::put('/update-field/{id}', [AdmissionFormSettingController::class, 'updateField'])->name('update-field');
    Route::delete('/delete-field/{id}', [AdmissionFormSettingController::class, 'destroyField'])->name('delete-field');
    Route::post('/update-settings', [AdmissionFormSettingController::class, 'updateSettings'])->name('update-settings');
});

use App\Http\Controllers\School\Biometric\BiometricDeviceController;
// == BIOMETRIC MODULE ==
Route::prefix('biometric')->name('biometric.')->middleware('module:biometric')->group(function () {
    Route::get('logs', [BiometricDeviceController::class, 'logs'])->name('logs.index')->middleware('permission:settings.school.manage');
    Route::get('/system-logs', [BiometricDeviceController::class, 'systemLogs'])->name('logs.system')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/control-panel', [BiometricDeviceController::class, 'controlPanel'])->name('devices.control_panel')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/control-panel/logs', [BiometricDeviceController::class, 'controlPanelLogs'])->name('devices.control_panel_logs')->middleware('permission:settings.school.manage');
    Route::post('/devices/{id}/command', [BiometricDeviceController::class, 'sendCommand'])->name('devices.command')->middleware('permission:settings.school.manage');
    Route::resource('devices', BiometricDeviceController::class)->middleware('permission:settings.school.manage'); // Reuse suitable permission or create new

    // User Mapping Routes
    Route::get('/devices/{id}/mapping', [BiometricDeviceController::class, 'userMapping'])->name('devices.mapping')->middleware('permission:settings.school.manage');
    Route::post('/devices/map-user', [BiometricDeviceController::class, 'mapUser'])->name('devices.map_user')->middleware('permission:settings.school.manage');
    Route::get('/devices/search-map-user', [BiometricDeviceController::class, 'searchUserToMap'])->name('devices.search_map')->middleware('permission:settings.school.manage');

    // Enrollment Sync ("Push users to device")
    Route::get('/devices/{id}/enroll', [BiometricDeviceController::class, 'enrollIndex'])->name('devices.enroll')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/enroll/candidates', [BiometricDeviceController::class, 'enrollCandidates'])->name('devices.enroll.candidates')->middleware('permission:settings.school.manage');
    Route::post('/devices/{id}/enroll/push', [BiometricDeviceController::class, 'enrollPush'])->name('devices.enroll.push')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/enroll/status', [BiometricDeviceController::class, 'enrollStatus'])->name('devices.enroll.status')->middleware('permission:settings.school.manage');

    // Template Export/Import
    Route::get('/devices/{id}/templates/export', [BiometricDeviceController::class, 'exportTemplates'])->name('devices.templates.export')->middleware('permission:settings.school.manage');
    Route::post('/devices/{id}/templates/import', [BiometricDeviceController::class, 'importTemplates'])->name('devices.templates.import')->middleware('permission:settings.school.manage');

    // Log Routes
    Route::get('/devices/{id}/logs', [BiometricDeviceController::class, 'deviceLogs'])->name('devices.logs')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/logs/data', [BiometricDeviceController::class, 'deviceLogsData'])->name('devices.logs.data')->middleware('permission:settings.school.manage');
    Route::delete('/devices/{id}/logs/clear', [BiometricDeviceController::class, 'clearDeviceLogs'])->name('devices.logs.clear')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/logs/export', [BiometricDeviceController::class, 'exportDeviceLogs'])->name('devices.logs.export')->middleware('permission:settings.school.manage');

    // Monitoring Logs (Face Detection Surveillance)
    Route::get('/monitoring-logs', [BiometricDeviceController::class, 'monitoringLogs'])->name('monitoring_logs')->middleware('permission:settings.school.manage');

    // API Playground (in-panel tester / simulator)
    Route::get('/playground', [BiometricDeviceController::class, 'playground'])->name('playground')->middleware('permission:settings.school.manage');
    Route::post('/playground/send', [BiometricDeviceController::class, 'playgroundSend'])->name('playground.send')->middleware('permission:settings.school.manage');

    // Live inbound diagnostics + detected-but-unregistered device serials
    Route::get('/devices/{id}/diagnostics', [BiometricDeviceController::class, 'diagnostics'])->name('devices.diagnostics')->middleware('permission:settings.school.manage');
    Route::get('/detected-serials', [BiometricDeviceController::class, 'detectedSerials'])->name('detected_serials')->middleware('permission:settings.school.manage');

    // Device API Token
    Route::get('/devices/{id}/generate-token', [BiometricDeviceController::class, 'generateToken'])->name('devices.generate_token')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/monitor', [BiometricDeviceController::class, 'liveMonitor'])->name('devices.monitor')->middleware('permission:settings.school.manage');
    Route::get('/devices/{id}/monitor/data', [BiometricDeviceController::class, 'liveMonitorData'])->name('devices.monitor.data')->middleware('permission:settings.school.manage');
}); // End of biometric routes

use App\Http\Controllers\School\Cctv\CctvController;
use App\Http\Controllers\School\Cctv\CctvCameraController;
use App\Http\Controllers\School\Cctv\CctvLogController;
// == CCTV / LIVE SURVEILLANCE MODULE ==
// Reuses the camera fleet (biometric_devices push_mode='camera').
//   Slice 1 — the Camera Wall + the authorised /watch seam.
//   Slice 2 — class assignment, the parent-viewing policy, short-lived stream
//             tokens, and the access log. See docs/cctv-module-plan.md.
//
// Every route resolves its camera through CctvAccessService (school-scoped by
// construction), never route-model binding — so no id can reach another
// school's camera.
Route::prefix('cctv')->name('cctv.')->middleware('module:cctv')->group(function () {
    // The wall is open to both tiers: cctv.view sees the whole school,
    // cctv.view.own sees only the classes the teacher is assigned to. The
    // service decides which; the middleware only decides who gets in the door.
    Route::middleware('permission:cctv.view|cctv.view.own')->group(function () {
        Route::get('/wall', [CctvController::class, 'wall'])->name('wall');
        // Lightweight online/offline poll for the wall's live status dots.
        Route::get('/status', [CctvController::class, 'status'])->name('status');
        // Session lifecycle. Literal-prefixed paths are declared BEFORE the
        // /{id}/… patterns so a segment named "sessions" can never be read as a
        // camera id.
        Route::post('/sessions/{viewLogId}/heartbeat', [CctvController::class, 'heartbeat'])->name('sessions.heartbeat');
        Route::post('/sessions/{viewLogId}/close', [CctvController::class, 'close'])->name('sessions.close');
        // Opens a logged view session and returns a SHORT-LIVED tokenised
        // manifest URL. `renew` re-authorises from scratch before re-minting.
        Route::get('/{id}/watch', [CctvController::class, 'watch'])->name('watch');
        Route::post('/{id}/renew', [CctvController::class, 'renew'])->name('renew');
    });

    // Camera CCTV settings + the school-wide parent-viewing policy. Separate
    // permission from viewing: "may watch" must never imply "may open the
    // school up to parents".
    Route::middleware('permission:cctv.manage')->group(function () {
        Route::get('/cameras', [CctvCameraController::class, 'index'])->name('cameras.index');
        Route::put('/cameras/policy', [CctvCameraController::class, 'updatePolicy'])->name('cameras.policy');
        Route::put('/cameras/{id}', [CctvCameraController::class, 'update'])->name('cameras.update');
    });

    // The access log is sensitive in its own right — it shows which staff
    // watched which room — so it carries its own permission.
    Route::get('/logs', [CctvLogController::class, 'index'])->name('logs.index')
        ->middleware('permission:cctv.logs.view');
}); // End of CCTV routes

use App\Http\Controllers\School\Attendance\QrAttendanceController;
use App\Http\Controllers\School\Attendance\QrAttendanceSettingController;
use App\Http\Controllers\School\Attendance\QrAttendanceReportController;
use App\Http\Controllers\School\Attendance\QrScanAuditController;
// == QR CODE / BARCODE ATTENDANCE MODULE ==
Route::prefix('qr-attendance')->name('qr-attendance.')->middleware('module:qr_attendance')->group(function () {
    Route::get('/', [QrAttendanceController::class, 'index'])
        ->name('index')->middleware('permission:qr_attendance.view');

    Route::get('/report', [QrAttendanceReportController::class, 'index'])
        ->name('report')->middleware('permission:qr_attendance.report');
    Route::get('/report/export', [QrAttendanceReportController::class, 'exportCsv'])
        ->name('report.export')->middleware('permission:qr_attendance.report');

    // Evidence trail from the staff-app scanner (accepted + blocked decisions).
    // Gated tighter than the attendance report: it exposes forensic device / GPS / IP
    // data and blocked attempts, so it is admin-only (qr_attendance.audit), not the
    // teacher-visible qr_attendance.report.
    Route::get('/audit', [QrScanAuditController::class, 'index'])
        ->name('audit')->middleware('permission:qr_attendance.audit');
    Route::get('/audit/export', [QrScanAuditController::class, 'exportCsv'])
        ->name('audit.export')->middleware('permission:qr_attendance.audit');
    Route::post('/audit/purge', [QrScanAuditController::class, 'purge'])
        ->name('audit.purge')->middleware('permission:qr_attendance.audit');
    Route::post('/audit/wipe', [QrScanAuditController::class, 'wipe'])
        ->name('audit.wipe')->middleware('permission:qr_attendance.audit');

    Route::post('/resolve', [QrAttendanceController::class, 'resolve'])
        ->name('resolve')->middleware('permission:qr_attendance.view|qr_attendance.mark', 'throttle:120,1');

    Route::post('/punch', [QrAttendanceController::class, 'punch'])
        ->name('punch')->middleware('permission:qr_attendance.mark', 'throttle:120,1');

    Route::get('/settings', [QrAttendanceSettingController::class, 'index'])
        ->name('settings')->middleware('permission:qr_attendance.settings');
    Route::post('/settings', [QrAttendanceSettingController::class, 'update'])
        ->name('settings.update')->middleware('permission:qr_attendance.settings');
}); // End of QR attendance routes

// == CBC / COMPETENCY ACADEMICS MODULE ==
use App\Http\Controllers\School\Cbc\CbcDashboardController;
use App\Http\Controllers\School\Cbc\StrandController as CbcStrandController;
use App\Http\Controllers\School\Cbc\AssessmentController as CbcAssessmentController;
use App\Http\Controllers\School\Cbc\CompetencyController as CbcCompetencyController;
use App\Http\Controllers\School\Cbc\PathwayController as CbcPathwayController;
use App\Http\Controllers\School\Cbc\SubjectSelectionController as CbcSubjectSelectionController;
use App\Http\Controllers\School\Cbc\ReportController as CbcReportController;

Route::prefix('cbc')->name('cbc.')->middleware('module:cbc')->group(function () {
    Route::get('/dashboard', [CbcDashboardController::class, 'index'])->name('dashboard')->middleware('permission:cbc.strand.manage');
    Route::post('/seed-demo', [CbcDashboardController::class, 'seedDemo'])->name('seed-demo')->middleware('permission:cbc.strand.manage');

    // Strands & Sub-Strands
    Route::resource('strands', CbcStrandController::class)->middleware('permission:cbc.strand.manage');
    Route::post('strands/{strand}/add-sub-strand', [CbcStrandController::class, 'addSubStrand'])->name('strands.add-sub-strand')->middleware('permission:cbc.strand.manage');

    // Assessments
    Route::resource('assessments', CbcAssessmentController::class)->except(['edit', 'update'])->middleware('permission:cbc.assessment.manage');
    Route::get('assessments/{assessment}/grade', [CbcAssessmentController::class, 'gradeView'])->name('assessments.grade')->middleware('permission:cbc.assessment.manage');
    Route::post('assessments/{assessment}/store-marks', [CbcAssessmentController::class, 'storeMarks'])->name('assessments.store-marks')->middleware('permission:cbc.assessment.manage');

    // Competencies
    Route::get('competencies', [CbcCompetencyController::class, 'index'])->name('competencies.index')->middleware('permission:cbc.competency.manage');
    Route::post('competencies', [CbcCompetencyController::class, 'store'])->name('competencies.store')->middleware('permission:cbc.competency.manage');
    Route::delete('competencies/{competency}', [CbcCompetencyController::class, 'destroy'])->name('competencies.destroy')->middleware('permission:cbc.competency.manage');
    Route::post('competencies/seed-defaults', [CbcCompetencyController::class, 'seedDefaults'])->name('competencies.seed-defaults')->middleware('permission:cbc.competency.manage');
    Route::get('competencies/assess-select', [CbcCompetencyController::class, 'assessmentSelect'])->name('competencies.assess-select')->middleware('permission:cbc.competency.manage');
    Route::get('competencies/assess', [CbcCompetencyController::class, 'assess'])->name('competencies.assess')->middleware('permission:cbc.competency.manage');
    Route::post('competencies/store-scores', [CbcCompetencyController::class, 'storeScores'])->name('competencies.store-scores')->middleware('permission:cbc.competency.manage');

    // Pathways & Tracks
    Route::get('pathways', [CbcPathwayController::class, 'index'])->name('pathways.index')->middleware('permission:cbc.pathway.manage');
    Route::post('pathways', [CbcPathwayController::class, 'storePathway'])->name('pathways.store')->middleware('permission:cbc.pathway.manage');
    Route::delete('pathways/{pathway}', [CbcPathwayController::class, 'destroyPathway'])->name('pathways.destroy')->middleware('permission:cbc.pathway.manage');
    Route::post('tracks', [CbcPathwayController::class, 'storeTrack'])->name('tracks.store')->middleware('permission:cbc.pathway.manage');
    Route::delete('tracks/{track}', [CbcPathwayController::class, 'destroyTrack'])->name('tracks.destroy')->middleware('permission:cbc.pathway.manage');

    // Student Subject Selection
    Route::get('students/{student}/pathway', [CbcSubjectSelectionController::class, 'select'])->name('students.pathway')->middleware('permission:cbc.pathway.manage');
    Route::post('students/{student}/pathway', [CbcSubjectSelectionController::class, 'store'])->name('students.pathway.store')->middleware('permission:cbc.pathway.manage');

    // CBC Reports
    Route::get('cbcreports', [CbcReportController::class, 'index'])->name('cbcreports.index')->middleware('permission:cbc.report.view');
    Route::post('cbcreports/generate', [CbcReportController::class, 'generate'])->name('cbcreports.generate')->middleware('permission:cbc.report.view');
});

// == CONTINUOUS ASSESSMENT MODULE ==
// Lightweight teacher-driven daily/weekly tests. Fully isolated from exams/report cards.
Route::prefix('assessment')->name('assessment.')->middleware('module:assessment')->group(function () {
    Route::get('dashboard', [\App\Http\Controllers\School\Assessment\DashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:assessment.dashboard.view');
    Route::get('guide', [\App\Http\Controllers\School\Assessment\DashboardController::class, 'guide'])
        ->name('guide')->middleware('permission:assessment.dashboard.view');

    // Assessment definitions (CRUD). Row-level scoping is enforced by AssessmentPolicy.
    Route::get('assessments', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'index'])
        ->name('assessments.index')->middleware('permission:assessment.dashboard.view');
    Route::get('assessments/create', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'create'])
        ->name('assessments.create')->middleware('permission:assessment.manage');
    // Class → Subject / Section cascade for the form (teacher-scoped).
    Route::get('assessment-options', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'options'])
        ->name('assessments.options')->middleware('permission:assessment.manage');
    Route::post('assessments', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'store'])
        ->name('assessments.store')->middleware('permission:assessment.manage');
    Route::get('assessments/{assessment}', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'show'])
        ->name('assessments.show')->middleware('permission:assessment.dashboard.view');
    Route::get('assessments/{assessment}/edit', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'edit'])
        ->name('assessments.edit')->middleware('permission:assessment.manage');
    Route::put('assessments/{assessment}', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'update'])
        ->name('assessments.update')->middleware('permission:assessment.manage');
    Route::delete('assessments/{assessment}', [\App\Http\Controllers\School\Assessment\AssessmentController::class, 'destroy'])
        ->name('assessments.destroy')->middleware('permission:assessment.manage');

    // Mark entry for a single sitting (occurrence).
    Route::get('occurrences/{occurrence}/marks', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'grid'])
        ->name('occurrences.marks')->middleware('permission:assessment.marks.enter|assessment.report.view');
    Route::post('occurrences/{occurrence}/marks', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'saveAjax'])
        ->name('occurrences.marks.save')->middleware('permission:assessment.marks.enter');
    Route::post('occurrences/{occurrence}/bulk', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'bulk'])
        ->name('occurrences.bulk')->middleware('permission:assessment.marks.enter');
    Route::post('occurrences/{occurrence}/publish', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'publish'])
        ->name('occurrences.publish')->middleware('permission:assessment.marks.publish');
    Route::post('occurrences/{occurrence}/reopen', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'reopen'])
        ->name('occurrences.reopen')->middleware('permission:assessment.marks.publish');
    Route::get('occurrences/{occurrence}/marksheet', [\App\Http\Controllers\School\Assessment\MarkEntryController::class, 'marksheet'])
        ->name('occurrences.marksheet')->middleware('permission:assessment.marks.enter|assessment.report.view');

    // Analytics (read-only, percentage-normalised). Teachers see their own; admins all.
    Route::get('reports', [\App\Http\Controllers\School\Assessment\ReportController::class, 'index'])
        ->name('reports.index')->middleware('permission:assessment.report.view');
    Route::get('reports/export/pdf', [\App\Http\Controllers\School\Assessment\ReportController::class, 'exportPdf'])
        ->name('reports.export.pdf')->middleware('permission:assessment.report.view');
    Route::get('reports/export/csv', [\App\Http\Controllers\School\Assessment\ReportController::class, 'exportCsv'])
        ->name('reports.export.csv')->middleware('permission:assessment.report.view');

    // Single-student full progress report.
    Route::get('reports/student', [\App\Http\Controllers\School\Assessment\ReportController::class, 'student'])
        ->name('reports.student')->middleware('permission:assessment.report.view');
    Route::get('reports/student/pdf', [\App\Http\Controllers\School\Assessment\ReportController::class, 'studentPdf'])
        ->name('reports.student.pdf')->middleware('permission:assessment.report.view');

    // Whole-class rank / merit list.
    Route::get('reports/ranking', [\App\Http\Controllers\School\Assessment\ReportController::class, 'ranking'])
        ->name('reports.ranking')->middleware('permission:assessment.report.view');
    Route::get('reports/ranking/pdf', [\App\Http\Controllers\School\Assessment\ReportController::class, 'rankingPdf'])
        ->name('reports.ranking.pdf')->middleware('permission:assessment.report.view');
});

// == FEEDBACK & SURVEYS MODULE (P0) ==
// One engine: survey / poll / feedback form. Admin builds & publishes; internal
// respondents (staff/teachers in P0) answer via their invitation token. Parent /
// student app parity and the public tokenised link are later phases.
Route::prefix('survey')->name('survey.')->middleware('module:survey')->group(function () {
    // Respondent flow — static segments first so they win over the {survey} wildcard.
    Route::get('mine', [\App\Http\Controllers\School\Survey\SurveyResponseController::class, 'mine'])
        ->name('mine')->middleware('permission:survey.respond');
    Route::get('r/{token}', [\App\Http\Controllers\School\Survey\SurveyResponseController::class, 'show'])
        ->name('respond')->middleware('permission:survey.respond');
    Route::post('r/{token}', [\App\Http\Controllers\School\Survey\SurveyResponseController::class, 'submit'])
        ->name('respond.submit')->middleware('permission:survey.respond');
    Route::get('r/{token}/done', [\App\Http\Controllers\School\Survey\SurveyResponseController::class, 'done'])
        ->name('done')->middleware('permission:survey.respond');

    // Landing dashboard + guide (static segments before the {survey} wildcard).
    Route::get('dashboard', [\App\Http\Controllers\School\Survey\SurveyDashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:survey.view');
    Route::get('guide', [\App\Http\Controllers\School\Survey\SurveyDashboardController::class, 'guide'])
        ->name('guide')->middleware('permission:survey.view');

    // Admin builder. Row-level access enforced by SurveyPolicy.
    Route::get('/', [\App\Http\Controllers\School\Survey\SurveyController::class, 'index'])
        ->name('index')->middleware('permission:survey.view');
    // Prebuilt templates (P4) — static segments before the {survey} wildcard.
    Route::get('templates', [\App\Http\Controllers\School\Survey\SurveyTemplateController::class, 'index'])
        ->name('templates')->middleware('permission:survey.create');
    Route::post('templates/{key}/use', [\App\Http\Controllers\School\Survey\SurveyTemplateController::class, 'use'])
        ->name('templates.use')->middleware('permission:survey.create');
    Route::get('create', [\App\Http\Controllers\School\Survey\SurveyController::class, 'create'])
        ->name('create')->middleware('permission:survey.create');
    Route::post('/', [\App\Http\Controllers\School\Survey\SurveyController::class, 'store'])
        ->name('store')->middleware('permission:survey.create');
    // Reporting (P1). Live aggregate, CSV export, and report snapshot publishing.
    Route::get('{survey}/report', [\App\Http\Controllers\School\Survey\SurveyReportController::class, 'show'])
        ->name('report')->middleware('permission:survey.report.view');
    // Individual responses (P2) — the raw material triagers read + flag.
    Route::get('{survey}/responses', [\App\Http\Controllers\School\Survey\SurveyReportController::class, 'responses'])
        ->name('responses')->middleware('permission:survey.report.view');
    Route::get('{survey}/report/export', [\App\Http\Controllers\School\Survey\SurveyReportController::class, 'exportCsv'])
        ->name('report.export')->middleware('permission:survey.report.view');
    Route::post('{survey}/report/publish', [\App\Http\Controllers\School\Survey\SurveyReportController::class, 'publish'])
        ->name('report.publish')->middleware('permission:survey.report.view');

    Route::get('{survey}', [\App\Http\Controllers\School\Survey\SurveyController::class, 'show'])
        ->name('show')->middleware('permission:survey.view');
    Route::get('{survey}/edit', [\App\Http\Controllers\School\Survey\SurveyController::class, 'edit'])
        ->name('edit')->middleware('permission:survey.create');
    Route::put('{survey}', [\App\Http\Controllers\School\Survey\SurveyController::class, 'update'])
        ->name('update')->middleware('permission:survey.create');
    Route::post('{survey}/publish', [\App\Http\Controllers\School\Survey\SurveyController::class, 'publish'])
        ->name('publish')->middleware('permission:survey.publish');
    Route::post('{survey}/close', [\App\Http\Controllers\School\Survey\SurveyController::class, 'close'])
        ->name('close')->middleware('permission:survey.publish');
    Route::delete('{survey}', [\App\Http\Controllers\School\Survey\SurveyController::class, 'destroy'])
        ->name('destroy')->middleware('permission:survey.create');
});

// == FEEDBACK TRIAGE (P2) ==
// The board where flagged feedback gets an owner, a status and an action. Part of
// the Surveys module; tenant-scoped via BelongsToSchool on FeedbackAction.
Route::prefix('feedback')->name('feedback.')->middleware(['module:survey', 'permission:feedback.triage'])->group(function () {
    Route::get('/', [\App\Http\Controllers\School\Survey\FeedbackActionController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\School\Survey\FeedbackActionController::class, 'store'])->name('store');
    Route::get('{feedback}', [\App\Http\Controllers\School\Survey\FeedbackActionController::class, 'show'])->name('show');
    Route::put('{feedback}', [\App\Http\Controllers\School\Survey\FeedbackActionController::class, 'update'])->name('update');
    Route::delete('{feedback}', [\App\Http\Controllers\School\Survey\FeedbackActionController::class, 'destroy'])->name('destroy');
});

// == COMPLIANCE & GOVERNANCE MODULE ==
// Governance layer over existing modules: country/board Compliance Packs +
// unified field layer (show/hide/require/relabel). Later phases add the document
// vault, validator, government reports and readiness dashboard.
Route::prefix('compliance')->name('compliance.')->middleware('module:compliance')->group(function () {
    Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceDashboardController::class, 'index'])
        ->name('dashboard');

    Route::prefix('packs')->name('packs.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\CompliancePackController::class, 'index'])->name('index');
        Route::post('install', [\App\Http\Controllers\School\Compliance\CompliancePackController::class, 'install'])->name('install');
        Route::post('uninstall', [\App\Http\Controllers\School\Compliance\CompliancePackController::class, 'uninstall'])->name('uninstall');
        Route::post('primary', [\App\Http\Controllers\School\Compliance\CompliancePackController::class, 'setPrimary'])->name('primary');
    });

    Route::prefix('fields')->name('fields.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceFieldController::class, 'index'])->name('index');
        Route::put('/', [\App\Http\Controllers\School\Compliance\ComplianceFieldController::class, 'update'])->name('update');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceProfileController::class, 'edit'])->name('edit');
        Route::put('/', [\App\Http\Controllers\School\Compliance\ComplianceProfileController::class, 'update'])->name('update');
    });

    // Statutory document vault (Phase 2)
    Route::get('documents/{document}/download', [\App\Http\Controllers\School\Compliance\ComplianceDocumentController::class, 'download'])
        ->name('documents.download');
    Route::resource('documents', \App\Http\Controllers\School\Compliance\ComplianceDocumentController::class)
        ->except(['show']);

    Route::get('checklist', [\App\Http\Controllers\School\Compliance\ComplianceChecklistController::class, 'index'])
        ->name('checklist');

    // Per-record compliance field capture (Phase 3)
    Route::prefix('records')->name('records.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'index'])->name('index');

        // Bulk editing: the grid (many records × many fields in one post) and the
        // CSV round-trip for schools that would rather work in Excel. Declared
        // BEFORE the {ownerType} routes so 'grid'/'import' are not swallowed.
        Route::get('grid', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'grid'])->name('grid');
        Route::put('grid', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'gridSave'])->name('grid.save');
        Route::get('template', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'template'])->name('template');
        Route::post('import', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'import'])->name('import');

        Route::get('{ownerType}/{id}/edit', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'edit'])
            ->where('ownerType', 'student|staff')->name('edit');
        Route::put('{ownerType}/{id}', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'update'])
            ->where('ownerType', 'student|staff')->name('update');
        Route::post('staff/{staff}/events', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'storeEvent'])->name('events.store');
        Route::delete('staff/{staff}/events/{event}', [\App\Http\Controllers\School\Compliance\ComplianceRecordController::class, 'destroyEvent'])->name('events.destroy');
    });

    // Data Validator (Phase 4) — triage queue: filter, export, accept-with-reason
    Route::prefix('validator')->name('validator.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceValidatorController::class, 'index'])->name('index');
        Route::get('export', [\App\Http\Controllers\School\Compliance\ComplianceValidatorController::class, 'export'])->name('export');
        Route::post('run', [\App\Http\Controllers\School\Compliance\ComplianceValidatorController::class, 'run'])->name('run');
        Route::post('waive', [\App\Http\Controllers\School\Compliance\ComplianceValidatorController::class, 'waive'])->name('waive');
        Route::post('unwaive', [\App\Http\Controllers\School\Compliance\ComplianceValidatorController::class, 'unwaive'])->name('unwaive');
    });

    // Government reports (Phase 4)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\GovernmentReportController::class, 'index'])->name('index');
        Route::get('{report}/download', [\App\Http\Controllers\School\Compliance\GovernmentReportController::class, 'download'])->name('download');
    });

    // Inspection checklists + compliance calendar (Phase 5)
    Route::prefix('inspections')->name('inspections.')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Compliance\ComplianceInspectionController::class, 'index'])->name('index');
        Route::put('/', [\App\Http\Controllers\School\Compliance\ComplianceInspectionController::class, 'update'])->name('update');
    });
    Route::get('calendar', [\App\Http\Controllers\School\Compliance\ComplianceCalendarController::class, 'index'])->name('calendar');

    // "Why this module?" guide
    Route::get('guide', [\App\Http\Controllers\School\Compliance\ComplianceDashboardController::class, 'guide'])->name('guide');
});

// == ENGAGEMENT & CREATIVES MODULE ==
// One publishable entity (engagement_posts.kind) surfaced on the parent/staff
// app home. Phase 1 = the Creatives/designs surface (birthday cards, festival
// banners, pop-ups) built on the shared canvas designer. Later phases add
// auto-send + festival calendar (Phase 2) and the feed surfaces + app endpoint
// (Phase 3). See docs/gaps/tier-1-engagement-creatives-plan.md.
Route::prefix('engagement')->name('engagement.')->middleware('module:engagement')->group(function () {
    Route::prefix('designs')->name('designs.')->middleware('permission:engagement.design.manage')->group(function () {
        Route::get('/', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'index'])->name('index');
        // Static segments before the {design} wildcard.
        Route::get('create', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'store'])->name('store');
        // Preview + render (static suffixes, so no clash with the {design} verbs).
        Route::get('{design}/preview', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'preview'])->name('preview');
        Route::get('{design}/render-data', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'renderData'])->name('render-data');
        Route::get('{design}/preview-image', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'previewImage'])->name('preview.image');
        Route::post('{design}/download', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'download'])->name('download');
        Route::get('{design}/edit', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'edit'])->name('edit');
        Route::put('{design}', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'update'])->name('update');
        Route::delete('{design}', [\App\Http\Controllers\School\Engagement\EngagementDesignController::class, 'destroy'])->name('destroy');
    });

    // Auto-send config + managers (Phase 2).
    Route::middleware('permission:engagement.manage')->group(function () {
        Route::get('settings', [\App\Http\Controllers\School\Engagement\EngagementSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [\App\Http\Controllers\School\Engagement\EngagementSettingController::class, 'update'])->name('settings.update');

        Route::get('birthdays', [\App\Http\Controllers\School\Engagement\EngagementBirthdayController::class, 'index'])->name('birthdays.index');

        Route::get('festivals', [\App\Http\Controllers\School\Engagement\EngagementFestivalController::class, 'index'])->name('festivals.index');
        Route::post('festivals', [\App\Http\Controllers\School\Engagement\EngagementFestivalController::class, 'store'])->name('festivals.store');
        Route::delete('festivals/{festival}', [\App\Http\Controllers\School\Engagement\EngagementFestivalController::class, 'destroy'])->name('festivals.destroy');
    });
});
