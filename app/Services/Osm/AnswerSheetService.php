<?php

declare(strict_types=1);

namespace App\Services\Osm;

use App\Models\OsmAnswerSheet;
use App\Models\OsmAnswerSheetPage;
use App\Models\OsmSession;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles answer-sheet ingestion for OSM.
 *
 * Design choices (see docs/osm_plan.md §6–7):
 *  - Files are stored on the PRIVATE `local` disk (storage/app/osm/...), never
 *    the public disk — they are sensitive student scripts and may be anonymous.
 *  - PDFs are NOT rasterized server-side (no Imagick on the host). We only read
 *    the page count with FPDI and create logical page rows; the browser renders
 *    the actual pages. Single-image uploads get one image-backed page row.
 */
class AnswerSheetService
{
    /** Private disk used for all OSM uploads. */
    public const DISK = 'local';

    /**
     * Ingest one uploaded file as a student's answer sheet (idempotent per
     * session+student via the unique key). Returns [sheet, created(bool)].
     */
    public function createSheet(OsmSession $session, UploadedFile $file, Student $student): array
    {
        $existing = OsmAnswerSheet::where('osm_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        $dir = "osm/{$session->school_id}/{$session->id}";
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $filename = Str::uuid()->toString() . '.' . $ext;

        $path = $file->storeAs($dir, $filename, self::DISK);
        $mime = $file->getMimeType() ?: ($ext === 'pdf' ? 'application/pdf' : 'image/' . $ext);

        $isPdf = $mime === 'application/pdf' || $ext === 'pdf';
        $absolute = Storage::disk(self::DISK)->path($path);
        $pageCount = $isPdf ? $this->countPdfPages($absolute) : 1;

        return DB::transaction(function () use ($session, $student, $existing, $path, $mime, $isPdf, $pageCount) {
            $created = false;

            if ($existing) {
                // Replace the previous file (re-scan flow) and reset evaluation state.
                if ($existing->file_path) {
                    Storage::disk(self::DISK)->delete($existing->file_path);
                }
                $existing->pages()->delete();
                $sheet = $existing;
            } else {
                $sheet = new OsmAnswerSheet();
                $sheet->osm_session_id = $session->id;
                $sheet->student_id = $student->id;
                $sheet->code = $this->generateCode($session);
                $created = true;
            }

            $sheet->school_id = $session->school_id;
            $sheet->academic_session_id = $session->academic_session_id;
            $sheet->page_count = $pageCount;
            $sheet->file_path = $path;
            $sheet->file_mime = $mime;
            $sheet->status = $sheet->assigned_evaluator_id ? 'assigned' : 'pending';
            $sheet->save();

            $now = now();
            $rows = [];
            for ($p = 1; $p <= max(1, $pageCount); $p++) {
                $rows[] = [
                    'school_id'           => $session->school_id,
                    'osm_answer_sheet_id' => $sheet->id,
                    'page_number'         => $p,
                    'source_type'         => $isPdf ? 'pdf_page' : 'image',
                    'image_path'          => $isPdf ? null : $path,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
            OsmAnswerSheetPage::insert($rows);

            return [$sheet, $created];
        });
    }

    /**
     * Bulk ingest: parallel arrays of files and student ids (from the upload form).
     *
     * The two arrays are index-aligned by the upload form (files[] and the
     * student_ids[] selects are emitted in the same order). Every file is
     * accounted for: a file with no/blank/duplicate/invalid student is reported
     * as a skip rather than silently dropped, and students must actually be
     * enrolled in this session's class/section.
     *
     * Returns: ['created'=>int, 'replaced'=>int, 'skipped'=>int, 'errors'=>string[]].
     */
    public function bulkUpload(OsmSession $session, array $files, array $studentIds): array
    {
        $result = ['created' => 0, 'replaced' => 0, 'skipped' => 0, 'errors' => []];

        // Students legitimately enrolled in this session's roster.
        $enrolled = $this->enrolledStudentIds($session);
        $seen = [];

        foreach (array_values($files) as $i => $file) {
            $row = $i + 1;
            $studentId = (int) ($studentIds[$i] ?? 0);

            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue; // empty slot — nothing was uploaded here.
            }
            $fname = $file->getClientOriginalName();

            if (!$studentId) {
                $result['skipped']++;
                $result['errors'][] = "“{$fname}”: no student selected — skipped.";
                continue;
            }
            if (isset($seen[$studentId])) {
                $result['skipped']++;
                $result['errors'][] = "“{$fname}”: student already used in this batch — skipped.";
                continue;
            }
            if ($enrolled !== null && !$enrolled->has($studentId)) {
                $result['skipped']++;
                $result['errors'][] = "“{$fname}”: that student is not in this session's class/section — skipped.";
                continue;
            }

            // Tenant-scoped student lookup (BelongsToSchool global scope applies).
            $student = Student::find($studentId);
            if (!$student) {
                $result['skipped']++;
                $result['errors'][] = "“{$fname}”: student not found in this school — skipped.";
                continue;
            }

            try {
                [, $created] = $this->createSheet($session, $file, $student);
                $created ? $result['created']++ : $result['replaced']++;
                $seen[$studentId] = true;
            } catch (\Throwable $e) {
                report($e);
                $result['skipped']++;
                $result['errors'][] = "“{$fname}”: " . $e->getMessage();
            }
        }

        // Flip the session out of draft once it has scripts to work on.
        if (($result['created'] > 0 || $result['replaced'] > 0) && $session->status === 'draft') {
            $session->update(['status' => 'ready']);
        }

        return $result;
    }

    /**
     * Student ids enrolled in this session's class/section for its academic
     * session. Returns null when the session has no class set (no roster to
     * enforce) so callers can skip the check.
     */
    private function enrolledStudentIds(OsmSession $session): ?\Illuminate\Support\Collection
    {
        if (!$session->school_class_id) {
            return null;
        }

        return \App\Models\StudentSession::query()
            ->when($session->academic_session_id, fn ($q) => $q->where('academic_session_id', $session->academic_session_id))
            ->where('school_class_id', $session->school_class_id)
            ->when($session->section_id, fn ($q) => $q->where('section_id', $session->section_id))
            ->pluck('student_id')
            ->flip();
    }

    /**
     * Count pages of a PDF without rasterizing, using FPDI's parser.
     * Falls back to 1 page on any parse error (e.g. encrypted PDFs).
     */
    public function countPdfPages(string $absolutePath): int
    {
        try {
            $fpdi = new \setasign\Fpdi\Fpdi();
            $count = $fpdi->setSourceFile($absolutePath);

            return max(1, (int) $count);
        } catch (\Throwable $e) {
            report($e);

            return 1;
        }
    }

    /**
     * Unique per-session anonymous code. Stable, short, non-sequential so it
     * doesn't leak ordering. Uniqueness is also guarded by the DB unique key.
     */
    public function generateCode(OsmSession $session): string
    {
        do {
            $code = strtoupper(Str::random(8));
            $exists = OsmAnswerSheet::where('osm_session_id', $session->id)
                ->where('code', $code)
                ->exists();
        } while ($exists);

        return $code;
    }
}
