<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\CustomField;
use App\Models\FeeGroup;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadDocument;
use App\Models\Lead\LeadPipelineStage;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Models\StudentDocument;
use App\Models\StudentHouse;
use App\Services\Student\StudentAdmissionService;
use App\Services\StudentNumberService;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The conversion bridge: turn a won lead into a real Student.
 *
 * This is deliberately the ONLY place a lead becomes a student. It reuses the
 * exact student-admission form (pre-filled from the lead) and the single
 * canonical StudentAdmissionService, then writes the enquiry↔student link,
 * advances the funnel, and carries verified documents into the student record.
 *
 * Guarded by `lead.convert` (isolated from `student.admission.create` because
 * it creates a real student, a parent login, an enrolment, and may post fees).
 *
 * @see \App\Services\Student\StudentAdmissionService
 */
class LeadConversionController extends Controller
{
    /**
     * Show the pre-filled student-admission form for a won lead. The registrar
     * completes the fields an enquiry never captures (roll no, section, DOB,
     * gender…) and confirms the suggested admission number.
     */
    public function review(AdmissionEnquiry $lead, StudentNumberService $numbers)
    {
        if ($guard = $this->guard($lead)) {
            return $guard;
        }

        $school = Auth::user()->school;
        $plan = $school->plan;
        $limitReached = $plan
            ? Student::where('status', 'active')->where('school_id', $school->id)->count() >= $plan->max_students
            : false;

        $classes = SchoolClass::all();
        $categories = StudentCategory::all();
        $houses = StudentHouse::where('school_id', $school->id)->get();
        $feeGroups = FeeGroup::where('school_id', $school->id)->orderBy('name')->get();
        $customFields = CustomField::where('school_id', $school->id)
            ->where('belongs_to', 'student')
            ->get();

        // Field mapping (enquiry → student). Flash it as "old input" so the reused
        // student _form partial renders pre-filled without any edit-mode branch.
        // Skip when we already have old input (a validation-failure bounce-back),
        // otherwise the lead defaults would clobber the registrar's corrections.
        if (!session()->hasOldInput()) {
            [$firstName, $lastName] = $this->splitName($lead->student_name);

            $prefill = array_filter([
                'admission_no'   => $numbers->generateAdmissionNo($school),
                'admission_date' => now()->toDateString(),
                'first_name'     => $firstName,
                'last_name'      => $lastName,
                'school_class_id' => $lead->school_class_id,
                'parent_type'    => 'new',
                'father_name'    => $lead->parent_name,
                'father_phone'   => $lead->phone,
                'parent_email'   => $lead->email,
                'guardian_is'    => 'father',
                'custom_fields'  => $this->mapCustomFields($lead, $customFields),
            ], fn ($v) => $v !== null && $v !== '' && $v !== []);

            session()->flashInput($prefill);
        }

        return view('school.lead.convert', compact(
            'lead', 'classes', 'categories', 'houses', 'feeGroups', 'customFields', 'limitReached', 'plan'
        ));
    }

