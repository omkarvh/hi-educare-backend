<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\HostelAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class HostelController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if (!$user->school->isModuleEnabled('hostel')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'The Hostel Management module is currently disabled for your school.'
            ], 403);
        }

        // --- Stats ---
        $totalHostels = Hostel::where('school_id', $schoolId)->count();
        
        $rooms = HostelRoom::whereHas('hostel', function($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->get();
        $totalRooms = $rooms->count();
        $totalCapacity = (int) $rooms->sum('capacity');

        $occupiedBeds = HostelAllocation::whereHas('hostelRoom.hostel', function($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->count();

        $availableBeds = max(0, $totalCapacity - $occupiedBeds);

        // --- Recent Allocations ---
        $recentAllocations = HostelAllocation::with(['student.user', 'hostelRoom.hostel', 'hostelRoom.roomType'])
            ->whereHas('hostelRoom.hostel', function($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })
            ->latest('allocated_at')
            ->take(5)
            ->get()
            ->map(function ($allocation) {
                return [
                    'id' => $allocation->id,
                    'student_name' => $allocation->student?->user ? trim($allocation->student->user->first_name . ' ' . $allocation->student->user->last_name) : 'Unknown Student',
                    'hostel_name' => $allocation->hostelRoom?->hostel?->name ?? 'Unknown',
                    'room_no' => $allocation->hostelRoom?->room_no ?? 'Unknown',
                    'room_type' => $allocation->hostelRoom?->roomType?->name ?? 'Standard',
                    'allocated_at' => $allocation->allocated_at ? Carbon::parse($allocation->allocated_at)->diffForHumans() : 'Recently',
                ];
            });

        // --- Occupancy by Hostel ---
        $hostelsWithOccupancy = Hostel::where('school_id', $schoolId)
            ->withCount(['rooms as total_capacity' => function ($query) {
                $query->select(DB::raw('SUM(capacity)'));
            }])
            ->withCount(['rooms as total_allocated' => function ($query) {
                $query->join('hostel_allocations', 'hostel_rooms.id', '=', 'hostel_allocations.hostel_room_id')
                    ->select(DB::raw('COUNT(hostel_allocations.id)'));
            }])
            ->get()
            ->map(function ($hostel) {
                $capacity = (int) $hostel->total_capacity;
                $allocated = (int) $hostel->total_allocated;
                $percentage = $capacity > 0 ? round(($allocated / $capacity) * 100) : 0;
                
                return [
                    'id' => $hostel->id,
                    'name' => $hostel->name,
                    'occupancy_percentage' => $percentage,
                ];
            })
            ->sortByDesc('occupancy_percentage')
            ->take(5)
            ->values();

        return response()->json([
            'stats' => [
                'total_hostels' => $totalHostels,
                'total_rooms' => $totalRooms,
                'occupied_beds' => $occupiedBeds,
                'available_beds' => $availableBeds,
            ],
            'recent_allocations' => $recentAllocations,
            'occupancy_data' => $hostelsWithOccupancy,
        ]);
    }
}
