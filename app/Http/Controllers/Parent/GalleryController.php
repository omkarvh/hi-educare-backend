<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class GalleryController extends Controller
{
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('school')->findOrFail($studentId);

        // Fetch published gallery albums for this school
        $albums = GalleryAlbum::where('school_id', $student->school_id)
            ->where('is_published', true)
            ->withCount('images')
            ->latest()
            ->get();

        return view('parent.gallery.index', compact('albums', 'student'));
    }

    public function show($id)
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('school')->findOrFail($studentId);

        $album = GalleryAlbum::where('school_id', $student->school_id)
            ->where('is_published', true)
            ->with('images')
            ->findOrFail($id);

        return view('parent.gallery.show', compact('album', 'student'));
    }
}
