<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadApplication;
use App\Models\Lead\LeadDocument;
use App\Models\Lead\LeadDocumentRequirement;
use App\Models\School;
use App\Services\Lead\LeadApplicationService;
use App\Support\Lead\ApplicationMapper;
use App\Support\Lead\ApplicationSchema;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * The parent self-fill surface: /apply/{slug}/complete.
 *
 * An applicant finishes their own admission application — and uploads the
 * required documents — with no login, identified by their application number
 * plus the mobile number they applied with. That is the same pair the status
 * page already uses, and it is the point of the whole layer: the family types
 * their details once, rather than a counsellor transcribing them.
 *
 * SECURITY NOTES (this endpoint is unauthenticated and it WRITES):
 *  - Credentials are re-verified on every request, including the save. A lead id
 *    alone is never trusted, and the id is not even accepted as input.
 *  - The routes are throttled, because application_no + phone is a guessable
 *    pair given enough attempts.
 *  - Only fields the school exposes publicly are writable, so a parent can never
 *    set the school's own flags (RTE/BPL status, the login username, PEN).
 *  - A converted lead is read-only: once the child is a student, the record of
 *    what was submitted must stop moving.
 *
 * @see \App\Support\Lead\ApplicationSchema::surfaceSections()
 */
class ApplicationCompletionController extends Controller
{
    public function __construct(private readonly LeadApplicationService $applications)
    {
    }

    /** The lookup form. */
    public function form(string $slug)
    {
        return view('public.admission_complete', [
            'school' => $this->school($slug),
            'enquiry' => null,
            'sections' => [],
            'values' => [],
            'requirements' => collect(),
            'readiness' => null,
        ]);
    }

    /** Verify the applicant, then render their application. */
    public function open(Request $request, string $slug)
    {
        $school = $this->school($slug);

        $data = $request->validate([
            'application_no' => 'required|string|max:50',
            'phone' => 'required|string|max:20',
        ]);

        $enquiry = $this->find($school, $data['application_no'], $data['phone']);

        if (!$enquiry) {
            return back()
                ->with('error', 'No application found for that number and mobile number. Please check and try again.')
                ->withInput();
        }

        return $this->render($school, $enquiry);
    }

