<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadEntranceTest;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Entrance test scheduling + scoring, and a per-class merit list.
 */
class LeadEntranceController extends Controller
{
    public function save(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:150'],
            'max_marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'obtained_marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'result' => ['required', 'in:pending,pass,fail,waitlist'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $hasMarks = $data['obtained_marks'] !== null && $data['obtained_marks'] !== '';

        $test = LeadEntranceTest::updateOrCreate(
            ['admission_enquiry_id' => $lead->id],
            [
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'venue' => $data['venue'] ?? null,
                'max_marks' => $data['max_marks'] ?? null,
                'obtained_marks' => $data['obtained_marks'] ?? null,
                'result' => $data['result'],
                'remarks' => $data['remarks'] ?? null,
                'evaluated_by' => $hasMarks ? auth()->id() : null,
            ]
        );

        $summary = $hasMarks
            ? "Entrance test: {$test->obtained_marks}/{$test->max_marks} · " . ucfirst($test->result)
            : 'Entrance test scheduled';

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_ENTRANCE,
            'subject' => $summary,
            'outcome' => ucfirst($test->result),
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Entrance test saved.');
    }

    public function merit(Request $request)
    {
        $classId = $request->integer('class_id') ?: null;

        $classes = SchoolClass::orderedByLevel()->get();

        $query = LeadEntranceTest::query()
            ->with(['enquiry.schoolClass'])
            ->whereNotNull('obtained_marks')
            ->whereHas('enquiry')
            ->orderByDesc('obtained_marks');

        if ($classId) {
            $query->whereHas('enquiry', fn ($q) => $q->where('school_class_id', $classId));
        }

        $results = $query->get();

        return view('school.lead.merit', compact('classes', 'results', 'classId'));
    }
}