    /**
     * Create the student from the reviewed form, then link + advance the lead.
     */
    public function convert(Request $request, AdmissionEnquiry $lead, StudentAdmissionService $admissions): RedirectResponse
    {
        if ($guard = $this->guard($lead)) {
            return $guard;
        }

        $school = Auth::user()->school;

        // Same rules the "Admit Student" form enforces (school-scoped uniqueness).
        $request->validate([
            'admission_no' => ['required', 'string', 'max:255', Rule::unique('students')->where('school_id', $school->id)],
            'roll_no' => 'required|string|max:255',
            'admission_date' => 'nullable|date',
            'biometric_id' => ['nullable', 'string', 'max:255', Rule::unique('students')->where('school_id', $school->id)],
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'student_email' => ['nullable', 'string', 'max:255', Rule::unique('users', 'email')],
            'gender' => 'required|string',
            'date_of_birth' => 'required|date',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
            'parent_type' => 'required|in:new,existing',
            'father_name' => 'required_if:parent_type,new|nullable|string|max:255',
            'father_phone' => 'required_if:parent_type,new|nullable|string|max:255',
            'existing_parent_id' => 'required_if:parent_type,existing|exists:users,id',
            'opening_due_balance' => 'nullable|numeric|min:0',
            'parent_email' => [
                'nullable', 'email', 'max:255',
                function ($attribute, $value, $fail) use ($request, $school) {
                    if ($request->parent_type === 'new' && $value) {
                        if (\App\Models\User::where('email', $value)->where('school_id', $school->id)->exists()) {
                            $fail('The parent email has already been taken. Please use "Link to Existing Parent" if this parent already exists.');
                        } elseif (\App\Models\User::where('email', $value)->exists()) {
                            $fail('This parent email is already registered on the platform. Please use a different email address.');
                        }
                    }
                },
            ],
        ], [
            'student_email.unique' => 'This student email/username is already used by another account. Please enter a different one.',
        ]);

        try {
            $result = $admissions->admit($school, $request->all(), [
                // Enrol into the session the applicant applied for, when known.
                'academic_session_id' => $lead->academic_session_id ?: null,
                // Runs inside the admission transaction → the whole conversion is atomic.
                'within' => function (Student $student) use ($lead) {
                    $this->linkLeadToStudent($lead, $student);
                },
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Lead conversion failed (DB): ' . $e->getMessage());
            $friendly = ($e->errorInfo[1] ?? null) === 1062
                ? 'Conversion failed: a login with this email/username already exists on the platform. Please provide a unique student/parent email and try again.'
                : 'Conversion failed due to a database error. Please try again or contact support.';
            return redirect()->back()->with('error', $friendly)->withInput();
        } catch (\Exception $e) {
            Log::error('Lead conversion failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Conversion Failed: ' . $e->getMessage())->withInput();
        }

        $student = $result['student'];
        $credentials = $result['credentials'];

        if (!empty($credentials)) {
            session()->flash('generated_credentials', $credentials);
            if ($school->whatsapp_enabled || $school->notificationSettings()->exists()) {
                try {
                    $student->notify(new \App\Notifications\LoginCredentialNotification($student, $credentials));
                } catch (\Exception $e) {
                    Log::error('Failed to send conversion credentials notification: ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('school.students.show', $student->id)
            ->with('success', "Lead converted — {$student->first_name} is now admitted (Adm. No. {$student->admission_no}).");
    }

    /**
     * Write-back + document carry-over + funnel advance. Runs inside the
     * admission transaction so nothing is half-committed.
     */
    private function linkLeadToStudent(AdmissionEnquiry $lead, Student $student): void
    {
        $lead->converted_student_id = $student->id;
        $lead->converted_at = now();

        // Make sure the lead sits on the terminal won stage.
        $wonStage = LeadPipelineStage::where('school_id', $lead->school_id)
            ->where('kind', LeadPipelineStage::KIND_WON)
            ->orderBy('sort_order')
            ->first();
        if ($wonStage) {
            $lead->pipeline_stage_id = $wonStage->id;
        }
        $lead->status = 'Admitted';
        $lead->save();

        // Carry verified documents into the student record (copy bytes, don't
        // re-reference — the source lives under a private prefix).
        foreach ($lead->documents()->where('status', LeadDocument::STATUS_VERIFIED)->get() as $doc) {
            $newPath = $this->copyDocument($doc->file_path);
            if ($newPath === null) {
                continue;
            }
            StudentDocument::create([
                'student_id' => $student->id,
                'name' => $doc->label,
                'file_path' => $newPath,
            ]);
        }

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => Auth::id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => "Converted to student · Adm. No. {$student->admission_no}",
            'outcome' => 'Enrolled',
            'completed_at' => now(),
            'meta' => ['student_id' => $student->id],
        ]);
    }

    /**
     * Copy a stored document to the student_documents prefix on the same disk.
     * Returns the new relative path, or null if the source is missing.
     */
    private function copyDocument(?string $sourcePath): ?string
    {
        if (empty($sourcePath)) {
            return null;
        }

        try {
            $srcDisk = Media::existingDiskName($sourcePath);
            if (!Storage::disk($srcDisk)->exists($sourcePath)) {
                return null;
            }
            $ext = pathinfo($sourcePath, PATHINFO_EXTENSION);
            $newPath = 'student_documents/' . Str::uuid() . ($ext ? '.' . $ext : '');
            Storage::disk(Media::diskFor('student_documents'))
                ->put($newPath, Storage::disk($srcDisk)->get($sourcePath));

            return $newPath;
        } catch (\Throwable $e) {
            Log::warning('Lead document copy failed on conversion: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Block conversion unless the lead is on a won stage and not already
     * converted. Returns a redirect to short-circuit, or null to proceed.
     */
    private function guard(AdmissionEnquiry $lead): ?RedirectResponse
    {
        if ($lead->isConverted()) {
            return redirect()->route('school.leads.show', $lead->id)
                ->with('error', 'This lead has already been converted to a student.');
        }

        $stage = $lead->pipelineStage;
        if (!$stage || $stage->kind !== LeadPipelineStage::KIND_WON) {
            return redirect()->route('school.leads.show', $lead->id)
                ->with('error', 'Move the lead to the enrolled (won) stage before converting it to a student.');
        }

        return null;
    }

    /** Split a full name into [first, rest]. */
    private function splitName(?string $full): array
    {
        $parts = preg_split('/\s+/', trim((string) $full), 2);
        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    /**
     * Best-effort map of the lead's captured custom_values (keyed by field name)
     * onto the student's CustomField ids, for pre-fill.
     */
    private function mapCustomFields(AdmissionEnquiry $lead, $customFields): array
    {
        $values = $lead->custom_values ?? [];
        if (empty($values) || !is_array($values)) {
            return [];
        }

        $normalized = [];
        foreach ($values as $key => $value) {
            $normalized[strtolower(trim((string) $key))] = $value;
        }

        $mapped = [];
        foreach ($customFields as $field) {
            $key = strtolower(trim((string) $field->name));
            if (array_key_exists($key, $normalized) && $normalized[$key] !== null && $normalized[$key] !== '') {
                $mapped[$field->id] = $normalized[$key];
            }
        }

        return $mapped;
    }
}
