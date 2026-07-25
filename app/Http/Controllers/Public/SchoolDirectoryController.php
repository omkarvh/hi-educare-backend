<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\MenuItem; // Import MenuItem for dynamic header
use Illuminate\Http\Request;

class SchoolDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $query = School::where('status', 'active');

        // Search by Name or School Code
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('short_name', 'like', "%{$search}%") // Short name search
                  ->orWhere('school_code', 'like', "%{$search}%");
            });
        }

        // Filter by Location (Address or City)
        if ($request->filled('location')) {
            $location = $request->location;
            $query->where('address', 'like', "%{$location}%");
        }

        // Fetch paginated results
        $schools = $query->select('id', 'name', 'slug', 'logo', 'address', 'phone', 'email')
            ->latest()
            ->paginate(12)
            ->withQueryString(); // Keep search params in pagination links

        // Fetch Dynamic Menu for Header
        $menuItems = MenuItem::where('is_visible', true)->orderBy('order')->get();

        return view('public.school_directory', compact('schools', 'menuItems'));
    }
}