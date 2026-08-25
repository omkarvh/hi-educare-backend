<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Notifications\BulkAdmitCardReadyNotification;
use App\Services\AdmitCardFallbackService;
use App\Services\AdmitCardRenderer;
use App\Services\AdmitCardSheetLayout;
use App\Services\ExamGateService;
use App\Services\Pdf\PdfRenderer;
use App\Traits\HandlesPdfAssets;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Renders a whole class's admit cards into one PDF off the request.
 *
 * The browser print path is fine for a section; a 200-student class through
 * headless Chrome is not something to make an admin hold a tab open for.
 * Mirrors GenerateBulkMarksheetJob, including its hard-won lesson: the academic
 * session is passed in explicitly, because a queue job cannot see the user's
 * session pin and would otherwise silently print the wrong year.
 */
class GenerateBulkAdmitCardJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, HandlesPdfAssets;

    public int $timeout = 900;
    public int $tries = 1;
    public int $uniqueFor = 900;

    public function __construct(
        private readonly int $examId,
        private readonly int $classId,
        private readonly int $sectionId,
        private readonly int $initiatedByUserId,
        private readonly int $academicSessionId,
        private readonly int $perPage = 1,
        private readonly bool $canOverrideLocks = false,
    ) {}

    public function uniqueId(): string
    {
        return "bulk_admit_card_{$this->academicSessionId}_{$this->examId}_{$this->classId}_{$this->sectionId}";
    }

    public function handle(
        AdmitCardRenderer $renderer,
        AdmitCardFallbackService $templates,
        ExamGateService $gate,
    ): void {
        $exam = Exam::with('academicSession', 'admitCardSetting')->find($this->examId);
        $class = SchoolClass::find($this->classId);
        $section = Section::find($this->sectionId);

        if (!$exam || !$class) {
            Log::warning("GenerateBulkAdmitCardJob: exam {$this->examId} or class {$this->classId} is gone.");
            return;
        }

        $schedule = $exam->schedules()
            ->with('subject')
            ->where('school_class_id', $this->classId)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        if ($schedule->isEmpty()) {
            Log::warning("GenerateBulkAdmitCardJob: exam {$this->examId} has no schedule for class {$this->classId}.");
            $this->notifyFailure($exam->name, 'That ' . term('class', lower: true) . ' has no exam schedule, so there was nothing to print.');
            return;
        }

        // The register of the requested session — everyone who sat in this class
        // that year, not only those still active today.
        $enr = Student::ENROLLMENT_ALIAS;
        $students = Student::onRegister($this->academicSessionId)
            ->withoutExited()
            ->where("{$enr}.school_class_id", $this->classId)
            ->where("{$enr}.section_id", $this->sectionId)
            ->with(['school', 'studentFees'])
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();

        if ($students->isEmpty()) {
            Log::warning("GenerateBulkAdmitCardJob: no students on the register for class {$this->classId}.");
            $this->notifyFailure($exam->name, 'No students were found on that register.');
            return;
        }

        // Same gate the interactive bulk print applies: locked students are
        // skipped, and the count is reported rather than quietly swallowed.
        $eligible = $students->filter(
            fn (Student $s) => $gate->admitCard($s, $exam, $this->canOverrideLocks)->allowed
        )->values();

        $skipped = $students->count() - $eligible->count();

        if ($eligible->isEmpty()) {
            $this->notifyFailure($exam->name, 'Every student is locked (not released, fee dues, or on hold), so no cards were generated.');
            return;
        }

        $school = $students->first()->school;
        $template = $templates->resolveTemplate($school, $exam->admitCardSetting);

        $cards = [];
        foreach ($eligible as $student) {
            try {
                // Only the papers this student sits — electives they skipped are dropped.
                $studentSchedule = $renderer->scheduleForStudent($student, $schedule, $this->academicSessionId);

                $html = $renderer->render(
                    $template->content,
                    $student,
                    $exam,
                    $exam->admitCardSetting,
                    $studentSchedule,
                    ['class_name' => $class->name, 'section_name' => optional($section)->name]
                );

                // Inline images before Chrome sees them — a remote fetch inside the
                // render is the difference between 30 seconds and a hung job.
                $cards[] = $this->convertImagesToBase64($html);
            } catch (\Throwable $e) {
                // One bad record must not cost the other 199 cards.
                Log::error("GenerateBulkAdmitCardJob: failed for student {$student->id}", ['error' => $e->getMessage()]);
            }
        }

        if (empty($cards)) {
            $this->notifyFailure($exam->name, 'Every card failed to render. Check the log for the underlying error.');
            return;
        }

        // 2-up is a landscape sheet — the renderer must be told, or Chrome lays
        // two landscape-width slots onto a portrait page and clips the second.
        $layout = AdmitCardSheetLayout::for($this->perPage);

        $pdf = app(PdfRenderer::class)->pdf($this->wrap($cards, $layout), [
            'margins'   => 6,
            'landscape' => $layout['landscape'],
        ]);

        Storage::makeDirectory('admit-cards/bulk');
        $path = 'admit-cards/bulk/admit_cards_exam_' . $exam->id . '_class_' . $this->classId
            . '_' . now()->format('Ymd_His') . '.pdf';
        Storage::put($path, $pdf);

        if ($user = User::find($this->initiatedByUserId)) {
            $user->notify(new BulkAdmitCardReadyNotification(
                examName: $exam->name,
                className: $class->name . (optional($section)->name ? ' - ' . $section->name : ''),
                studentCount: count($cards),
                skippedCount: $skipped,
                downloadUrl: route('school.admit-cards.bulk-download.file', ['path' => base64_encode($path)]),
            ));
        }

        Log::info("GenerateBulkAdmitCardJob: wrote {$path} (" . count($cards) . " cards, {$skipped} skipped).");
    }

    /**
     * Page frame for the PDF. The N-up geometry comes from AdmitCardSheetLayout,
     * the same source the browser print wrapper uses, so the two can never drift
     * into producing different sheets.
     *
     * @param  array<int, string>  $cards
     * @param  array<string, mixed>  $layout
     */
    private function wrap(array $cards, array $layout): string
    {
        $body = '';
        foreach (array_chunk($cards, $layout['perPage']) as $sheet) {
            $body .= '<div class="page-break"><div class="slots">';
            foreach ($sheet as $card) {
                $body .= '<div class="slot"><div class="card-canvas">' . $card . '</div></div>';
            }
            $body .= '</div></div>';
        }

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { margin: 0; padding: 0; background: #fff; font-family: Arial, sans-serif; }
            .page-break { page-break-after: always; }
            .page-break:last-child { page-break-after: auto; }
            ' . AdmitCardSheetLayout::css($layout) . '
        </style></head><body>' . $body . '</body></html>';
    }

    /**
     * A bulk print that produces nothing must say so. Written straight to the
     * notifications table rather than through the notification class, which is
     * shaped for the success case and carries a download URL.
     */
    private function notifyFailure(string $examName, string $reason): void
    {
        if (!User::find($this->initiatedByUserId)) {
            return;
        }

        DB::table('notifications')->insert([
            'id'              => Str::uuid()->toString(),
            'type'            => BulkAdmitCardReadyNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id'   => $this->initiatedByUserId,
            'data'            => json_encode([
                'title'   => '❌ Bulk Admit Cards Failed',
                'message' => "No admit cards were generated for '{$examName}'. {$reason}",
                'type'    => 'bulk_admit_card_failed',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("GenerateBulkAdmitCardJob: failed permanently for exam {$this->examId}", [
            'error' => $exception->getMessage(),
        ]);

        $this->notifyFailure('exam #' . $this->examId, 'Error: ' . $exception->getMessage());
    }
}
