<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\Student;
use App\Services\TransportFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TransportRouteController extends Controller
{
    protected TransportFeeService $transportFeeService;

    public function __construct(TransportFeeService $transportFeeService)
    {
        $this->transportFeeService = $transportFeeService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $routes = TransportRoute::with(['vehicle', 'studentAssignments'])->latest()->get();
        return view('school.transport.routes.index', compact('routes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $vehicles = Vehicle::all();
        return view('school.transport.routes.create', compact('vehicles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'fare' => 'required|numeric|min:0',
            'vehicle_id' => [
                'nullable',
                Rule::exists('vehicles', 'id')->where('school_id', Auth::user()->school_id),
            ],
        ]);

        try {
            TransportRoute::create($validated);
            return redirect()->route('school.transport.routes.index')->with('success', 'Transport Route created successfully.');
        } catch (\Exception $e) {
            Log::error('Route Store Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to create route. Please try again.');
        }
    }

    /**
     * Display the specified resource. This page will be used to manage stops.
     */
    public function show(TransportRoute $route)
    {
        $route->load('stops', 'schedules', 'studentAssignments.student', 'studentAssignments.stop');

        // Get all active students who do NOT have a transport assignment yet
        $unassignedStudents = Student::where('status', 'active')
            ->whereDoesntHave('transportAssignment')
            ->get();

        // Fee warnings data
        $feeStudentCount = $this->transportFeeService->getAssignedFeeStudentCount($route);
        $hasFees = $feeStudentCount > 0;

        // Per-stop fee counts for deletion guard warnings
        $stopFeeCounts = [];
        foreach ($route->stops as $stop) {
            $stopFeeCounts[$stop->id] = $this->transportFeeService->getAssignedFeeStudentCountForStop($stop);
        }

        return view('school.transport.routes.show', compact('route', 'unassignedStudents', 'hasFees', 'feeStudentCount', 'stopFeeCounts'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TransportRoute $route)
    {
        $vehicles = Vehicle::all();

        // Fee warning data
        $feeStudentCount = $this->transportFeeService->getAssignedFeeStudentCount($route);
        $hasFees = $feeStudentCount > 0;

        return view('school.transport.routes.edit', compact('route', 'vehicles', 'hasFees', 'feeStudentCount'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TransportRoute $route)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'fare' => 'required|numeric|min:0',
            'vehicle_id' => [
                'nullable',
                Rule::exists('vehicles', 'id')->where('school_id', Auth::user()->school_id),
            ],
        ]);

        try {
            $fareChanged = ((float) $validated['fare']) !== ((float) $route->fare);
            $feeStudentCount = $this->transportFeeService->getAssignedFeeStudentCount($route);

            $route->update($validated);

            $message = 'Transport Route updated successfully.';
            if ($fareChanged && $feeStudentCount > 0) {
                $message .= " ⚠️ Note: {$feeStudentCount} student(s) already have transport fees at the previous fare. " .
                    "This fare change only applies to newly assigned students.";
            }

            return redirect()->route('school.transport.routes.index')->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Route Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to update route. Please try again.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TransportRoute $route)
    {
        // Safety check: prevent deletion if students are assigned
        if ($route->studentAssignments()->count() > 0) {
            return back()->with('error', 'Cannot delete this route. Please unassign all students first.');
        }

        // HARD BLOCK: prevent deletion if fee items reference this route
        if ($this->transportFeeService->hasTransportFees($route)) {
            $count = $this->transportFeeService->getAssignedFeeStudentCount($route);
            return back()->with('error',
                "🚫 Cannot delete this route. {$count} student(s) have transport fee records linked to it. " .
                "Remove all fee assignments first."
            );
        }

        try {
            $route->delete();
            return redirect()->route('school.transport.routes.index')->with('success', 'Transport Route deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Route Delete Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete route. Please try again.');
        }
    }
}
