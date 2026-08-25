<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DatesheetPublication;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ExamDatesheetPublishedNotification;
use App\Services\Pdf\PdfRenderer;
use App\Support\Media;
use App\Traits\HandlesPdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * The datesheet: `ExamSchedule` rows laid out as the sheet a school pins on the
 * notice board and pushes to parents.
 *
 * Everything here is DERIVED from the schedule — there is no second copy of the
 * exam timetable. The only stored state is the publish event
 * ({@see DatesheetPublication}) and the rendered PDF that went with it.
 */
class DatesheetService
{
    use HandlesPdfAssets;

    /**
     * Classes this exam can publish a datesheet for: the exam's declared class
     * scope (undeclared = all classes), narrowed to those that actually have
     * schedule rows. A class with no rows has nothing to put on a sheet.
     *
     * @return Collection<int, SchoolClass>
     */
    public function classesInScope(Exam $exam): Collection
    {
        $withRows = ExamSchedule::where('exam_id', $exam->id)
            ->distinct()
            ->pluck('school_class_id')
            ->filter()
            ->all();

        if (empty($withRows)) {
            return collect();
        }

        return SchoolClass::whereIn('id', $withRows)
            ->when(!$exam->appliesToAllClasses(), fn ($q) => $q->whereIn('id', $exam->classes->pluck('id')))
            ->orderedByLevel()
            ->get();
    }

    /**
     * The datesheet rows for one class, in the order they will be sat.
     *
     * @return Collection<int, ExamSchedule>
     */
    public function rows(Exam $exam, int $classId): Collection
    {
        return ExamSchedule::where('exam_id', $exam->id)
            ->where('school_class_id', $classId)
            ->with('subject:id,name,subject_code')
            ->get()
            // Undated rows sort last rather than first: an incomplete entry is
            // what the admin has to fix, so it belongs at the bottom of the list
            // and not at the top of the sheet.
            ->sortBy(fn (ExamSchedule $r) => [$r->exam_date?->timestamp ?? PHP_INT_MAX, (string) $r->start_time])
            ->values();
    }

    /**
     * Is this class's datesheet fit to publish?
     *
     * The guard exists because a half-empty datesheet is worse than none. What
     * "empty" can actually mean here is constrained by the schema:
     * `exam_schedules.exam_date`, `start_time` and `end_time` are all NOT NULL,
     * so a STORED row cannot be missing them. The date/time checks below are
     * therefore defensive only — they would catch it if those columns are ever
     * relaxed, and cost nothing today.
     *
     * The real incompleteness is a subject the class studies that has NO paper
     * scheduled at all: the parent then reads a sheet showing 4 of 6 papers and
     * assumes the other two are not being examined. That is `unscheduled`, and
     * publishing over it requires an explicit acknowledgement (see publish()),
     * rather than a hard block — schools legitimately skip PE, electives and
     * activity subjects, and a hard block would stop them publishing anything.
     *
     * WARNING ONLY — a missing room. The schedule screen labels room "Optional"
     * and many schools seat students in their own classroom, so enforcing it
     * would stop those schools publishing at all.
     *
     * @return array{ready:bool, total:int, blockers:list<string>, warnings:list<string>, unscheduled:list<string>}
     */
    public function readiness(Exam $exam, int $classId): array
    {
        $rows = $this->rows($exam, $classId);
        $blockers = [];
        $warnings = [];

        foreach ($rows as $row) {
            $subject = $row->subject->name ?? 'Unknown subject';

            if (!$row->exam_date) {
                $blockers[] = "{$subject} — no exam date";
            } elseif (!$row->start_time) {
                $blockers[] = "{$subject} — no start time";
            }

            if (!$row->room_number) {
                $warnings[] = "{$subject} — no room";
            }
        }

        if ($rows->isEmpty()) {
            $blockers[] = 'Nothing has been scheduled for this ' . term('class', lower: true) . ' yet';
        }

        return [
            'ready'       => empty($blockers),
            'total'       => $rows->count(),
            'blockers'    => $blockers,
            'warnings'    => $warnings,
            'unscheduled' => $this->unscheduledSubjects($classId, $rows),
        ];
    }

