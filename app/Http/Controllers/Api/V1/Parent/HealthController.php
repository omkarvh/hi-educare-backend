<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
        ]);

        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        // Retrieve and authorize the student
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->with(['healthProfile', 'healthCheckups', 'vaccinations'])
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Unauthorized or student not found.'], 403);
        }

        return response()->json([
            'student' => [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'blood_group' => $student->blood_group,
                'height' => $student->height,
                'weight' => $student->weight,
                'photo_url' => $student->photo ? \App\Support\Media::url($student->photo) : null,
            ],
            'health_profile' => $student->healthProfile,
            'checkups' => $student->healthCheckups,
            'vaccinations' => $student->vaccinations,
        ]);
    }
}
