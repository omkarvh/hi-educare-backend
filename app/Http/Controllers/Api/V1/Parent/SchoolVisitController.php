<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\VisitorLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SchoolVisitController extends Controller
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

        // Fetch walk-ins
        $walkIns = VisitorLog::where('student_id', $studentId)
            ->where('visit_type', 'walk_in')
            ->latest()
            ->get();

        // Fetch appointments
        $appointments = VisitorLog::where('student_id', $studentId)
            ->where('visit_type', 'appointment')
            ->orderBy('appointment_datetime', 'asc')
            ->get();

        // Prepare eligible visitors derived from student record.
        // De-duplicate: a guardian is often the same person as the father/mother
        // (e.g. father_name == guardian_name with guardian_relation "Father"),
        // which would otherwise list the same person twice.
        $visitors = [];
        $seen = [];

        $addVisitor = function (?string $name, string $relation, ?string $phone, ?string $photo) use (&$visitors, &$seen): void {
            $name = trim((string) $name);
            if ($name === '') {
                return;
            }

            $phone = trim((string) $phone);
            $photo = $photo ?: null;

            // Dedupe by name: a guardian is frequently the same person as the
            // father/mother. When a duplicate appears, keep the first entry but
            // backfill any phone/photo it was missing from the later record.
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                $existing = &$visitors[$seen[$key]];
                if ($existing['phone'] === '' && $phone !== '') {
                    $existing['phone'] = $phone;
                }
                if (empty($existing['photo']) && $photo !== null) {
                    $existing['photo'] = $photo;
                }
                unset($existing);
                return;
            }

            $seen[$key] = count($visitors);
            $visitors[] = [
                'name' => $name,
                'relation' => $relation,
                'phone' => $phone,
                'photo' => $photo,
            ];
        };

        $addVisitor($student->father_name, 'Father', $student->father_phone, $student->father_photo);
        $addVisitor($student->mother_name, 'Mother', $student->mother_phone, $student->mother_photo);
        $addVisitor(
            $student->guardian_name,
            $student->guardian_relation ?: 'Guardian',
            $student->guardian_phone,
            $student->guardian_photo
        );

        if (empty($visitors)) {
            $addVisitor($user->name ?? 'Parent / Guardian', 'Guardian', $user->phone, null);
        }

        return response()->json([
            'walk_ins' => $walkIns,
            'appointments' => $appointments,
            'visitors' => $visitors,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'visitor_name' => 'required|string|max:255',
            'relation' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'purpose' => 'required|string|max:255',
            'appointment_datetime' => 'required|date',
            'person_to_meet' => 'nullable|string|max:255',
        ]);

        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        // Authorize student access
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

        $visitorLog = VisitorLog::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'user_id' => $user->id,
            'visitor_name' => $request->input('visitor_name') . ' (' . $request->input('relation') . ')',
            'phone' => $request->input('phone') ?? 'N/A',
            'purpose' => $request->input('purpose'),
            'person_to_meet' => $request->input('person_to_meet') ?? 'School Staff',
            'appointment_datetime' => $request->input('appointment_datetime'),
            'status' => 'scheduled',
            'visit_type' => 'appointment',
        ]);

        return response()->json([
            'message' => 'School visit appointment scheduled successfully.',
            'visitor_log' => $visitorLog,
        ], 201);
    }
}
