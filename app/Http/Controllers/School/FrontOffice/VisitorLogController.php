<?php

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\VisitorLog;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VisitorLogController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = VisitorLog::latest()->select('visitor_logs.*');

            // Walk-ins carry in_time; scheduled appointments only have
            // appointment_datetime until arrival — window on whichever is set.
            if ($window = $this->sessionWindow($request)) {
                $data->where(function ($q) use ($window) {
                    $q->whereBetween('in_time', $window)
                        ->orWhereBetween('appointment_datetime', $window);
                });
            }
            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('visitor_name', function($row){
                    $typeBadge = $row->visit_type === 'appointment' ? '<br><span class="badge badge-info">Appointment</span>' : '';
                    return $row->visitor_name . $typeBadge;
                })
                ->editColumn('in_time', function($row) {
                    if ($row->visit_type === 'appointment' && $row->status === 'scheduled') {
                        return '<span class="text-warning"><i class="far fa-clock"></i> Scheduled:<br>' . \Carbon\Carbon::parse($row->appointment_datetime)->format('d M, h:i A') . '</span>';
                    }
                    return $row->in_time ? \Carbon\Carbon::parse($row->in_time)->format('d M Y, h:i A') : '--';
                })
                ->editColumn('out_time', function ($row) {
                    return $row->out_time ? $row->out_time->format('h:i A') : '<span class="badge badge-info">On Campus</span>';
                })
                ->addColumn('actions', function ($row) {
                    $csrf = csrf_field();
                    $method_delete = method_field('DELETE');
                    $method_patch = method_field('PATCH');

                    $actions = '<a href="' . route('school.front-office.visitor-logs.show', $row) . '" class="btn btn-xs btn-info mr-1" title="View"><i class="fas fa-eye"></i></a>';
                    $actions .= '<a href="' . route('school.front-office.visitor-logs.edit', $row) . '" class="btn btn-xs btn-primary mr-1" title="Edit"><i class="fas fa-edit"></i></a>';
                    
                    if (!$row->out_time && $row->in_time) {
                        $actions .= '<form action="' . route('school.front-office.visitor-logs.checkout', $row) . '" method="POST" class="d-inline">
                                    ' . csrf_field() . '
                                    ' . method_field('PATCH') . '
                                    <button type="submit" class="btn btn-xs btn-warning mr-1" title="Check Out" onclick="return confirm(\'Check out this visitor?\')"><i class="fas fa-sign-out-alt"></i></button>
                                    </form>';
                    }
                    if ($row->visit_type === 'appointment' && $row->status === 'scheduled') {
                        $actions .= '<form action="' . route('school.front-office.visitor-logs.checkin', $row) . '" method="POST" class="d-inline">
                                    ' . csrf_field() . '
                                    <button type="submit" class="btn btn-xs btn-success mr-1" title="Mark Arrived" onclick="return confirm(\'Mark this scheduled visitor as arrived?\')"><i class="fas fa-sign-in-alt"></i></button>
                                    </form>';
                    }
                    
                    $actions .= '<form action="' . route('school.front-office.visitor-logs.destroy', $row) . '" method="POST" class="d-inline">
                                    ' . $csrf . '
                                    ' . $method_delete . '
                                    <button type="submit" class="btn btn-xs btn-danger" title="Delete" onclick="return confirm(\'Are you sure you want to delete this log?\')"><i class="fas fa-trash"></i></button>
                                </form>';
                    return $actions;
                })
                ->rawColumns(['visitor_name', 'in_time', 'out_time', 'actions'])
                ->make(true);
        }
        return view('school.front-office.visitor-logs.index', [
            'showAll' => $request->query('session') === 'all',
        ]);
    }

    public function create()
    {
        return view('school.front-office.visitor-logs.create');
    }

