<?php

namespace App\Http\Controllers\School\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AllocationController extends Controller
{
    public function index()
    {
        $hostels = Hostel::with('rooms.roomType', 'rooms.allocations.student')->get();
        return view('school.hostel.allocations.index', compact('hostels'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'hostel_room_id' => 'required|exists:hostel_rooms,id',
            'student_id' => [
                'required',
                'exists:students,id',
                Rule::unique('hostel_allocations')->where(function ($query) {
                    return $query->where('school_id', auth()->user()->school_id);
                }),
            ],
        ]);

        try {
            $room = HostelRoom::withCount('allocations')->findOrFail($validated['hostel_room_id']);

            if ($room->allocations_count >= $room->capacity) {
                return back()->with('error', 'This room is already full.');
            }

            $validated['allocated_at'] = now();
            HostelAllocation::create($validated);

            return back()->with('success', 'Student allocated to room successfully.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', 'The selected room could not be found.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to allocate student.', ['error' => $e->getMessage(), 'data' => $validated]);
            return back()->with('error', 'Failed to allocate student. Please try again.');
        }
    }

    public function destroy(HostelAllocation $allocation)
    {
        try {
            $allocation->delete();
            return back()->with('success', 'Student has been de-allocated successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to de-allocate student.', ['id' => $allocation->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to de-allocate student. Please try again.');
        }
    }
    
    /**
     * Search for un-allocated students for Select2.
     */
    public function searchStudents(Request $request)
    {
        $searchTerm = $request->input('q', '');

        $students = Student::where('status', 'active')
            ->whereDoesntHave('hostelAllocation')
            ->where(function ($query) use ($searchTerm) {
                $query->where('first_name', 'like', '%' . $searchTerm . '%')
                      ->orWhere('last_name', 'like', '%' . $searchTerm . '%')
                      ->orWhere('admission_no', 'like', '%' . $searchTerm . '%');
            })
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'admission_no']);

        $results = $students->map(function ($student) {
            return [
                'id' => $student->id,
                'text' => "{$student->admission_no} - {$student->first_name} {$student->last_name}"
            ];
        });

        return response()->json(['results' => $results]);
    }
}