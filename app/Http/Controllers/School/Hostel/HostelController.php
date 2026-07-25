<?php

namespace App\Http\Controllers\School\Hostel;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HostelController extends Controller
{
    public function index()
    {
        // withCount keeps the room tally in the list to a single query.
        $hostels = Hostel::withCount('rooms')->latest()->get();
        return view('school.hostel.hostels.index', compact('hostels'));
    }

    public function create()
    {
        return view('school.hostel.hostels.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:boys,girls,combined',
            'address' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        try {
            Hostel::create($validated);
            return redirect()->route('school.hostel.hostels.index')->with('success', 'Hostel created successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to create hostel.', ['error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to create hostel. Please try again.');
        }
    }

    public function edit(Hostel $hostel)
    {
        return view('school.hostel.hostels.edit', compact('hostel'));
    }

    public function update(Request $request, Hostel $hostel)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:boys,girls,combined',
            'address' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        try {
            $hostel->update($validated);
            return redirect()->route('school.hostel.hostels.index')->with('success', 'Hostel updated successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to update hostel.', ['id' => $hostel->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Failed to update hostel. Please try again.');
        }
    }

    public function destroy(Hostel $hostel)
    {
        // Block deletion if hostel has rooms
        $roomCount = $hostel->rooms()->count();
        if ($roomCount > 0) {
            return back()->with('error', "Cannot delete this hostel. It has {$roomCount} room(s). Please remove all rooms first.");
        }

        try {
            $hostel->delete();
            return back()->with('success', 'Hostel deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to delete hostel.', ['id' => $hostel->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Failed to delete hostel. Please try again.');
        }
    }
}