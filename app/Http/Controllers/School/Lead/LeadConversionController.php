<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreStudentRequest;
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
use App\Services\Lead\LeadConversionPlanner;
use App\Services\Student\StudentAdmissionService;
use App\Support\Lead\ApplicationMapper;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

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
    public function review(AdmissionEnquiry $lead, LeadConversionPlanner $planner)
    {
        if ($guard = $this->guard($lead)) {
            return $guard;
        }

        $school = Auth::user()->school;
        $plan = $school->plan;
        $limitReached = $plan
            ? Student::where('status', 'active')->where('school_id', $school->id)->count() >= $plan->max_students
            : false;

        $classes = SchoolClass::orderedByLevel()->get();
        $categories = StudentCategory::all();
        $houses = StudentHouse::where('school_id', $school->id)->get();
        $feeGroups = FeeGroup::where('school_id', $school->id)->orderBy('name')->get();
        $customFields = CustomField::where('school_id', $school->id)
            ->where('belongs_to', 'student')
            ->get();

        // Everything that can be decided for the registrar — numbers, section,
        // the sibling parent account, what carries over.
        $conversion = $planner->for($school, $lead);

        // Flash the mapping as "old input" so the reused student _form partial
        // renders pre-filled without any edit-mode branch. Skip when we already
        // have old input (a validation-failure bounce-back), otherwise the lead
        // defaults would clobber the registrar's corrections.
        if (!session()->hasOldInput()) {
            // The application answers come first, then the planner's decisions
            // (numbers, section, parent_type) on top — those are about THIS
            // admission, not about the applicant, so they must win.
            $prefill = array_merge(
                ApplicationMapper::toAdmissionPayload($lead),
                $conversion['prefill']
            );

            $mappedCustom = $this->mapCustomFields($lead, $customFields);
            if (!empty($mappedCustom)) {
                $prefill['custom_fields'] = $mappedCustom;
            }

            session()->flashInput($prefill);
        }

        return view('school.lead.convert', compact(
            'lead', 'classes', 'categories', 'houses', 'feeGroups', 'customFields',
            'limitReached', 'plan', 'conversion'
        ));
    }

    /**
     * Create the student from the reviewed form, then link + advance the lead.
     */
    public function convert(StoreStudentRequest $request, AdmissionEnquiry $lead, StudentAdmissionService $admissions): RedirectResponse
    {
        if ($guard = $this->guard($lead)) {
            return $guard;
        }

        $school = Auth::user()->school;

        // Validation is StoreStudentRequest — the SAME rules the "Admit Student"
        // form runs, delegating uniqueness to AdmissionFieldChecker. This used to
        // be a hand-copied rule array, which had already drifted: it rejected the
        // sibling parent-email case the checker deliberately allows.
        try {
            $result = $admissions->admit($school, $request->all(), [
                // Enrol into the session the applicant applied for, when known.
                'academic_session_id' => $lead->academic_session_id ?: null,
                // Runs inside the admission transaction → the whole conversion is atomic.
                'within' => function (Student $student) use ($lead) {
                    $this->linkLeadToStudent($lead, $student);
                    $this->carryOverAdmissionFee($lead, $student);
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

        // The applicant's photo was already collected once (online form or the
        // counsellor's upload) and used to be silently dropped here, so every
        // converted student started with no picture. Only fill the gap — a photo
        // uploaded on the review form wins.
        if (empty($student->photo) && !empty($lead->photo)) {
            $copiedPhoto = Media::copy($lead->photo, 'student_photos');
            if ($copiedPhoto !== null) {
                $student->photo = $copiedPhoto;
                $student->save();
            }
        }

        // Carry verified documents into the student record (copy the bytes, don't
        // re-reference — the source lives under a private prefix, and sharing one
        // path would take the file out from under the lead on delete).
        $carried = 0;
        foreach ($lead->documents()->where('status', LeadDocument::STATUS_VERIFIED)->get() as $doc) {
            $newPath = Media::copy($doc->file_path, 'student_documents');
            if ($newPath === null) {
                Log::warning("Lead document {$doc->id} could not be copied on conversion (source missing).");
                continue;
            }
            StudentDocument::create([
                'student_id' => $student->id,
                'name' => $doc->label,
                'file_path' => $newPath,
            ]);
            $carried++;
        }

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => Auth::id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => "Converted to student · Adm. No. {$student->admission_no}",
            'outcome' => 'Enrolled',
            'completed_at' => now(),
            'meta' => ['student_id' => $student->id, 'documents_carried' => $carried],
        ]);
    }

    /**
     * Post an already-paid admission fee to the new student's ledger, when the
     * school opted in. Runs inside the admission transaction; a failure there is
     * logged rather than thrown, because the student already exists by then.
     */
    private function carryOverAdmissionFee(AdmissionEnquiry $lead, Student $student): void
    {
        $receipt = app(\App\Services\Lead\LeadAdmissionFeeCarryOver::class)->post($lead, $student);

        if (!$receipt) {
            return;
        }

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => Auth::id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => "Admission fee posted to the fee ledger · Receipt {$receipt->receipt_no}",
            'outcome' => 'Paid',
            'completed_at' => now(),
            'meta' => ['fee_deposit_id' => $receipt->id, 'amount' => $receipt->amount],
        ]);
    }

    /**
     * Block conversion only when there is nothing left to convert.
     *
     * The won-stage precondition used to live here too, which made the Convert
     * button invisible on every other stage and read as "there is no way to
     * admit this lead". Conversion IS the thing that wins the lead — it moves
     * the record to the won stage itself (see linkLeadToStudent) — so the stage
     * is an outcome, not an entry requirement.
     */
    private function guard(AdmissionEnquiry $lead): ?RedirectResponse
    {
        if ($lead->isConverted()) {
            return redirect()->route('school.leads.show', $lead->id)
                ->with('error', 'This lead has already been converted to a student.');
        }

        return null;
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
