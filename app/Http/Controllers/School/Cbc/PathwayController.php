<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\CbcPathway;
use App\Models\CbcTrack;
use App\Models\CbcTrackSubject;
use App\Models\Subject;
use Illuminate\Http\Request;

class PathwayController extends Controller
{
    public function index()
    {
        $pathways = CbcPathway::with('tracks.subjects')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('school.cbc.pathways.index', compact('pathways', 'subjects'));
    }

    public function storePathway(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        CbcPathway::create($validated);

        return redirect()->back()->with('success', 'Pathway created successfully.');
    }

    public function destroyPathway(CbcPathway $pathway)
    {
        $pathway->delete();

        return redirect()->back()->with('success', 'Pathway deleted successfully.');
    }

    public function storeTrack(Request $request)
    {
        $validated = $request->validate([
            'cbc_pathway_id' => 'required|exists:cbc_pathways,id',
            'name' => 'required|string|max:255',
            'compulsory_subjects' => 'nullable|array',
            'compulsory_subjects.*' => 'exists:subjects,id',
            'elective_subjects' => 'nullable|array',
            'elective_subjects.*' => 'exists:subjects,id',
        ]);

        $track = CbcTrack::create([
            'cbc_pathway_id' => $validated['cbc_pathway_id'],
            'name' => $validated['name'],
        ]);

        // Attach compulsory subjects
        foreach ($validated['compulsory_subjects'] ?? [] as $subjectId) {
            CbcTrackSubject::create([
                'cbc_track_id' => $track->id,
                'subject_id' => $subjectId,
                'is_compulsory' => true,
            ]);
        }

        // Attach elective (optional) subjects
        foreach ($validated['elective_subjects'] ?? [] as $subjectId) {
            CbcTrackSubject::create([
                'cbc_track_id' => $track->id,
                'subject_id' => $subjectId,
                'is_compulsory' => false,
            ]);
        }

        return redirect()->back()->with('success', 'Track created with subjects.');
    }

    public function destroyTrack(CbcTrack $track)
    {
        $track->delete();

        return redirect()->back()->with('success', 'Track deleted successfully.');
    }
}
