<?php

namespace Tests\Feature\Hr;

use App\Jobs\ProcessBulkStaffDocuments;
use App\Jobs\ProcessBulkStaffPhotos;
use App\Models\Department;
use App\Models\Designation;
use App\Models\ImportTask;
use App\Models\Staff;
use App\Models\StaffDocument;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use ZipArchive;

/**
 * Staff bulk CSV import, and the queued bulk photo / document ZIP jobs.
 */
class HrBulkStaffUploadTest extends HrTestCase
{
    public function test_csv_import_creates_user_and_staff(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);
        Department::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Academic']);

        $email = 'imp.' . uniqid() . '@example.test';
        $idCard = 'STF-IMP-' . strtoupper(uniqid());

        $csv = "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "{$idCard},Imported Person,{$email},teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01,12 Road,BIO-1\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => $email, 'school_id' => $this->school->id]);
        $this->assertDatabaseHas('staff', ['staff_id_card' => $idCard, 'school_id' => $this->school->id]);

        // The importer assigns the (case-insensitively) resolved role and mirrors it
        // onto user_type, so the two must agree and a role must be attached.
        $user = User::where('email', $email)->first();
        $this->assertSame('teacher', strtolower($user->user_type));
        $this->assertTrue($user->hasRole($user->user_type));
    }

    /**
     * Excel omits trailing empty fields when saving CSV, so a staff member with
     * no address and no biometric_id arrives with 10 columns instead of 12.
     * Those rows used to be dropped silently — the import reported success and
     * the staff member simply never appeared.
     */
    public function test_csv_import_accepts_rows_with_trailing_fields_omitted(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);
        Department::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Academic']);

        $email = 'short.' . uniqid() . '@example.test';
        $idCard = 'STF-SHORT-' . strtoupper(uniqid());

        $csv = "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        // Only 10 of 12 columns — address and biometric_id are cut off entirely.
        $csv .= "{$idCard},Short Row,{$email},teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => $email, 'school_id' => $this->school->id]);
        $this->assertDatabaseHas('staff', ['staff_id_card' => $idCard, 'school_id' => $this->school->id]);
    }

    /**
     * Blank lines (a trailing newline, or an empty row left in the sheet) are
     * normal and must not be reported as failures.
     */
    public function test_csv_import_ignores_blank_rows(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);
        Department::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Academic']);

        $email = 'blank.' . uniqid() . '@example.test';
        $idCard = 'STF-BLANK-' . strtoupper(uniqid());

        $csv = "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "{$idCard},Real Person,{$email},teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01,12 Road,BIO-9\n";
        $csv .= ",,,,,,,,,,,\n";
        $csv .= "\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('staff', ['staff_id_card' => $idCard, 'school_id' => $this->school->id]);
    }

    /**
     * A UTF-8 BOM is written by our own exportStaff(), so an exported file that
     * is edited and re-imported must still be readable.
     */
    public function test_csv_import_handles_utf8_bom_in_header(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);
        Department::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Academic']);

        $email = 'bom.' . uniqid() . '@example.test';
        $idCard = 'STF-BOM-' . strtoupper(uniqid());

        $csv = "\xEF\xBB\xBF" . "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "{$idCard},Bom Person,{$email},teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01,12 Road,BIO-3\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('staff', ['staff_id_card' => $idCard, 'school_id' => $this->school->id]);
    }

    /**
     * Reordered columns would be read into the wrong fields (email loaded as
     * name, and so on), so the file must be rejected outright.
     */
    public function test_csv_import_rejects_reordered_columns(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);

        $email = 'swap.' . uniqid() . '@example.test';

        // name and email are swapped relative to the template.
        $csv = "staff_id_card,email,name,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "STF-SWAP-1,{$email},Swapped Person,teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01,12 Road,BIO-4\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        // Nothing imported, and no user created under the mis-mapped name.
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertDatabaseMissing('staff', ['staff_id_card' => 'STF-SWAP-1']);
    }

    /**
     * The same email twice in one file must not attach a second staff profile to
     * the one user account.
     */
    public function test_csv_import_rejects_duplicate_email_within_file(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        Designation::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Senior Teacher']);
        Department::firstOrCreate(['school_id' => $this->school->id, 'name' => 'Academic']);

        $email = 'dupe.' . uniqid() . '@example.test';
        $idCardA = 'STF-DUPA-' . strtoupper(uniqid());
        $idCardB = 'STF-DUPB-' . strtoupper(uniqid());

        $csv = "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "{$idCardA},Person One,{$email},teacher,Senior Teacher,Academic,Male,9998887776,1990-01-01,2020-01-01,12 Road,BIO-5\n";
        $csv .= "{$idCardB},Person Two,{$email},teacher,Senior Teacher,Academic,Male,9998887777,1991-01-01,2021-01-01,13 Road,BIO-6\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file])
            ->assertRedirect();

        $user = User::where('email', $email)->firstOrFail();
        // Exactly one staff profile for that user — the second row is skipped.
        $this->assertSame(1, Staff::where('user_id', $user->id)->count());
        $this->assertDatabaseMissing('staff', ['staff_id_card' => $idCardB]);
    }

    public function test_csv_import_rejects_unknown_designation(): void
    {
        Role::firstOrCreate(['name' => 'Teacher', 'guard_name' => 'web']);
        $email = 'imp.' . uniqid() . '@example.test';

        $csv = "staff_id_card,name,email,role,designation,department,gender,phone,date_of_birth,date_of_joining,address,biometric_id\n";
        $csv .= "STF-BAD-1,Bad Row,{$email},teacher,Nonexistent Designation,,Male,9998887776,,,,\n";

        $file = UploadedFile::fake()->createWithContent('staff_import.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('school.staff.bulk-upload.store'), ['csv_file' => $file]);

        // The row is skipped, so no user/staff is created for it.
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_bulk_photo_job_attaches_photo_to_matching_staff(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');

        $staff = $this->makeStaff();

        $csv = "staff_id_card,photo_file_name\n{$staff->staff_id_card},photo.png\n";
        $zipBytes = $this->buildZip([
            'photo_mapping.csv' => $csv,
            'photo.png'         => "\x89PNG\r\n\x1a\n" . str_repeat('x', 256),
        ]);
        Storage::disk('local')->put('imports/photos.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_photo',
            'file_path'  => 'imports/photos.zip',
            'status'     => 'pending',
            'total_rows' => 1,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffPhotos($task))->handle();

        $task->refresh();
        $this->assertSame('completed', $task->status);
        $this->assertSame(1, $task->success_count);
        $this->assertSame(0, $task->failed_count);

        $staff->refresh();
        $this->assertNotNull($staff->photo);
        $this->assertTrue(Storage::disk('public')->exists($staff->photo));
    }

    public function test_bulk_photo_job_reports_unmatched_staff(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');

        $csv = "staff_id_card,photo_file_name\nSTF-DOES-NOT-EXIST,photo.png\n";
        $zipBytes = $this->buildZip([
            'photo_mapping.csv' => $csv,
            'photo.png'         => "\x89PNG\r\n\x1a\n" . str_repeat('x', 64),
        ]);
        Storage::disk('local')->put('imports/photos.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_photo',
            'file_path'  => 'imports/photos.zip',
            'status'     => 'pending',
            'total_rows' => 1,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffPhotos($task))->handle();

        $task->refresh();
        $this->assertSame('failed', $task->status);
        $this->assertSame(0, $task->success_count);
        $this->assertSame(1, $task->failed_count);
        $this->assertNotEmpty($task->errors);
    }

    public function test_bulk_document_job_creates_document_records(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        // staff_documents/ is a private prefix (config/media.php), so the job
        // writes through Media::diskFor() to media_private — faking only 'local'
        // would send the writes to the real storage/app/private directory.
        Storage::fake(Media::PRIVATE_DISK);

        $staff = $this->makeStaff();

        $csv = "staff_id_card,document_name,file_name\n";
        $csv .= "{$staff->staff_id_card},Offer Letter,offer.pdf\n";
        $csv .= "{$staff->staff_id_card},Aadhaar Card,aadhaar.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv' => $csv,
            'offer.pdf'            => "%PDF-1.4\n offer letter body",
            'aadhaar.pdf'          => "%PDF-1.4\n aadhaar body",
        ]);
        Storage::disk('local')->put('imports/docs.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_document',
            'file_path'  => 'imports/docs.zip',
            'status'     => 'pending',
            'total_rows' => 2,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffDocuments($task))->handle();

        $task->refresh();
        $this->assertSame('completed', $task->status);
        $this->assertSame(2, $task->success_count);

        $this->assertSame(2, StaffDocument::where('staff_id', $staff->id)->count());
        $doc = StaffDocument::where('staff_id', $staff->id)->where('name', 'Offer Letter')->first();
        $this->assertNotNull($doc);
        $this->assertTrue(Storage::disk(Media::PRIVATE_DISK)->exists($doc->file_path));

        // Each document keeps its own file — no overwrite between rows.
        $paths = StaffDocument::where('staff_id', $staff->id)->pluck('file_path');
        $this->assertCount(2, array_unique($paths->all()));
    }

    /**
     * The sample README tells admins to lay the ZIP out as one folder per staff
     * member, which makes identical basenames the norm. Each row must resolve to
     * its OWN folder — matching on basename alone silently attached the first
     * employee's ID document to everyone else.
     */
    public function test_bulk_document_job_matches_per_staff_folders(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $staffA = $this->makeStaff();
        $staffB = $this->makeStaff();

        $csv = "staff_id_card,document_name,file_name\n";
        $csv .= "{$staffA->staff_id_card},Aadhaar Card,{$staffA->staff_id_card}/aadhaar.pdf\n";
        $csv .= "{$staffB->staff_id_card},Aadhaar Card,{$staffB->staff_id_card}/aadhaar.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv'                        => $csv,
            "{$staffA->staff_id_card}/aadhaar.pdf"        => '%PDF-1.4 AAAA aadhaar of staff A',
            "{$staffB->staff_id_card}/aadhaar.pdf"        => '%PDF-1.4 BBBB aadhaar of staff B',
        ]);
        Storage::disk('local')->put('imports/docs.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_document',
            'file_path'  => 'imports/docs.zip',
            'status'     => 'pending',
            'total_rows' => 2,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffDocuments($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $docA = StaffDocument::where('staff_id', $staffA->id)->firstOrFail();
        $docB = StaffDocument::where('staff_id', $staffB->id)->firstOrFail();

        // Each staff member must get their OWN file, not a shared first match.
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
     * A bare filename shared by several files cannot be resolved safely, so the
     * row must fail loudly instead of silently attaching the wrong person's file.
     */
    public function test_bulk_document_job_rejects_ambiguous_file_name(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $staff = $this->makeStaff();

        // The CSV gives a bare "aadhaar.pdf" while two exist in the archive.
        $csv = "staff_id_card,document_name,file_name\n";
        $csv .= "{$staff->staff_id_card},Aadhaar Card,aadhaar.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv' => $csv,
            'STF-AAA/aadhaar.pdf'  => '%PDF-1.4 first',
            'STF-BBB/aadhaar.pdf'  => '%PDF-1.4 second',
        ]);
        Storage::disk('local')->put('imports/docs.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_document',
            'file_path'  => 'imports/docs.zip',
            'status'     => 'pending',
            'total_rows' => 1,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffDocuments($task))->handle();

        $task->refresh();
        $this->assertSame('failed', $task->status);
        $this->assertSame(0, StaffDocument::where('staff_id', $staff->id)->count());
        $this->assertStringContainsString('ambiguous', strtolower(implode(' ', $task->errors)));
    }

    /**
     * macOS adds __MACOSX/._name resource forks when zipping. They must not be
     * treated as real files, or every name looks duplicated and thus ambiguous.
     */
    public function test_bulk_document_job_ignores_macos_resource_forks(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake(Media::PRIVATE_DISK);

        $staff = $this->makeStaff();

        $csv = "staff_id_card,document_name,file_name\n";
        $csv .= "{$staff->staff_id_card},Offer Letter,offer.pdf\n";

        $zipBytes = $this->buildZip([
            'document_mapping.csv'      => $csv,
            'offer.pdf'                 => '%PDF-1.4 real offer letter',
            '__MACOSX/._offer.pdf'      => "\x00\x05\x16\x07 resource fork",
        ]);
        Storage::disk('local')->put('imports/docs.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_document',
            'file_path'  => 'imports/docs.zip',
            'status'     => 'pending',
            'total_rows' => 1,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffDocuments($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);
        $doc = StaffDocument::where('staff_id', $staff->id)->firstOrFail();
        $this->assertStringContainsString(
            'real offer letter',
            Storage::disk(Media::PRIVATE_DISK)->get($doc->file_path)
        );
    }

    /**
     * The same folder-per-staff layout applies to the photo import.
     */
    public function test_bulk_photo_job_matches_per_staff_folders(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        Storage::fake('public');

        $staffA = $this->makeStaff();
        $staffB = $this->makeStaff();

        $pngA = "\x89PNG\r\n\x1a\n" . str_repeat('A', 256);
        $pngB = "\x89PNG\r\n\x1a\n" . str_repeat('B', 256);

        $csv = "staff_id_card,photo_file_name\n";
        $csv .= "{$staffA->staff_id_card},{$staffA->staff_id_card}/photo.png\n";
        $csv .= "{$staffB->staff_id_card},{$staffB->staff_id_card}/photo.png\n";

        $zipBytes = $this->buildZip([
            'photo_mapping.csv'                    => $csv,
            "{$staffA->staff_id_card}/photo.png"   => $pngA,
            "{$staffB->staff_id_card}/photo.png"   => $pngB,
        ]);
        Storage::disk('local')->put('imports/photos.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_photo',
            'file_path'  => 'imports/photos.zip',
            'status'     => 'pending',
            'total_rows' => 2,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffPhotos($task))->handle();

        $this->assertSame('completed', $task->fresh()->status);

        $staffA->refresh();
        $staffB->refresh();
        $this->assertNotSame($staffA->photo, $staffB->photo);
        $this->assertSame($pngA, Storage::disk('public')->get($staffA->photo));
        $this->assertSame($pngB, Storage::disk('public')->get($staffB->photo));
    }

    public function test_bulk_document_job_fails_on_missing_mapping_csv(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');

        $zipBytes = $this->buildZip(['something.txt' => 'no mapping here']);
        Storage::disk('local')->put('imports/bad.zip', $zipBytes);

        $task = ImportTask::create([
            'school_id'  => $this->school->id,
            'type'       => 'staff_document',
            'file_path'  => 'imports/bad.zip',
            'status'     => 'pending',
            'total_rows' => 0,
            'created_by' => $this->admin->id,
        ]);

        (new ProcessBulkStaffDocuments($task))->handle();

        $this->assertSame('failed', $task->fresh()->status);
    }

    /**
     * Build an in-memory ZIP archive from [entryName => contents] and return its bytes.
     */
    private function buildZip(array $entries): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'hrzip_') . '.zip';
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
}
