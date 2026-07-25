<?php

namespace Tests\Feature\Student;

use App\Jobs\ProcessBulkStudentDocuments;
use App\Jobs\ProcessBulkStudentPhotos;
use App\Models\ImportTask;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Support\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * Bulk student photo / document ZIP imports.
 *
 * The archives are commonly laid out as one folder per student, which makes
 * identical file names the norm (`ADM-001/aadhaar.pdf`, `ADM-002/aadhaar.pdf`).
 * Lookup used to match on basename alone and keep the first hit, so every row
 * resolved to the SAME file — one child's birth certificate or photo attached
 * to the whole class, reported as a full success. These tests pin the
 * path-aware behaviour that replaced it.
 *
 * Runs on the dev MySQL (`backend-webx`) inside a rolled-back transaction.
 */
class StudentBulkUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name'      => 'Bulk Tester',
                'email'     => 'bulk_' . uniqid() . '@example.com',
                'password'  => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'ADM' . strtoupper(uniqid()),
            'roll_no'       => (string) random_int(10000, 99999),
            'first_name'    => 'Bulk',
            'last_name'     => 'Student',
            'gender'        => 'male',
            'date_of_birth' => '2015-01-01',
            'father_name'   => 'F',
            'father_phone'  => '9999999999',
            'status'        => 'active',
        ]);
    }

    private function makeTask(string $type, string $path, int $rows): ImportTask
    {
        return ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => $type,
            'file_path'  => $path,
            'status'     => 'pending',
            'total_rows' => $rows,
            'created_by' => $this->user->id,
        ]);
    }

    /** Build an in-memory ZIP from [entryName => contents] and return its bytes. */
    private function buildZip(array $entries): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'stuzip_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    /**
     * Each student must receive the document from THEIR OWN folder.
     */
    public function test_document_job_matches_per_student_folders(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        // student_documents/ is a private prefix (config/media.php), so writes
        // go through Media::diskFor() to media_private, not 'local'.
        Storage::fake(Media::PRIVATE_DISK);

        $studentA = $this->makeStudent();
        $studentB = $this->makeStudent();

        $csv = "admission_no,document_name,file_name\n";
        $csv .= "{$studentA->admission_no},Birth Certificate,{$studentA->admission_no}/birth.pdf\n";
        $csv .= "{$studentB->admission_no},Birth Certificate,{$studentB->admission_no}/birth.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv'                    => $csv,
            "{$studentA->admission_no}/birth.pdf"     => '%PDF-1.4 AAAA birth cert of student A',
            "{$studentB->admission_no}/birth.pdf"     => '%PDF-1.4 BBBB birth cert of student B',
        ]);
        Storage::disk('local')->put('imports/student_docs.zip', $zipBytes);

        $task = $this->makeTask('student_document', 'imports/student_docs.zip', 2);
        (new ProcessBulkStudentDocuments($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $docA = StudentDocument::where('student_id', $studentA->id)->firstOrFail();
        $docB = StudentDocument::where('student_id', $studentB->id)->firstOrFail();

        $this->assertNotSame($docA->file_path, $docB->file_path);
        $this->assertStringContainsString(
            'AAAA',
            Storage::disk(Media::PRIVATE_DISK)->get($docA->file_path)
        );
        $this->assertStringContainsString(
            'BBBB',
            Storage::disk(Media::PRIVATE_DISK)->get($docB->file_path)
        );
    }

    /**
     * A bare name shared by several files must fail the row, never silently
     * attach another child's document.
     */
    public function test_document_job_rejects_ambiguous_file_name(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $student = $this->makeStudent();

        $csv = "admission_no,document_name,file_name\n";
        $csv .= "{$student->admission_no},Birth Certificate,birth.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv' => $csv,
            'ADM-AAA/birth.pdf'    => '%PDF-1.4 first',
            'ADM-BBB/birth.pdf'    => '%PDF-1.4 second',
        ]);
        Storage::disk('local')->put('imports/student_docs.zip', $zipBytes);

        $task = $this->makeTask('student_document', 'imports/student_docs.zip', 1);
        (new ProcessBulkStudentDocuments($task))->handle();

        $task->refresh();
        $this->assertSame('failed', $task->status);
        $this->assertSame(0, StudentDocument::where('student_id', $student->id)->count());
        $this->assertStringContainsString('ambiguous', strtolower(implode(' ', $task->errors)));
    }

    /**
     * macOS resource forks must not make every name look duplicated.
     */
    public function test_document_job_ignores_macos_resource_forks(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $student = $this->makeStudent();

        $csv = "admission_no,document_name,file_name\n";
        $csv .= "{$student->admission_no},Birth Certificate,birth.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv' => $csv,
            'birth.pdf'            => '%PDF-1.4 real birth certificate',
            '__MACOSX/._birth.pdf' => "\x00\x05\x16\x07 resource fork",
        ]);
        Storage::disk('local')->put('imports/student_docs.zip', $zipBytes);

        $task = $this->makeTask('student_document', 'imports/student_docs.zip', 1);
        (new ProcessBulkStudentDocuments($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);
        $doc = StudentDocument::where('student_id', $student->id)->firstOrFail();
        $this->assertStringContainsString(
            'real birth certificate',
            Storage::disk(Media::PRIVATE_DISK)->get($doc->file_path)
        );
    }

    /**
     * Two documents for ONE student must not overwrite each other, even though a
     * bulk run writes them inside the same second.
     */
    public function test_document_job_keeps_separate_files_for_one_student(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $student = $this->makeStudent();

        $csv = "admission_no,document_name,file_name\n";
        $csv .= "{$student->admission_no},Birth Certificate,birth.pdf\n";
        $csv .= "{$student->admission_no},Transfer Certificate,transfer.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv' => $csv,
            'birth.pdf'            => '%PDF-1.4 birth',
            'transfer.pdf'         => '%PDF-1.4 transfer',
        ]);
        Storage::disk('local')->put('imports/student_docs.zip', $zipBytes);

        $task = $this->makeTask('student_document', 'imports/student_docs.zip', 2);
        (new ProcessBulkStudentDocuments($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $paths = StudentDocument::where('student_id', $student->id)->pluck('file_path')->all();
        $this->assertCount(2, $paths);
        $this->assertCount(2, array_unique($paths));
    }

    /**
     * The same folder-per-student layout applies to photos.
     */
    public function test_photo_job_matches_per_student_folders(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');

        $studentA = $this->makeStudent();
        $studentB = $this->makeStudent();

        $pngA = "\x89PNG\r\n\x1a\n" . str_repeat('A', 256);
        $pngB = "\x89PNG\r\n\x1a\n" . str_repeat('B', 256);

        $csv = "admission_no,photo_file_name\n";
        $csv .= "{$studentA->admission_no},{$studentA->admission_no}/photo.png\n";
        $csv .= "{$studentB->admission_no},{$studentB->admission_no}/photo.png\n";

        $zipBytes = $this->buildZip([
            'photo_mapping.csv'                      => $csv,
            "{$studentA->admission_no}/photo.png"    => $pngA,
            "{$studentB->admission_no}/photo.png"    => $pngB,
        ]);
        Storage::disk('local')->put('imports/student_photos.zip', $zipBytes);

        $task = $this->makeTask('student_photo', 'imports/student_photos.zip', 2);
        (new ProcessBulkStudentPhotos($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $studentA->refresh();
        $studentB->refresh();
        $this->assertNotSame($studentA->photo, $studentB->photo);
        $this->assertSame($pngA, Storage::disk('public')->get($studentA->photo));
        $this->assertSame($pngB, Storage::disk('public')->get($studentB->photo));
    }

    /**
     * Admission numbers often contain a slash ("2024/001"). That must not leak
     * into the storage path and create stray nested folders.
     */
    public function test_photo_job_handles_admission_numbers_containing_slashes(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');

        $student = $this->makeStudent();
        $student->update(['admission_no' => '2024/' . random_int(1000, 9999)]);

        $png = "\x89PNG\r\n\x1a\n" . str_repeat('x', 128);

        $csv = "admission_no,photo_file_name\n{$student->admission_no},photo.png\n";
        $zipBytes = $this->buildZip([
            'photo_mapping.csv' => $csv,
            'photo.png'         => $png,
        ]);
        Storage::disk('local')->put('imports/student_photos.zip', $zipBytes);

        $task = $this->makeTask('student_photo', 'imports/student_photos.zip', 1);
        (new ProcessBulkStudentPhotos($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $student->refresh();
        $this->assertNotNull($student->photo);
        // Exactly one folder deep: "student_photos/<file>".
        $this->assertSame(2, count(explode('/', $student->photo)));
        $this->assertSame($png, Storage::disk('public')->get($student->photo));
    }
}
