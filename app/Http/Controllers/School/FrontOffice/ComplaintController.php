<?php
namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Staff;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ComplaintController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Complaint::with('assignedStaff.user')->latest();

            if ($window = $this->sessionWindow($request)) {
                $data->whereBetween('complaint_date', $window);
            }
            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('status', function ($row) {
                    $badgeClass = 'secondary';
                    switch ($row->status) {
                        case 'Open': $badgeClass = 'danger'; break;
                        case 'In Progress': $badgeClass = 'warning'; break;
                        case 'Resolved': $badgeClass = 'info'; break;
                        case 'Closed': $badgeClass = 'success'; break;
                    }
                    return '<span class="badge badge-' . $badgeClass . '">' . $row->status . '</span>';
                })
                ->addColumn('assigned', fn($row) => $row->assignedStaff?->user?->name ?? 'N/A')
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.front-office.complaints.show', $row) . '" class="btn btn-xs btn-info mr-1" title="View"><i class="fas fa-eye"></i></a>';
                    $btn .= '<a href="' . route('school.front-office.complaints.edit', $row) . '" class="btn btn-xs btn-primary mr-1" title="Edit"><i class="fas fa-edit"></i></a>';
                    // Add delete form if needed
                    return $btn;
                })
                ->rawColumns(['status', 'actions'])
                ->make(true);
        }
        return view('school.front-office.complaints.index', [
            'showAll' => $request->query('session') === 'all',
        ]);
    }

    public function create()
    {
        $staff = Staff::where('school_id', auth()->user()->school_id)->with('user')->get();
        return view('school.front-office.complaints.create', compact('staff'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'complainant_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'type' => 'required|string|max:255',
            'description' => 'required|string',
            'complaint_date' => 'required|date',
            'assigned_to' => 'nullable|exists:staff,id',
        ]);

        $complaint = new Complaint($validated);
        // school_id is auto-set by BelongsToSchool trait
        $complaint->save();

        return redirect()->route('school.front-office.complaints.index')->with('success', 'Complaint logged successfully.');
    }

    public function show(Complaint $complaint)
    {
        return view('school.front-office.complaints.show', compact('complaint'));
    }

    public function edit(Complaint $complaint)
    {
        $staff = Staff::where('school_id', auth()->user()->school_id)->with('user')->get();
        return view('school.front-office.complaints.edit', compact('complaint', 'staff'));
    }

    public function update(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'complainant_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'type' => 'required|string|max:255',
            'description' => 'required|string',
            'action_taken' => 'nullable|string',
            'complaint_date' => 'required|date',
            'assigned_to' => 'nullable|exists:staff,id',
            'status' => 'required|in:Open,In Progress,Resolved,Closed',
        ]);

        $complaint->update($validated);

        return redirect()->route('school.front-office.complaints.index')->with('success', 'Complaint updated successfully.');
    }

    public function destroy(Complaint $complaint)
    {
        $complaint->delete();
        return redirect()->route('school.front-office.complaints.index')->with('success', 'Complaint deleted successfully.');
    }
}