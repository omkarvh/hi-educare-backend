<?php

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\EnquiryFollowUp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class AdmissionEnquiryController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;
    use \App\Http\Controllers\Concerns\CapturesLeads;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = AdmissionEnquiry::with('assignedStaff.user')->latest()->select('admission_enquiries.*');

            if ($window = $this->sessionWindow($request)) {
                $data->whereBetween('enquiry_date', $window);
            }

            return DataTables::of($data)
                ->addIndexColumn()
                // 1. FIX DATE FORMAT
                ->editColumn('enquiry_date', function ($row) {
                    return $row->enquiry_date ? Carbon::parse($row->enquiry_date)->format('d M, Y') : '';
                })
                ->editColumn('follow_up_date', function ($row) {
                    return $row->follow_up_date ? Carbon::parse($row->follow_up_date)->format('d M, Y') : '<span class="text-muted">—</span>';
                })
                // 2. ADD PAYMENT STATUS COLUMN
                ->addColumn('payment_status', function ($row) {
                    if($row->admission_fee > 0) {
                        $cls = match($row->payment_status) {
                            'Paid' => 'info',
                            'Verified' => 'success',
                            'Rejected' => 'danger',
                            default => 'secondary'
                        };
                        return '<span class="badge badge-'.$cls.'">'.$row->payment_status.'</span><br><small>'.$row->transaction_id.'</small>';
                    }
                    return '<span class="badge badge-secondary">N/A</span>';
                })
                ->editColumn('status', function ($row) {
                    $badgeClass = match ($row->status) {
                        'Pending' => 'warning',
                        'Followed-up' => 'info',
                        'Admitted' => 'success',
                        'Lost' => 'danger',
                        default => 'secondary'
                    };
                    return '<span class="badge badge-' . $badgeClass . '">' . $row->status . '</span>';
                })
                ->addColumn('actions', function ($row) {
                    $csrf = csrf_field();
                    $method = method_field('DELETE');
                    
                    $btn = '<a href="' . route('school.front-office.admission-enquiries.show', $row) . '" class="btn btn-xs btn-info mr-1" title="View Details"><i class="fas fa-eye"></i></a>';
                    $btn .= '<a href="' . route('school.front-office.admission-enquiries.edit', $row) . '" class="btn btn-xs btn-primary mr-1" title="Edit/Verify"><i class="fas fa-edit"></i></a>';
                    $btn .= '<form action="' . route('school.front-office.admission-enquiries.destroy', $row) . '" method="POST" class="d-inline">
                                ' . $csrf . '
                                ' . $method . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['status', 'payment_status', 'follow_up_date', 'actions'])
                ->make(true);
        }
        return view('school.front-office.admission-enquiries.index', [
            'showAll' => $request->query('session') === 'all',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('school.front-office.admission-enquiries.create', $this->leadFormOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([
            'student_name' => 'required|string|max:255',
            'class_name' => 'required_without:school_class_id|nullable|string|max:255',
            'school_class_id' => ['nullable', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'parent_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'source' => 'nullable|string|max:255',
            'admission_source_id' => ['nullable', Rule::exists('lead_sources', 'id')->where('school_id', $schoolId)],
            'enquiry_date' => 'required|date',
            'follow_up_date' => 'nullable|date|after_or_equal:enquiry_date',
            'notes' => 'nullable|string',
            'assigned_to' => 'nullable|exists:staff,id',
        ]);

        $enquiry = new AdmissionEnquiry($validated);
        // school_id is auto-set by BelongsToSchool trait
        $this->applyStructuredLeadFields($enquiry, $request);
        // A NEW lead enters the funnel at the entry stage, in the current session.
        $this->seedNewLeadFunnelFields($enquiry, $schoolId);

        $enquiry->save();

        return redirect()->route('school.front-office.admission-enquiries.index')
                         ->with('success', 'Admission enquiry logged successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(AdmissionEnquiry $admissionEnquiry)
    {
        $admissionEnquiry->load(['assignedStaff.user', 'followUps.creator']);
        return view('school.front-office.admission-enquiries.show', ['enquiry' => $admissionEnquiry]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AdmissionEnquiry $admissionEnquiry)
    {
        return view('school.front-office.admission-enquiries.edit', array_merge(
            ['enquiry' => $admissionEnquiry],
            $this->leadFormOptions()
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AdmissionEnquiry $admissionEnquiry)
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([
            'student_name' => 'required|string|max:255',
            'class_name' => 'required_without:school_class_id|nullable|string|max:255',
            'school_class_id' => ['nullable', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'parent_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'source' => 'nullable|string|max:255',
            'admission_source_id' => ['nullable', Rule::exists('lead_sources', 'id')->where('school_id', $schoolId)],
            'enquiry_date' => 'required|date',
            'follow_up_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'assigned_to' => 'nullable|exists:staff,id',
            'status' => 'required',
            // New Validation for Payment
            'payment_status' => 'nullable|string',
            'transaction_id' => 'nullable|string',
        ]);

        $admissionEnquiry->fill($validated);
        // Keep the structured lead fields + their snapshots in sync (stage/session
        // are intentionally NOT reset here — the funnel position is owned by the board).
        $this->applyStructuredLeadFields($admissionEnquiry, $request);
        $admissionEnquiry->save();

        return redirect()->route('school.front-office.admission-enquiries.index')
                         ->with('success', 'Enquiry updated successfully.');
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AdmissionEnquiry $admissionEnquiry)
    {
        $admissionEnquiry->delete();
        return redirect()->route('school.front-office.admission-enquiries.index')
                         ->with('success', 'Enquiry deleted successfully.');
    }

    /**
     * Store a new follow-up entry for an admission enquiry.
     */
    public function storeFollowUp(Request $request, AdmissionEnquiry $admissionEnquiry)
    {
        $validated = $request->validate([
            'follow_up_date'      => 'required|date',
            'next_follow_up_date' => 'nullable|date|after_or_equal:follow_up_date',
            'response'            => 'required|in:Interested,Not Interested,Undecided,Call Back,No Response',
            'notes'               => 'nullable|string|max:1000',
        ]);

        EnquiryFollowUp::create([
            'admission_enquiry_id' => $admissionEnquiry->id,
            'school_id'            => auth()->user()->school_id,
            'follow_up_date'       => $validated['follow_up_date'],
            'next_follow_up_date'  => $validated['next_follow_up_date'] ?? null,
            'response'             => $validated['response'],
            'notes'                => $validated['notes'] ?? null,
            'created_by'           => auth()->id(),
        ]);

        // Mirror into the Lead Management unified timeline so both surfaces stay
        // in sync (the legacy modal and the new lead detail read different tables).
        \App\Models\Lead\LeadActivity::create([
            'admission_enquiry_id' => $admissionEnquiry->id,
            'user_id'              => auth()->id(),
            'type'                 => \App\Models\Lead\LeadActivity::TYPE_FOLLOW_UP,
            'body'                 => $validated['notes'] ?? null,
            'outcome'              => $validated['response'],
            'due_at'               => $validated['next_follow_up_date'] ?? null,
            'completed_at'         => $validated['follow_up_date'],
        ]);

        // Auto-update the enquiry status to "Followed-up" if still Pending
        if ($admissionEnquiry->status === 'Pending') {
            $admissionEnquiry->update(['status' => 'Followed-up']);
        }

        // Update the main follow_up_date field on the enquiry
        if (!empty($validated['next_follow_up_date'])) {
            $admissionEnquiry->update(['follow_up_date' => $validated['next_follow_up_date']]);
        }

        return redirect()->route('school.front-office.admission-enquiries.show', $admissionEnquiry)
                         ->with('success', 'Follow-up recorded successfully.');
    }

    // Lead-capture feeder (applyStructuredLeadFields / seedNewLeadFunnelFields /
    // entryStageId / leadFormOptions) lives in the shared CapturesLeads trait,
    // reused by the in-module quick-create too.
}


