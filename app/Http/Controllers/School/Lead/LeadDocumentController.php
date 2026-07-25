<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadDocument;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Upload + verify applicant documents against the checklist. Files are stored
 * in the private `admission_documents` prefix (signed URLs via Media).
 */
class LeadDocumentController extends Controller
{
    public function store(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'lead_document_requirement_id' => ['nullable', 'integer'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $path = Media::store($request->file('file'), 'admission_documents');

        LeadDocument::create([
            'admission_enquiry_id' => $lead->id,
            'lead_document_requirement_id' => $data['lead_document_requirement_id'] ?: null,
            'label' => $data['label'],
            'file_path' => $path,
            'uploaded_by' => auth()->id(),
            'status' => LeadDocument::STATUS_PENDING,
        ]);

        $this->log($lead, LeadActivity::TYPE_DOCUMENT, "Uploaded document: {$data['label']}");

        return back()->with('success', 'Document uploaded.');
    }

    public function verify(AdmissionEnquiry $lead, LeadDocument $document): RedirectResponse
    {
        abort_unless($document->admission_enquiry_id === $lead->id, 404);

        $document->update([
            'status' => LeadDocument::STATUS_VERIFIED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => null,
        ]);

        $this->log($lead, LeadActivity::TYPE_DOCUMENT, "Verified document: {$document->label}", 'Verified');

        return back()->with('success', 'Document verified.');
    }

    public function reject(Request $request, AdmissionEnquiry $lead, LeadDocument $document): RedirectResponse
    {
        abort_unless($document->admission_enquiry_id === $lead->id, 404);

        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:255']]);

        $document->update([
            'status' => LeadDocument::STATUS_REJECTED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        $this->log($lead, LeadActivity::TYPE_DOCUMENT, "Rejected document: {$document->label}", 'Rejected');

        return back()->with('success', 'Document rejected.');
    }

    public function destroy(AdmissionEnquiry $lead, LeadDocument $document): RedirectResponse
    {
        abort_unless($document->admission_enquiry_id === $lead->id, 404);

        Media::delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    private function log(AdmissionEnquiry $lead, string $type, string $subject, ?string $outcome = null): void
    {
        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'subject' => $subject,
            'outcome' => $outcome,
            'completed_at' => now(),
        ]);
    }
}
