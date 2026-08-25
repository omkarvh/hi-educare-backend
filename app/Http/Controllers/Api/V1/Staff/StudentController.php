<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use App\Http\Resources\StudentResource;
use App\Http\Resources\StudentProfileResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    /**
     * Search for students.
     */
    public function index(Request $request)
    {
        // Add permission check if needed: if (! $request->user()->can('student.view')) abort(403);
        
        $query = Student::query()->where('school_id', $request->user()->school_id);

        if ($request->has('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('admission_no', 'like', "%{$searchTerm}%")
                  ->orWhere('roll_no', 'like', "%{$searchTerm}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
            });
        }

        $students = $query->with('currentSession.schoolClass', 'currentSession.section')
                          ->latest()->paginate(20);

        return StudentResource::collection($students);
    }

    /**
     * Display a detailed profile of a single student.
     */
    public function show(Request $request, Student $student)
    {
        // Security check to ensure student belongs to the staff's school
        if ($student->school_id !== $request->user()->school_id) {
            abort(404);
        }

        // Load all necessary data efficiently
        $student->load([
            'currentSession.schoolClass',
            'currentSession.section',
            'category',
            'school',
        ])->loadSum('studentFees as total_assigned_fees', 'total_amount')
          ->loadSum('studentFees as total_paid_fees', 'paid_amount')
          ->loadSum('studentFees as total_due_fees', 'due_amount');


        return new StudentProfileResource($student);
    }

    /**
     * List active students who have no profile photo yet, scoped to whoever can
     * upload one (whole school for admins, own allotted sections for teachers).
     * Powers the "Photo Missing" worklist in the staff app.
     */
    public function withoutPhoto(Request $request)
    {
        $user = $request->user();

        $canAll = $user->can('student.photo.update');
        $canOwn = $user->can('student.photo.update.own');
        if (! $canAll && ! $canOwn) {
            abort(403, 'You do not have permission to update student photos.');
        }

        $query = Student::where('school_id', $user->school_id)
            ->where('status', 'active')
            ->where(fn ($w) => $w->whereNull('photo')->orWhere('photo', ''))
            ->with('currentSession.schoolClass', 'currentSession.section');

        if (! $canAll) {
            $sectionIds = $user->staff?->getAllottedSectionIds() ?? collect();
            $query->whereHas('currentSession', fn ($s) => $s->whereIn('section_id', $sectionIds));
        }

        $students = $query->orderBy('first_name')->paginate(30);

        return response()->json([
            'data' => $students->getCollection()->map(fn (Student $s) => [
                'id'           => $s->id,
                'full_name'    => $s->full_name,
                'admission_no' => $s->admission_no,
                'roll_no'      => $s->roll_no,
                'class'        => $s->currentSession?->schoolClass?->name,
                'section'      => $s->currentSession?->section?->name,
            ])->values(),
            'meta' => [
                'current_page' => $students->currentPage(),
                'last_page'    => $students->lastPage(),
                'total'        => $students->total(),
            ],
        ]);
    }

    /**
     * Update a single student's profile photo from the staff app.
     *
     * Gated by student.photo.update (whole school) OR student.photo.update.own
     * (teacher, limited to their own allotted sections). Mirrors the web admin's
     * storage: replace the old file, store under student_photos on the public disk.
     */
    public function updatePhoto(Request $request, Student $student)
    {
        $user = $request->user();

        // Same-school guard (mirrors show()).
        if ($student->school_id !== $user->school_id) {
            abort(404);
        }

        $canAll = $user->can('student.photo.update');
        $canOwn = $user->can('student.photo.update.own');
        if (! $canAll && ! $canOwn) {
            abort(403, 'You do not have permission to update student photos.');
        }

        // Own-scope: the student must sit in one of the teacher's sections.
        if (! $canAll) {
            $sectionId = $student->currentSectionId();
            $allotted  = $user->staff?->getAllottedSectionIds() ?? collect();
            if ($sectionId === null || ! $allotted->contains($sectionId)) {
                abort(403, 'You can only update photos for students in your own classes.');
            }
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
        ]);

        if ($student->photo) {
            Storage::disk('public')->delete($student->photo);
        }
        $student->photo = $request->file('photo')->store('student_photos', 'public');
        $student->save();

        // The stored face-search vector was built from the OLD photo, so it is
        // now stale — deactivate it so the face module re-enrols on the new one.
        if ($student->user_id && Schema::hasTable('face_vectors')) {
            DB::table('face_vectors')
                ->where('user_id', $student->user_id)
                ->update(['is_active' => false]);
        }

        return response()->json([
            'message'   => 'Student photo updated.',
            'photo_url' => $student->photo ? \App\Support\Media::url($student->photo) : null,
        ]);
    }
}