    /**
     * Subjects the class studies that have no paper on this sheet.
     *
     * @param  Collection<int, ExamSchedule>  $rows
     * @return list<string>
     */
    private function unscheduledSubjects(int $classId, Collection $rows): array
    {
        $class = SchoolClass::with('subjects:id,name')->find($classId);

        if (!$class) {
            return [];
        }

        $scheduled = $rows->pluck('subject_id')->filter()->all();

        return $class->subjects
            ->reject(fn ($s) => in_array($s->id, $scheduled))
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * The already-published datesheet for a class, preferring that class's own
     * sheet and falling back to a combined (school-wide) one.
     */
    public function publicationFor(Exam $exam, ?int $classId): ?DatesheetPublication
    {
        return DatesheetPublication::where('exam_id', $exam->id)
            ->whereNotNull('published_at')
            ->where(fn ($q) => $q->where('school_class_id', $classId)->orWhereNull('school_class_id'))
            // A class-specific sheet wins over the combined one.
            ->orderByRaw('school_class_id IS NULL')
            ->first();
    }

    /**
     * Printable HTML. $classId null renders every in-scope class as one document
     * — the notice-board sheet.
     */
    public function renderHtml(Exam $exam, ?int $classId): string
    {
        $classes = $classId
            ? SchoolClass::whereKey($classId)->orderedByLevel()->get()
            : $this->classesInScope($exam);

        $grids = $classes->map(fn (SchoolClass $c) => [
            'class' => $c,
            'rows'  => $this->rows($exam, (int) $c->id),
        ])->filter(fn ($g) => $g['rows']->isNotEmpty())->values();

        $publication = $this->publicationFor($exam, $classId);

        return view('school.exams.datesheet.print', [
            'exam'        => $exam,
            'grids'       => $grids,
            'school'      => $exam->school,
            'publication' => $publication,
            'notes'       => $publication->notes ?? null,
        ])->render();
    }

    /**
     * Render to PDF bytes: Browsershot first, DomPDF fallback — the same path
     * the timetable and marksheet exports take, so one broken Chrome install
     * degrades every PDF in the panel the same way instead of 500ing this one.
     */
    public function renderPdf(Exam $exam, ?int $classId): string
    {
        $html = $this->convertImagesToBase64($this->renderHtml($exam, $classId));

        try {
            return app(PdfRenderer::class)->pdf($html);
        } catch (\Throwable $e) {
            Log::warning('Datesheet Chrome render failed, falling back to DomPDF: ' . $e->getMessage());

            return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
        }
    }

    /**
     * Publish the datesheet for one scope ($classId null = combined sheet).
     *
     * Idempotent per scope: re-publishing updates the same row, bumps `revision`
     * and re-renders the PDF. Parents are notified only when $notify is true, so
     * fixing a typo does not message every parent in the school again.
     *
     * @return array{ok:bool, message:string, publication?:DatesheetPublication, notified?:int}
     */
    public function publish(
        Exam $exam,
        ?int $classId,
        ?string $notes,
        bool $notify,
        User $actor,
        bool $acknowledgeGaps = false
    ): array {
        $targets = $classId
            ? collect([$classId])
            : $this->classesInScope($exam)->pluck('id');

        if ($targets->isEmpty()) {
            return ['ok' => false, 'message' => 'Nothing has been scheduled for this exam yet.'];
        }

        // The guard. Every class covered by this sheet must be complete —
        // publishing a combined sheet where one class is half-done would put a
        // gap on the notice board.
        $blockers = [];
        $gaps = [];
        foreach ($targets as $target) {
            $check = $this->readiness($exam, (int) $target);
            $name = SchoolClass::find($target)?->name ?? "#{$target}";

            if (!$check['ready']) {
                foreach ($check['blockers'] as $problem) {
                    $blockers[] = "{$name}: {$problem}";
                }
            }

            foreach ($check['unscheduled'] as $subject) {
                $gaps[] = "{$name}: {$subject}";
            }
        }

        if (!empty($blockers)) {
            return [
                'ok' => false,
                'message' => 'Cannot publish — fix these first: ' . implode('; ', array_slice($blockers, 0, 6))
                    . (count($blockers) > 6 ? ' …and ' . (count($blockers) - 6) . ' more' : ''),
            ];
        }

        // Subjects with no paper are the "half-empty sheet" case. Allowed, but
        // only deliberately — a parent must never be handed a sheet that is
        // missing papers because nobody noticed.
        if (!empty($gaps) && !$acknowledgeGaps) {
            return [
                'ok' => false,
                'message' => 'These ' . terms('subject', lower: true) . ' have no paper on the sheet: '
                    . implode('; ', array_slice($gaps, 0, 6))
                    . (count($gaps) > 6 ? ' …and ' . (count($gaps) - 6) . ' more' : '')
                    . '. Schedule them, or tick "publish anyway" to confirm they are not being examined.',
            ];
        }

        $existing = DatesheetPublication::where('exam_id', $exam->id)
            ->where('school_class_id', $classId)
            ->first();

        $revision = $existing ? $existing->revision + 1 : 1;
        $pdfPath = $this->storePdf($exam, $classId, $revision, $existing?->pdf_path);

        $publication = DatesheetPublication::updateOrCreate(
            ['exam_id' => $exam->id, 'school_class_id' => $classId],
            [
                'published_at' => now(),
                'published_by' => $actor->id,
                'pdf_path'     => $pdfPath,
                'notes'        => $notes,
                'revision'     => $revision,
            ]
        );

        $notified = 0;
        if ($notify) {
            $notified = $this->notify($exam, $publication, $targets->all());
            $publication->forceFill(['notified_at' => now()])->save();
        }

        return [
            'ok' => true,
            'message' => $revision > 1
                ? "Datesheet re-published (revision {$revision})."
                : 'Datesheet published.',
            'publication' => $publication,
            'notified' => $notified,
        ];
    }

    /**
     * Withdraw a published datesheet: the row and its PDF both go, so a parent
     * who kept the link cannot keep reading a sheet the school has retracted.
     */
    public function withdraw(DatesheetPublication $publication): void
    {
        Media::delete($publication->pdf_path);
        $publication->delete();
    }

    /**
     * Render and store the PDF, replacing any previous revision's file.
     * A storage failure must not block the publish — the sheet is still
     * viewable and printable from the panel without a stored copy.
     */
    private function storePdf(Exam $exam, ?int $classId, int $revision, ?string $previousPath): ?string
    {
        try {
            $folder = 'datesheets';
            $name = sprintf(
                '%d/exam-%d-%s-r%d.pdf',
                $exam->school_id,
                $exam->id,
                $classId ? "class-{$classId}" : 'all',
                $revision
            );

            $path = $folder . '/' . $name;
            Storage::disk(Media::diskFor($folder))->put($path, $this->renderPdf($exam, $classId));

            if ($previousPath && $previousPath !== $path) {
                Media::delete($previousPath);
            }

            return $path;
        } catch (\Throwable $e) {
            Log::error('Datesheet PDF generation failed (exam ' . $exam->id . '): ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Notify the parents of every student on the roster of the covered classes.
     *
     * `$student->parent` is an ACCESSOR returning a User (the guardian's account,
     * falling back to the student's own) — it is not a relation, so never reach
     * for `->parent->user`, which is always null.
     */
    private function notify(Exam $exam, DatesheetPublication $publication, array $classIds): int
    {
        $sent = 0;

        try {
            $students = Student::onRoster($exam->academic_session_id)
                ->whereIn(Student::ENROLLMENT_ALIAS . '.school_class_id', $classIds)
                ->get();

            foreach ($students as $student) {
                $notifiable = $student->parent;

                if ($notifiable) {
                    $notifiable->notify(new ExamDatesheetPublishedNotification($exam, $publication, $student));
                    $sent++;
                }
            }
        } catch (\Throwable $e) {
            // A notification failure must never undo a publish.
            Log::error('[Datesheet] publish notification failed: ' . $e->getMessage());
        }

        return $sent;
    }
}