public function store(Request $request)
{
    $validated = $request->validate([
        'visitor_name' => 'required|string|max:255',
        'phone' => 'required|string|max:20',
        'purpose' => 'required|string|max:255',
        'person_to_meet' => 'required|string|max:255',
        'id_card_number' => 'nullable|string|max:255',
        'notes' => 'nullable|string',
        'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // For file upload
        'photo_data' => 'nullable|string' // For camera data
    ]);

    $visitorLog = new VisitorLog($validated);
    $photoPath = null;

    // Handle the photo data (prioritize camera capture over file upload)
    if ($request->filled('photo_data')) {
        $imgData = $request->input('photo_data');
        // Remove the 'data:image/png;base64,' part
        $imgData = str_replace('data:image/png;base64,', '', $imgData);
        $imgData = str_replace(' ', '+', $imgData);
        $imageData = base64_decode($imgData);
        
        $filename = 'visitor_photos/' . Str::uuid() . '.png';
        Storage::disk('public')->put($filename, $imageData);
        $photoPath = $filename;

    } elseif ($request->hasFile('photo')) {
        $photoPath = $request->file('photo')->store('visitor_photos', 'public');
    }

    $visitorLog->photo = $photoPath;
    // school_id is auto-set by BelongsToSchool trait
    $visitorLog->in_time = now();
    $visitorLog->save();

    return redirect()->route('school.front-office.visitor-logs.index')
                     ->with('success', 'Visitor checked in successfully.');
}

    public function show(VisitorLog $visitorLog)
    {
        return view('school.front-office.visitor-logs.show', compact('visitorLog'));
    }

    public function edit(VisitorLog $visitorLog)
    {
        return view('school.front-office.visitor-logs.edit', compact('visitorLog'));
    }

    public function update(Request $request, VisitorLog $visitorLog)
{
    $validated = $request->validate([
        'visitor_name' => 'required|string|max:255',
        'phone' => 'required|string|max:20',
        'purpose' => 'required|string|max:255',
        'person_to_meet' => 'required|string|max:255',
        'id_card_number' => 'nullable|string|max:255',
        'notes' => 'nullable|string',
        'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // For file upload
        'photo_data' => 'nullable|string' // For camera data
    ]);
    
    $photoPath = $visitorLog->photo; // Keep old photo by default

    // Check for and process a new photo
    if ($request->filled('photo_data') || $request->hasFile('photo')) {
        // Delete the old photo if it exists
        if ($visitorLog->photo) {
            Storage::disk('public')->delete($visitorLog->photo);
        }

        if ($request->filled('photo_data')) {
            $imgData = $request->input('photo_data');
            $imgData = str_replace('data:image/png;base64,', '', $imgData);
            $imgData = str_replace(' ', '+', $imgData);
            $imageData = base64_decode($imgData);
            
            $filename = 'visitor_photos/' . Str::uuid() . '.png';
            Storage::disk('public')->put($filename, $imageData);
            $photoPath = $filename;
        } elseif ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('visitor_photos', 'public');
        }
    }
    
    // Merge the new photo path into the validated data for updating
    $updateData = array_merge($validated, ['photo' => $photoPath]);
    
    $visitorLog->update($updateData);
    
    return redirect()->route('school.front-office.visitor-logs.index')
                     ->with('success', 'Visitor log updated successfully.');
}

    public function destroy(VisitorLog $visitorLog)
    {
        // F6 FIX: Delete the photo file from storage before deleting the record
        if ($visitorLog->photo) {
            Storage::disk('public')->delete($visitorLog->photo);
        }
        $visitorLog->delete();
        return redirect()->route('school.front-office.visitor-logs.index')
                         ->with('success', 'Visitor log deleted successfully.');
    }

    public function checkout(VisitorLog $visitor_log)
    {
        $visitor_log->update(['out_time' => now()]);
        return back()->with('success', 'Visitor checked out successfully.');
    }

    public function checkin(VisitorLog $visitor_log)
    {
        $visitor_log->update([
            'in_time' => now(),
            'status' => 'active_walk_in'
        ]);
        return back()->with('success', 'Scheduled visitor marked as arrived.');
    }

    /**
     * Display a printable gate pass for the visitor.
     */
    public function visitorCard(VisitorLog $visitorLog)
    {
    // Point to the new view file
        return view('school.front-office.visitor-logs.visitor-card', compact('visitorLog'));
    }
}