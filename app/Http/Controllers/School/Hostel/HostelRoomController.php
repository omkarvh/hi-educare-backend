<?php

namespace App\Http\Controllers\School\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HostelRoomController extends Controller
{
    public function index()
    {
        // Eager load relationships for efficiency
        $hostels = Hostel::with('rooms.roomType', 'rooms.allocations')->get();
        $roomTypes = RoomType::all();
        return view('school.hostel.rooms.index', compact('hostels', 'roomTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'room_type_id' => 'required|exists:room_types,id',
            'room_number' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
        ]);

        try {
            HostelRoom::create($validated);
            return back()->with('success', 'Room added successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to create room.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to add room. Please try again.');
        }
    }

    public function update(Request $request, HostelRoom $room)
    {
        $validated = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'room_type_id' => 'required|exists:room_types,id',
            'room_number' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
        ]);

        try {
            $room->update($validated);
            return back()->with('success', 'Room updated successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to update room.', ['id' => $room->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update room. Please try again.');
        }
    }

    public function destroy(HostelRoom $room)
    {
        // Prevent deleting a room if students are allocated to it
        $allocationCount = $room->allocations()->count();
        if ($allocationCount > 0) {
            return back()->with('error', "Cannot delete room with {$allocationCount} allocated student(s). Please remove students first.");
        }

        try {
            $room->delete();
            return back()->with('success', 'Room deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to delete room.', ['id' => $room->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete room. Please try again.');
        }
    }
}