<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
        ]);

        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        // Retrieve and authorize student
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Unauthorized or student not found.'], 403);
        }

        // Fetch published gallery albums for this school
        $albums = GalleryAlbum::where('school_id', $student->school_id)
            ->where('is_published', true)
            ->withCount('images')
            ->latest()
            ->get();

        return response()->json([
            'albums' => $albums,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
        ]);

        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        // Retrieve and authorize student
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Unauthorized or student not found.'], 403);
        }

        $album = GalleryAlbum::where('school_id', $student->school_id)
            ->where('is_published', true)
            ->with(['images' => function ($query) {
                $query->orderBy('sort_order');
            }])
            ->find($id);

        if (!$album) {
            return response()->json(['message' => 'Album not found.'], 404);
        }

        return response()->json([
            'album' => $album,
        ]);
    }
}
