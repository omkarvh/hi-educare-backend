<?php

namespace App\Jobs;

use App\Models\ImportTask;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentCategory;
use App\Models\AcademicSession;
use App\Models\StudentSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class ProcessStudentImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Seconds the job may run before the worker force-times-out it.
     * MUST stay below the queue connection's retry_after (set
     * REDIS_QUEUE_RETRY_AFTER / DB_QUEUE_RETRY_AFTER higher than this),
     * otherwise the queue re-dispatches the job mid-run and two workers
     * import the same rows concurrently.
     */
    public int $timeout = 1800;

    /**
     * Never auto-retry a partially-applied bulk import — a retry would
     * re-process rows and risk duplicates. One attempt, then fail cleanly.
     */
    public int $tries = 1;

    /**
     * Treat a timeout as a genuine failure so failed() runs and the
     * ImportTask is moved off "processing".
     */
    public bool $failOnTimeout = true;

    /** Cap the stored error list to keep the JSON column from bloating. */
    private const MAX_ERRORS = 200;

    protected $importTask;
    protected $defaultFeeGroupIds;

    /**
     * Create a new job instance.
     */
    public function __construct(ImportTask $importTask, array $defaultFeeGroupIds = [])
    {
        $this->importTask = $importTask;
        $this->defaultFeeGroupIds = $defaultFeeGroupIds;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // If a duplicate/retry fires after the task already finished, do nothing.
        $this->importTask->refresh();
        if (in_array($this->importTask->status, ['completed', 'completed_with_errors', 'failed'], true)) {
            return;
        }

        $this->importTask->update(['status' => 'processing']);

        if (!Storage::exists($this->importTask->file_path)) {
            $this->importTask->update([
                'status' => 'failed',
                'errors' => ['File not found at path: ' . $this->importTask->file_path]
            ]);
            return;
        }

        $filePath = Storage::path($this->importTask->file_path);

        $schoolId = $this->importTask->school_id;
        $school = School::find($schoolId);

        // Pre-load lookup maps with strictly tied class-to-section relationships
        $classes = SchoolClass::with('sections')->where('school_id', $schoolId)->get();
        $classSectionMap = []; // ['Class 1' => ['id' => 1, 'sections' => ['A' => 10, 'B' => 11]]]
        foreach ($classes as $cls) {
            $classSectionMap[$cls->name] = [
                'id' => $cls->id,
                'sections' => $cls->sections->pluck('id', 'name')->toArray()
            ];
        }
        $categoryMap = StudentCategory::where('school_id', $schoolId)->pluck('id', 'name');

        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();

        if (!$currentSession) {
            $this->importTask->update([
                'status' => 'failed',
                'errors' => ['No active academic session found.']
            ]);
            return;
        }

        $handle = fopen($filePath, 'r');
        $headerLine = fgetcsv($handle);

        // Remove UTF-8 BOM if present from the first header
        if ($headerLine && isset($headerLine[0])) {
            $headerLine[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine[0]);
        }

        $successCount = 0;
        $failedCount = 0;
        $processedCount = 0;
        $errors = [];

        // Define expected headers for validation mapping (associative order must match controller's TEMPLATE_HEADERS)
        $headers = [
            // === REQUIRED FIELDS ===
            'admission_no',
            'roll_no',
            'admission_date',
            'first_name',
            'gender',
            'date_of_birth',
            'class_name',
            'section_name',
            'middle_name',
            'last_name',

            // === PARENT / GUARDIAN ===
            'father_name',
            'father_middle_name',
            'father_phone',
            'father_occupation',
            'father_qualification',
            'father_annual_income',
            'father_aadhaar',
            'mother_name',
            'mother_middle_name',
            'mother_phone',
            'mother_occupation',
            'mother_qualification',
            'mother_aadhaar',
            'parent_email',

            // === STUDENT PERSONAL ===
            'student_phone',
            'student_email',
            'mother_tongue',
            'place_of_birth',
            'nationality',
            'blood_group',
            'religion',
            'caste',
            'sub_caste',
            'is_bpl',
            'is_rte',
            'national_id_number',
            'pen_number',
            'category_name',

            // === ADDRESS ===
            'current_address',
            'permanent_address',

            // === HEALTH & PHYSICAL ===
            'height',
            'weight',
            'medical_history',

            // === BANK ===
            'bank_name',
            'bank_account_no',
            'ifsc_code',

            // === MISCELLANEOUS ===
            'biometric_id',
            'emergency_contact_name',
            'emergency_contact_phone',
            'previous_school_details',
        ];

        while (($data = fgetcsv($handle)) !== false) {
            $processedCount++;

            // Trim all fields and ensure length matches
            $data = array_map('trim', $data);

            // Log row length for debugging alignment issues
            if (count($data) !== count($headers)) {
                Log::warning("Job {$this->importTask->id} - Row {$processedCount} column count mismatch. Expected " . count($headers) . ", found " . count($data));
            }

            // Normalize row length to header count: pad short rows with empty
            // strings and truncate long ones, so array_combine never throws on
            // a column-count mismatch (which would abort the whole import).
            $normalized = array_pad(array_slice($data, 0, count($headers)), count($headers), '');
            $row = array_combine($headers, $normalized);

            try {
                $isAlreadyEnrolled = false;

                DB::transaction(function () use ($row, $schoolId, $classSectionMap, $categoryMap, $currentSession, &$isAlreadyEnrolled, $processedCount) {
                    // 1. Validation
                    $validator = Validator::make($row, [
                        'admission_no' => 'required|string|max:50',
                        'roll_no'      => 'required|string|max:20',
                        'admission_date' => 'required|date',
                        'first_name'   => 'required|string|max:100',
                        'last_name'    => 'nullable|string|max:100',
                        'gender'       => 'required|in:Male,Female,Other',
                        'date_of_birth' => 'required|date',
                        'class_name'   => 'required|string',
                        'section_name' => 'required|string',
                        'father_name'  => 'required|string|max:100',
                        'father_phone' => 'required|string|max:20',
                    ]);

                    if ($validator->fails()) {
                        $errorMsg = implode(', ', $validator->errors()->all());
                        throw new \Exception($errorMsg);
                    }

                    // 2. Duplicate Check / Idempotency
                    $student = Student::where('school_id', $schoolId)->where('admission_no', $row['admission_no'])->first();

                    if ($student) {
                        // Check session enrollment
                        $sessionCount = StudentSession::where('student_id', $student->id)
                            ->where('academic_session_id', $currentSession->id)
                            ->count();

                        if ($sessionCount > 0) {
                            $isAlreadyEnrolled = true;
                            return;
                        }
                    } else {
                        // 3. Create Logic
                        $classData = $classSectionMap[$row['class_name']] ?? null;
                        
                        if (!$classData) {
                            throw new \Exception("Class '{$row['class_name']}' does not exist in the database.");
                        }

                        $classId = $classData['id'];
                        $sectionId = $classData['sections'][$row['section_name']] ?? null;

                        if (!$sectionId) {
                            throw new \Exception("Section '{$row['section_name']}' is not mapped to Class '{$row['class_name']}'. Please create this section for the class first.");
                        }

                        // Parent User
                        $cleanPhone = preg_replace('/[^0-9]/', '', $row['father_phone']);
                        $parentUsername = 'P' . $cleanPhone;
                        $parentPassword = !empty($cleanPhone) ? $cleanPhone : strtoupper(Str::random(6));

                        $parentUser = User::firstOrCreate(
                            ['email' => $parentUsername, 'school_id' => $schoolId],
                            [
                                'name' => $row['father_name'],
                                'password' => Hash::make($parentPassword),
                                'user_type' => 'parent'
                            ]
                        );

                        // Student User
                        $studentUsername = !empty($row['student_email']) ? $row['student_email'] : 'S' . $row['admission_no'];
                        if (User::where('email', $studentUsername)->exists()) {
                            throw new \Exception("User account '{$studentUsername}' already exists.");
                        }

                        $dob = Carbon::parse($row['date_of_birth'])->format('dmY');
                        $studentPassword = $row['admission_no'] . $dob;

                        $studentUser = User::create([
                            'school_id' => $schoolId,
                            'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                            'email' => $studentUsername,
                            'password' => Hash::make($studentPassword),
                            'user_type' => 'student'
                        ]);

                        // Convert Yes/No booleans
                        $isBpl = in_array(strtolower($row['is_bpl'] ?? ''), ['yes', '1', 'true']);
                        $isRte = in_array(strtolower($row['is_rte'] ?? ''), ['yes', '1', 'true']);

                        // Student Record
                        $student = Student::create([
                            'school_id'          => $schoolId,
                            'user_id'            => $studentUser->id,
                            'admission_no'       => $row['admission_no'],
                            'roll_no'            => $row['roll_no'],
                            'biometric_id'       => $row['biometric_id'] ?? null,
                            'admission_date'     => $row['admission_date'] ?? now(),
                            'first_name'         => $row['first_name'],
                            'middle_name'        => $row['middle_name'] ?? null,
                            'last_name'          => $row['last_name'] ?? '',
                            'gender'             => $row['gender'],
                            'date_of_birth'      => $row['date_of_birth'],
                            'place_of_birth'     => $row['place_of_birth'] ?? null,
                            'nationality'        => $row['nationality'] ?? null,
                            'mother_tongue'      => $row['mother_tongue'] ?? null,
                            'father_name'        => $row['father_name'],
                            'father_middle_name' => $row['father_middle_name'] ?? null,
                            'father_phone'       => $row['father_phone'],
                            'father_occupation'  => $row['father_occupation'] ?? null,
                            'father_qualification' => $row['father_qualification'] ?? null,
                            'father_annual_income' => $row['father_annual_income'] ?? null,
                            'father_aadhaar'     => $row['father_aadhaar'] ?? null,
                            'mother_name'        => $row['mother_name'] ?? null,
                            'mother_middle_name' => $row['mother_middle_name'] ?? null,
                            'mother_phone'       => $row['mother_phone'] ?? null,
                            'mother_occupation'  => $row['mother_occupation'] ?? null,
                            'mother_qualification' => $row['mother_qualification'] ?? null,
                            'mother_aadhaar'     => $row['mother_aadhaar'] ?? null,
                            'parent_email'       => $row['parent_email'] ?? null,
                            'student_phone'      => $row['student_phone'] ?? null,
                            'student_email'      => $row['student_email'] ?? null,
                            'blood_group'        => $row['blood_group'] ?? null,
                            'religion'           => $row['religion'] ?? null,
                            'caste'              => $row['caste'] ?? null,
                            'sub_caste'          => $row['sub_caste'] ?? null,
                            'is_bpl'             => $isBpl,
                            'is_rte'             => $isRte,
                            'national_id_number' => $row['national_id_number'] ?? null,
                            'pen_number'         => $row['pen_number'] ?? null,
                            'student_category_id' => !empty($row['category_name']) ? $categoryMap->get($row['category_name']) : null,
                            'current_address'    => $row['current_address'] ?? null,
                            'permanent_address'  => $row['permanent_address'] ?? null,
                            'height'             => $row['height'] ?? null,
                            'weight'             => $row['weight'] ?? null,
                            'medical_history'    => $row['medical_history'] ?? null,
                            'bank_name'          => $row['bank_name'] ?? null,
                            'bank_account_no'    => $row['bank_account_no'] ?? null,
                            'ifsc_code'          => $row['ifsc_code'] ?? null,
                            'emergency_contact_name' => $row['emergency_contact_name'] ?? null,
                            'emergency_contact_phone' => $row['emergency_contact_phone'] ?? null,
                            'previous_school_details' => $row['previous_school_details'] ?? null,
                            'guardian_email'     => $parentUsername,
                            'guardian_is'        => 'father',
                            'guardian_name'      => $row['father_name'],
                            'guardian_phone'     => $row['father_phone'],
                            'status'             => 'active',
                        ]);
                    }

                    // 4. Enrollment (Idempotent)
                    $classData = $classSectionMap[$row['class_name']] ?? null;
                    $classId = $classData['id'] ?? null;
                    $sectionId = isset($classData['sections'][$row['section_name']]) ? $classData['sections'][$row['section_name']] : null;

                    if ($classId && $sectionId) {
                        // Genuinely idempotent: re-importing an existing student updates
                        // their enrollment instead of creating a duplicate row.
                        StudentSession::updateOrCreate(
                            ['student_id' => $student->id, 'academic_session_id' => $currentSession->id],
                            [
                                'school_class_id' => $classId,
                                'section_id'      => $sectionId,
                                'status'          => 'active',
                            ]
                        );
                    }

                    // Default Fees
                    if (!empty($this->defaultFeeGroupIds)) {
                        foreach ($this->defaultFeeGroupIds as $feeGroupId) {
                            $feeGroup = \App\Models\FeeGroup::with('feeTypes')
                                ->where('school_id', $schoolId)
                                ->find($feeGroupId);

                            if (!$feeGroup) {
                                continue;
                            }

                            $totalGroupAmount = $feeGroup->feeTypes->sum('pivot.amount');

                            $studentFee = \App\Models\StudentFee::firstOrCreate(
                                ['student_id' => $student->id, 'fee_group_id' => $feeGroupId],
                                ['school_id' => $schoolId, 'total_amount' => $totalGroupAmount, 'due_amount' => $totalGroupAmount, 'status' => 'unpaid']
                            );

                            if ($studentFee->wasRecentlyCreated) {
                                foreach ($feeGroup->feeTypes as $feeType) {
                                    \App\Models\StudentFeeItem::create([
                                        // No authenticated user inside a queued job,
                                        // so BelongsToSchool cannot fill this in.
                                        'school_id'      => $schoolId,
                                        'student_fee_id' => $studentFee->id,
                                        'fee_type_id'    => $feeType->id,
                                        'due_date'       => $feeType->pivot->due_date,
                                        'amount'         => $feeType->pivot->amount,
                                        'due_amount'     => $feeType->pivot->amount,
                                        'status'         => 'unpaid',
                                    ]);
                                }
                            }
                        }
                    }
                });

                $successCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                if (count($errors) < self::MAX_ERRORS) {
                    $errors[] = "Row {$processedCount}: " . $e->getMessage();
                }
                // Only failures are logged (per-row success logging on 1000-row
                // files was both slow and noisy).
                Log::warning("Job {$this->importTask->id} - Row {$processedCount} failed", [
                    'error' => $e->getMessage(),
                ]);
            }

            // Heartbeat: flush progress every 25 rows. This advances the UI in
            // real time AND refreshes updated_at so the stuck-task reaper can
            // tell a healthy long-running import from a dead one.
            if ($processedCount % 25 === 0) {
                $this->importTask->update([
                    'processed_rows' => $processedCount,
                    'success_count'  => $successCount,
                    'failed_count'   => $failedCount,
                ]);
            }
        }

        fclose($handle);

        if (count($errors) >= self::MAX_ERRORS) {
            $errors[] = '... and more errors (log truncated at ' . self::MAX_ERRORS . ' entries).';
        }

        // Final Update
        $this->importTask->update([
            'status' => $failedCount > 0 ? 'completed_with_errors' : 'completed',
            'processed_rows' => $processedCount,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'errors' => $errors
        ]);
    }

    /**
     * Prevent the same import from being processed by two workers at once.
     * The queue's retry_after can make a long-running job visible again
     * before it finishes; this lock makes the second pickup a no-op instead
     * of importing every row a second time.
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('student-import-' . $this->importTask->id))
                ->dontRelease()
                ->expireAfter($this->timeout + 60),
        ];
    }

    /**
     * Called when the job times out, exhausts attempts, or crashes. Ensures a
     * dead job never leaves the task frozen on "processing" — the exact symptom
     * we were debugging.
     */
    public function failed(\Throwable $exception): void
    {
        $this->importTask->refresh();

        // Don't clobber a task that actually finished.
        if (in_array($this->importTask->status, ['completed', 'completed_with_errors'], true)) {
            return;
        }

        $errors = $this->importTask->errors ?? [];
        $errors[] = 'Import stopped before completion (worker timeout, memory limit, or crash): '
            . $exception->getMessage();

        $this->importTask->update([
            'status' => 'failed',
            'errors' => $errors,
        ]);

        Log::error("ProcessStudentImport #{$this->importTask->id} failed", [
            'error' => $exception->getMessage(),
            'file'  => $exception->getFile(),
            'line'  => $exception->getLine(),
        ]);
    }
}
