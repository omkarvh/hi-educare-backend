<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Apps\Core\Controllers\AppsCenterController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGDashboardController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGQuestionController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGImportController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGPaperController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGGeneratorController;
use App\Apps\Tools\QuestionPaperGenerator\Controllers\QPGTemplateController;
use App\Apps\Tools\Student360\Controllers\Student360Controller;
use App\Apps\Tools\SeatingPlanner\Controllers\SeatingDashboardController;
use App\Apps\Tools\SeatingPlanner\Controllers\ExamHallController;
use App\Apps\Tools\SeatingPlanner\Controllers\SeatingPlanController;
use App\Apps\Tools\SeatingPlanner\Controllers\SeatingGeneratorController;
use App\Apps\Tools\SeatingPlanner\Controllers\SeatingOutputController;
use App\Apps\Tools\SeatingPlanner\Controllers\SeatingInvigilatorController;

/*
|--------------------------------------------------------------------------
| Apps Center Routes
|--------------------------------------------------------------------------
|
| All routes here are already wrapped in 'web' + 'school' middleware group
| with prefix 'school/apps' and name 'school.apps.' via bootstrap/app.php.
|
| Additional gating is applied per tool via the 'apps_tool' middleware.
|
*/

Route::middleware('module:apps_center')->group(function () {

    // ══════════════════════════════════════════════════════════════════════
    // GALLERY — Apps Center landing page
    // ══════════════════════════════════════════════════════════════════════
    Route::get('/', [AppsCenterController::class, 'index'])->name('index');

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Question Paper Generator
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('question-paper')->name('qpg.')->middleware('apps_tool:question_paper_generator')->group(function () {

        // Dashboard
        Route::get('/', [QPGDashboardController::class, 'index'])->name('index');

        // Question Bank CRUD
        Route::get('questions/data', [QPGQuestionController::class, 'getData'])->name('questions.data');
        Route::resource('questions', QPGQuestionController::class);

        // Import / Export
        Route::get('import', [QPGImportController::class, 'showForm'])->name('import.form');
        Route::post('import', [QPGImportController::class, 'import'])->name('import.store');
        // Copy questions from the Online Exam bank into the QPG bank (one-way).
        Route::get('import/online-bank', [QPGImportController::class, 'onlineBankForm'])->name('online-bank.form');
        Route::post('import/online-bank', [QPGImportController::class, 'importOnlineBank'])->name('online-bank.import');
        Route::get('import/template', [QPGImportController::class, 'downloadTemplate'])->name('import.template');
        Route::get('export', [QPGImportController::class, 'export'])->name('export');

        // Paper Wizard
        Route::get('papers/create', [QPGPaperController::class, 'create'])->name('papers.create');
        Route::post('papers/store-setup', [QPGPaperController::class, 'storeSetup'])->name('papers.store-setup');
        // Edit an existing paper's setup (title / class / subject / marks…).
        Route::get('papers/{paper}/edit', [QPGPaperController::class, 'editSetup'])->name('papers.edit');
        Route::put('papers/{paper}/setup', [QPGPaperController::class, 'updateSetup'])->name('papers.update-setup');
        Route::get('papers/{paper}/sections', [QPGPaperController::class, 'sections'])->name('papers.sections');
        Route::post('papers/{paper}/sections', [QPGPaperController::class, 'storeSections'])->name('papers.store-sections');
        Route::get('papers/{paper}/questions', [QPGPaperController::class, 'pickQuestions'])->name('papers.pick-questions');
        Route::post('papers/{paper}/questions', [QPGPaperController::class, 'storeQuestions'])->name('papers.store-questions');
        Route::post('papers/{paper}/auto-assign', [QPGPaperController::class, 'autoAssign'])->name('papers.auto-assign');
        // Rich per-section auto-fill by difficulty blueprint (append) + clear.
        Route::post('papers/{paper}/sections/{section}/auto-fill', [QPGPaperController::class, 'autoFillSection'])->name('papers.section.auto-fill');
        Route::delete('papers/{paper}/sections/{section}/questions', [QPGPaperController::class, 'clearSection'])->name('papers.section.clear');
        Route::get('papers/{paper}/preview', [QPGPaperController::class, 'preview'])->name('papers.preview');

        // Paper Archive
        Route::get('papers', [QPGPaperController::class, 'index'])->name('papers.index');
        Route::get('papers/{paper}', [QPGPaperController::class, 'show'])->name('papers.show');
        Route::delete('papers/{paper}', [QPGPaperController::class, 'destroy'])->name('papers.destroy');

        // Generation & Download
        Route::post('papers/{paper}/generate', [QPGGeneratorController::class, 'generate'])->name('papers.generate');
        Route::get('papers/{paper}/download/{type}', [QPGGeneratorController::class, 'download'])->name('papers.download');
        Route::get('papers/{paper}/download-booklet', [QPGGeneratorController::class, 'downloadBooklet'])->name('papers.download-booklet');

        // Templates
        Route::get('templates', [QPGTemplateController::class, 'index'])->name('templates.index');
        Route::get('templates/create', [QPGTemplateController::class, 'create'])->name('templates.create');
        Route::post('templates', [QPGTemplateController::class, 'store'])->name('templates.store');
        Route::get('templates/{template}', [QPGTemplateController::class, 'show'])->name('templates.show');
        Route::get('templates/{template}/edit', [QPGTemplateController::class, 'edit'])->name('templates.edit');
        Route::put('templates/{template}', [QPGTemplateController::class, 'update'])->name('templates.update');
        Route::delete('templates/{template}', [QPGTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::get('templates/{template}/preview', [QPGTemplateController::class, 'preview'])->name('templates.preview');
    });

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Financial Analytics & Reports
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('financial-analytics')->name('fa.')->middleware('apps_tool:financial_analytics')->group(function () {
        Route::get('/', [\App\Apps\Tools\FinancialAnalytics\Controllers\FADashboardController::class, 'index'])->name('index');
        
        // P&L Statement
        Route::get('/profit-loss', [\App\Apps\Tools\FinancialAnalytics\Controllers\FAProfitLossController::class, 'index'])->name('profit-loss');
        
        // Cash Flow Statement
        Route::get('/cash-flow', [\App\Apps\Tools\FinancialAnalytics\Controllers\FACashFlowController::class, 'index'])->name('cash-flow');

        // Trial Balance (GL-backed)
        Route::get('/trial-balance', [\App\Apps\Tools\FinancialAnalytics\Controllers\FATrialBalanceController::class, 'index'])->name('trial-balance');

        // Export Hub
        Route::get('/export-hub', [\App\Apps\Tools\FinancialAnalytics\Controllers\FAExportController::class, 'index'])->name('export.index');
        Route::post('/export/tally', [\App\Apps\Tools\FinancialAnalytics\Controllers\FAExportController::class, 'exportTally'])->name('export.tally');
        Route::post('/export/masters', [\App\Apps\Tools\FinancialAnalytics\Controllers\FAExportController::class, 'exportMasters'])->name('export.masters');
    });

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Digital Whiteboard
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('whiteboard')->name('whiteboard.')->middleware('apps_tool:digital_whiteboard')->group(function () {
        Route::get('/', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'index'])->name('index');
        Route::post('/create', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'create'])->name('create');
        Route::get('/{board}/edit', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'editor'])->name('editor');
        Route::post('/{board}/save', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'save'])->name('save');
        Route::post('/{board}/toggle-public', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'togglePublic'])->name('togglePublic');
        Route::delete('/{board}', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'delete'])->name('delete');
    });

    // Shareable link (not protected by the tool middleware so students/others can view it if public)
    Route::get('/whiteboard/share/{uuid}', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'share'])->name('whiteboard.share');
    Route::get('/whiteboard/data/{uuid}', [\App\Apps\Tools\Whiteboard\Controllers\WhiteboardController::class, 'getData'])->name('whiteboard.getData');

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Student 360 View  (session-independent unified profile)
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('student-360')->name('s360.')->middleware('apps_tool:student_360')->group(function () {
        Route::get('/', [Student360Controller::class, 'index'])->name('index');
        Route::get('/data', [Student360Controller::class, 'data'])->name('data');
        Route::get('/student/{student}', [Student360Controller::class, 'show'])->name('show');
        Route::get('/student/{student}/pdf', [Student360Controller::class, 'pdf'])->name('pdf');
        Route::get('/certificate/{document}/print', [Student360Controller::class, 'printCertificate'])->name('certificate.print');
        Route::post('/student/{student}/notes', [Student360Controller::class, 'storeNote'])->name('notes.store');
        Route::delete('/notes/{note}', [Student360Controller::class, 'destroyNote'])->name('notes.destroy');
    });

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Seating Arrangement Generator
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('seating')->name('seating.')->middleware('apps_tool:seating_planner')->group(function () {

        // Dashboard
        Route::get('/', [SeatingDashboardController::class, 'index'])->name('index');

        // Hall Registry CRUD
        Route::get('halls', [ExamHallController::class, 'index'])->name('halls.index');
        Route::get('halls/create', [ExamHallController::class, 'create'])->name('halls.create');
        Route::post('halls', [ExamHallController::class, 'store'])->name('halls.store');
        Route::get('halls/{hall}/edit', [ExamHallController::class, 'edit'])->name('halls.edit');
        Route::put('halls/{hall}', [ExamHallController::class, 'update'])->name('halls.update');
        Route::delete('halls/{hall}', [ExamHallController::class, 'destroy'])->name('halls.destroy');
        Route::post('halls/{hall}/toggle', [ExamHallController::class, 'toggle'])->name('halls.toggle');

        // Seating Plans (builder)
        Route::get('plans', [SeatingPlanController::class, 'index'])->name('plans.index');
        Route::get('plans/create', [SeatingPlanController::class, 'create'])->name('plans.create');
        Route::post('plans/pool-preview', [SeatingPlanController::class, 'poolPreview'])->name('plans.pool-preview');
        Route::post('plans', [SeatingPlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}', [SeatingPlanController::class, 'show'])->name('plans.show');
        Route::delete('plans/{plan}', [SeatingPlanController::class, 'destroy'])->name('plans.destroy');

        // Generation & editor
        Route::post('plans/{plan}/generate', [SeatingGeneratorController::class, 'generate'])->name('plans.generate');
        Route::get('plans/{plan}/editor', [SeatingGeneratorController::class, 'editor'])->name('plans.editor');
        Route::post('plans/{plan}/reseat', [SeatingGeneratorController::class, 'reseat'])->name('plans.reseat');
        Route::post('plans/{plan}/lock', [SeatingGeneratorController::class, 'toggleLock'])->name('plans.lock');

        // Printable outputs (DomPDF)
        Route::get('plans/{plan}/outputs', [SeatingOutputController::class, 'outputs'])->name('plans.outputs');
        Route::get('plans/{plan}/print/chart', [SeatingOutputController::class, 'chart'])->name('plans.print.chart');
        Route::get('plans/{plan}/print/door-list', [SeatingOutputController::class, 'doorList'])->name('plans.print.door-list');
        Route::get('plans/{plan}/print/attendance', [SeatingOutputController::class, 'attendance'])->name('plans.print.attendance');
        Route::get('plans/{plan}/print/index', [SeatingOutputController::class, 'index'])->name('plans.print.index');
        Route::get('plans/{plan}/print/slips', [SeatingOutputController::class, 'slips'])->name('plans.print.slips');

        // Invigilators (duty roster)
        Route::get('plans/{plan}/invigilators', [SeatingInvigilatorController::class, 'index'])->name('plans.invigilators.index');
        Route::post('plans/{plan}/invigilators', [SeatingInvigilatorController::class, 'store'])->name('plans.invigilators.store');
        Route::delete('plans/{plan}/invigilators/{invigilator}', [SeatingInvigilatorController::class, 'destroy'])->name('plans.invigilators.destroy');

        // Finalize / unlock
        Route::post('plans/{plan}/finalize', [SeatingPlanController::class, 'finalize'])->name('plans.finalize');
        Route::post('plans/{plan}/unlock', [SeatingPlanController::class, 'unlock'])->name('plans.unlock');
    });

    // ══════════════════════════════════════════════════════════════════════
    // TOOL: Data Export Hub  (column-intelligent exports for any module)
    // ══════════════════════════════════════════════════════════════════════
    Route::prefix('export-hub')->name('export.')->middleware('apps_tool:data_import_export')->group(function () {
        Route::get('/', [\App\Apps\Tools\ExportHub\Controllers\ExportHubController::class, 'index'])->name('index');
        Route::get('{source}/builder', [\App\Apps\Tools\ExportHub\Controllers\ExportBuilderController::class, 'builder'])->name('builder');
        Route::post('{source}/preview', [\App\Apps\Tools\ExportHub\Controllers\ExportBuilderController::class, 'preview'])->name('preview');
        Route::post('{source}/download', [\App\Apps\Tools\ExportHub\Controllers\ExportBuilderController::class, 'download'])->name('download');
        Route::post('{source}/presets', [\App\Apps\Tools\ExportHub\Controllers\ExportPresetController::class, 'store'])->name('presets.store');
        Route::delete('presets/{preset}', [\App\Apps\Tools\ExportHub\Controllers\ExportPresetController::class, 'destroy'])->name('presets.destroy');
    });

    // ══════════════════════════════════════════════════════════════════════
    // FUTURE TOOLS — Add route groups here as they are built
    // ══════════════════════════════════════════════════════════════════════
    // Route::prefix('at-risk')->name('ard.')->middleware('apps_tool:at_risk_detector')->group(function () { ... });
});