    /** Store the applicant's answers + any uploaded documents. */
    public function save(Request $request, string $slug)
    {
        $school = $this->school($slug);

        $credentials = $request->validate([
            'application_no' => 'required|string|max:50',
            'phone' => 'required|string|max:20',
        ]);

        // Re-verified on the write, never carried in a session or a hidden id.
        $enquiry = $this->find($school, $credentials['application_no'], $credentials['phone']);

        if (!$enquiry) {
            return redirect()->route('public.admission.complete', $school->slug)
                ->with('error', 'Your session could not be verified. Please look up your application again.');
        }

        if ($enquiry->converted_student_id) {
            // now(), not with(): the page reads session('error'), and View::with()
            // would quietly set a view variable nothing renders.
            session()->now('error', 'This application has already been admitted and can no longer be edited.');

            return $this->render($school, $enquiry);
        }

        $sections = ApplicationSchema::surfaceSections($school->id);
        $allowed = [];
        foreach ($sections as $section) {
            $allowed += $section['fields'];
        }

        // The declaration is a separate, deliberate act — it is only validated
        // when the applicant is actually declaring. Requiring it on every
        // partial save would make it a click-through, which is the opposite of
        // what a declaration is for.
        $declaring = $request->boolean('declare');

        $rules = $this->rulesFor($allowed);
        if ($declaring) {
            $rules['declaration_accepted'] = 'accepted';
            $rules['declaration_name'] = 'required|string|max:255';
        }

        $request->validate($rules, [
            'declaration_accepted.accepted' => 'Please tick the declaration to submit your application.',
            'declaration_name.required' => 'Please type your full name to sign the declaration.',
        ], $this->attributeNames($allowed));

        $application = $this->applications->save(
            $enquiry,
            (array) $request->input('data', []),
            $allowed,
            LeadApplication::VIA_PARENT_LINK,
            null,
        );

        if ($declaring) {
            // Who declared, when, and from where — the three things that make a
            // typed signature worth anything after the fact.
            $application->data = array_merge($application->data ?? [], [
                'declaration_name' => trim((string) $request->input('declaration_name')),
                'declaration_ip' => $request->ip(),
            ]);
            $application->declaration_accepted_at = now();
            $application->save();
        }

        $uploaded = $this->storeDocuments($request, $enquiry);

        \App\Models\Lead\LeadActivity::create([
            'school_id' => $enquiry->school_id,
            'admission_enquiry_id' => $enquiry->id,
            'user_id' => null,
            'type' => \App\Models\Lead\LeadActivity::TYPE_SYSTEM,
            'subject' => ($declaring ? 'Application declared and submitted by the applicant' : 'Application details submitted by the applicant')
                . ($uploaded ? " (+{$uploaded} document(s))" : ''),
            'completed_at' => now(),
        ]);

        return redirect()->route('public.admission.complete', $school->slug)
            ->with('submitted', true)
            ->with('success', $declaring
                ? 'Thank you — your application has been submitted to the school.'
                : 'Thank you — your details have been sent to the school.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function render(School $school, AdmissionEnquiry $enquiry)
    {
        $enquiry->load('application', 'documents', 'schoolClass', 'pipelineStage');

        $requirements = LeadDocumentRequirement::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where(function ($q) use ($enquiry) {
                $q->whereNull('school_class_id');
                if ($enquiry->school_class_id) {
                    $q->orWhere('school_class_id', $enquiry->school_class_id);
                }
            })
            ->orderBy('sort_order')
            ->get();

        return view('public.admission_complete', [
            'school' => $school,
            'enquiry' => $enquiry,
            'sections' => ApplicationSchema::surfaceSections($school->id),
            'values' => ApplicationMapper::effective($enquiry),
            'requirements' => $requirements,
            'readiness' => ApplicationMapper::readiness($enquiry),
        ]);
    }

    /**
     * Validation for the parent's answers. Loose on purpose — the aim is a
     * usable form, not a gate; admission-grade validation happens once, at
     * conversion, through StoreStudentRequest.
     */
    private function rulesFor(array $allowed): array
    {
        $rules = [];

        foreach ($allowed as $key => $field) {
            $rule = ($field['required_public'] ?? false) ? ['required'] : ['nullable'];

            $rule[] = match ($field['type']) {
                'date' => 'date',
                'email' => 'email',
                'number' => 'numeric',
                'textarea' => 'string',
                default => 'string',
            };

            if (!in_array($field['type'], ['textarea', 'checkbox'], true)) {
                $rule[] = 'max:255';
            }
            if ($field['type'] === 'textarea') {
                $rule[] = 'max:5000';
            }

            $rules["data.{$key}"] = $rule;
        }

        // Documents are optional here; the checklist tells the parent what is
        // still outstanding rather than blocking the whole submission on it.
        $rules['documents.*'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240';

        return $rules;
    }

    /** "data.date_of_birth" reads badly in an error message. */
    private function attributeNames(array $allowed): array
    {
        $names = [];
        foreach ($allowed as $key => $field) {
            $names["data.{$key}"] = strtolower($field['label']);
        }

        return $names;
    }

    /**
     * Store uploads against their requirement. Files land in the private
     * `admission_documents` prefix (PII → signed URLs only) and always arrive
     * as `pending`; only the school can verify them.
     */
    private function storeDocuments(Request $request, AdmissionEnquiry $enquiry): int
    {
        $files = $request->file('documents', []);
        if (!is_array($files) || $files === []) {
            return 0;
        }

        $requirements = LeadDocumentRequirement::withoutGlobalScopes()
            ->where('school_id', $enquiry->school_id)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $stored = 0;

        foreach ($files as $requirementId => $file) {
            $requirement = $requirements->get((int) $requirementId);
            if (!$requirement || !$file) {
                continue;
            }

            try {
                $path = Media::store($file, 'admission_documents');
            } catch (\Throwable $e) {
                Log::error('Applicant document upload failed: ' . $e->getMessage());
                continue;
            }

            // Re-uploading replaces the previous attempt for that requirement —
            // a rejected document is meant to be corrected, not accumulated.
            $existing = LeadDocument::withoutGlobalScopes()
                ->where('admission_enquiry_id', $enquiry->id)
                ->where('lead_document_requirement_id', $requirement->id)
                ->first();

            if ($existing) {
                Media::delete($existing->file_path);
                $existing->fill([
                    'file_path' => $path,
                    'label' => $requirement->name,
                    'status' => LeadDocument::STATUS_PENDING,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                ])->save();
            } else {
                LeadDocument::create([
                    'school_id' => $enquiry->school_id,
                    'admission_enquiry_id' => $enquiry->id,
                    'lead_document_requirement_id' => $requirement->id,
                    'label' => $requirement->name,
                    'file_path' => $path,
                    'status' => LeadDocument::STATUS_PENDING,
                ]);
            }

            $stored++;
        }

        return $stored;
    }

    private function school(string $slug): School
    {
        return School::where('slug', $slug)->where('status', 'active')->firstOrFail();
    }

    /**
     * The applicant behind an application number + mobile number. Global scopes
     * are off because there is no authenticated user, so the school_id filter
     * here is the only tenancy guard — it must never be dropped.
     */
    private function find(School $school, string $applicationNo, string $phone): ?AdmissionEnquiry
    {
        return AdmissionEnquiry::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('application_no', trim($applicationNo))
            ->where('phone', trim($phone))
            ->first();
    }
}
