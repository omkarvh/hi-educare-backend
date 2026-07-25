<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\CbcPathway;
use App\Models\Student;
use App\Models\StudentCbcTrack;
use Illuminate\Http\Request;

class SubjectSelectionController extends Controller
{
    /**
     * Show the pathway/elective selection form for a student.
     */
    public function select(Student $student)
    {
        $pathways = CbcPathway::with('tracks.subjects')->get();
        $currentTrack = $student->cbcTrack;

        return view('school.cbc.pathways.selection', compact('student', 'pathways', 'currentTrack'));
    }

    /**
     * Store or update the student's pathway/track/elective selection.
     */
    public function store(Request $request, Student $student)
    {
        $validated = $request->validate([
            'cbc_track_id' => 'required|exists:cbc_tracks,id',
            'elective_subject_ids' => 'nullable|array',
            'elective_subject_ids.*' => 'exists:subjects,id',
        ]);

        StudentCbcTrack::updateOrCreate(
            ['student_id' => $student->id],
            [
                'cbc_track_id' => $validated['cbc_track_id'],
                'elective_subject_ids' => $validated['elective_subject_ids'] ?? [],
            ]
        );

        return redirect()->back()->with('success', 'Student pathway updated successfully.');
    }
}
