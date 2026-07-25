<?php

namespace App\Http\Controllers\School\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\HostelAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Metric 1: Total Hostels
        $totalHostels = Hostel::count();

        // Metric 2: Total Rooms & Capacity (Beds)
        $rooms = HostelRoom::all();
        $totalRooms = $rooms->count();
        $totalCapacity = $rooms->sum('capacity');

        // Metric 3: Occupied Beds (Active Allocations)
        $occupiedBeds = HostelAllocation::count();

        // Metric 4: Available Beds
        $availableBeds = max(0, $totalCapacity - $occupiedBeds);

        // Room Status List (paginated)
        $roomStatuses = HostelRoom::with(['hostel', 'roomType'])
            ->withCount('allocations')
            ->paginate(10);

        // Recent Allocations (Limit 5)
        $recentAllocations = HostelAllocation::with(['student.user', 'hostelRoom.hostel', 'hostelRoom.roomType'])
            ->latest('allocated_at')
            ->take(5)
            ->get();

        // Occupancy by Hostel
        $hostelsWithOccupancy = Hostel::withCount(['rooms as total_capacity' => function ($query) {
            $query->select(DB::raw('SUM(capacity)'));
        }])->withCount(['rooms as total_allocated' => function ($query) {
            $query->join('hostel_allocations', 'hostel_rooms.id', '=', 'hostel_allocations.hostel_room_id')
                ->select(DB::raw('COUNT(hostel_allocations.id)'));
        }])->get()->map(function ($hostel) {
            $capacity = (int) $hostel->total_capacity;
            $allocated = (int) $hostel->total_allocated;
            $percentage = $capacity > 0 ? round(($allocated / $capacity) * 100) : 0;
            
            $hostel->occupancy_percentage = $percentage;
            return $hostel;
        })->sortByDesc('occupancy_percentage')->take(5);

        return view('school.hostel.dashboard', compact(
            'totalHostels',
            'totalRooms',
            'occupiedBeds',
            'availableBeds',
            'roomStatuses',
            'recentAllocations',
            'hostelsWithOccupancy'
        ));
    }

    /**
     * In-app "Module Guide" — explains the full hostel workflow for staff.
     */
    public function guide()
    {
        return view('school.hostel.guide');
    }
}
