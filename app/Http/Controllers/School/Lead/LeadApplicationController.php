<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadApplication;
use App\Services\Lead\LeadApplicationService;
use App\Support\Lead\ApplicationSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The admission application on a lead — captured progressively, one section at
 * a time, so a counsellor can record a date of birth from a phone call without
 * being handed a sixty-field form.
 *
 * Saves are deliberately PARTIAL and unvalidated-for-completeness: an admission
 * form's "required" fields are required to ADMIT, not to write down what the
 * parent just said. Readiness is reported (ApplicationMapper::readiness) rather
 * than enforced here; the gate is at conversion, where StoreStudentRequest runs.
 *
 * @see \App\Services\Lead\LeadApplicationService
 * @see backend-web/docs/lead-to-admission-capture-plan.md §5.1
 */
class LeadApplicationController extends Controller
{
    public function __construct(private readonly LeadApplicationService $applications)
    {
    }

    public function save(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $sections = ApplicationSchema::sections();
        $sectionKey = (string) $request->input('section');

        abort_unless(isset($sections[$sectionKey]), 404);

        $this->applications->save(
            $lead,
            (array) $request->input('data', []),
            // Only this section's fields, so two people working different
            // sections cannot wipe each other's answers.
            $sections[$sectionKey]['fields'],
            LeadApplication::VIA_STAFF,
            auth()->id(),
        );

        return back()->with('success', $sections[$sectionKey]['label'] . ' saved.');
    }

    /**
     * Send the parent a link to complete the application themselves — the whole
     * point of the layer: the family types their own details once, instead of a
     * counsellor transcribing them off a phone call.
     */
    public function requestDetails(AdmissionEnquiry $lead): RedirectResponse
    {
        if (!$lead->application_no) {
            return back()->with('error', 'This lead has no application number yet, so the self-service link cannot be used. Convert it or add one first.');
        }

        $to = $lead->phone ?: $lead->email;
        if (!$to) {
            return back()->with('error', 'This lead has no mobile number or email to send the link to.');
        }

        try {
            \Illuminate\Support\Facades\Notification::route('mail', $lead->email)
                ->route('sms', $lead->phone)
                ->route('whatsapp', $lead->phone)
                ->notify(new \App\Notifications\LeadApplicationRequestNotification($lead, $lead->school));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Application request notification failed: ' . $e->getMessage());

            return back()->with('error', 'The link could not be sent. Check the school notification settings, or copy the link and send it manually.');
        }

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => 'Application link sent to the parent',
            'outcome' => 'Requested',
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Application link sent to ' . $to . '.');
    }
}
