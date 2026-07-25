<?php

namespace App\Http\Controllers\School\Hostel;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RoomTypeController extends Controller
{
    public function index()
    {
        $roomTypes = RoomType::latest()->get();
        return view('school.hostel.room_types.index', compact('roomTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'fare' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            RoomType::create($validated);
            return back()->with('success', 'Room Type created successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to create room type.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to create room type. Please try again.');
        }
    }

    public function update(Request $request, RoomType $roomType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'fare' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            $roomType->update($validated);
            return back()->with('success', 'Room Type updated successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to update room type.', ['id' => $roomType->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update room type. Please try again.');
        }
    }

    public function destroy(RoomType $roomType)
    {
        // Block deletion if rooms use this type
        $roomCount = $roomType->rooms()->count();
        if ($roomCount > 0) {
            return back()->with('error', "Cannot delete this room type. It is used by {$roomCount} room(s). Please reassign them first.");
        }

        try {
            $roomType->delete();
            return back()->with('success', 'Room Type deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to delete room type.', ['id' => $roomType->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete room type. Please try again.');
        }
    }
}