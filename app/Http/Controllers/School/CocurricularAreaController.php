<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\CocurricularArea;
use App\Models\SchoolClass;
use Illuminate\Http\Request;

class CocurricularAreaController extends Controller
{
    public function index()
    {
        $cocurricularAreas = CocurricularArea::with('schoolClasses')->get();
        return view('school.cocurricular.index', compact('cocurricularAreas'));
    }

    public function create()
    {
        $classes = SchoolClass::orderedByLevel()->get();
        return view('school.cocurricular.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'exists:school_classes,id',
        ]);

        $area = CocurricularArea::create(['name' => $request->name]);

        if ($request->filled('class_ids')) {
            $area->schoolClasses()->sync($request->class_ids);
        }

        return redirect()->route('school.cocurricular-areas.index')->with('success', 'Cocurricular Area created successfully.');
    }

    public function edit(CocurricularArea $cocurricularArea)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $assignedClassIds = $cocurricularArea->schoolClasses()->pluck('school_classes.id')->toArray();
        return view('school.cocurricular.edit', compact('cocurricularArea', 'classes', 'assignedClassIds'));
    }

    public function update(Request $request, CocurricularArea $cocurricularArea)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'exists:school_classes,id',
        ]);

        $cocurricularArea->update(['name' => $request->name]);
        $cocurricularArea->schoolClasses()->sync($request->class_ids ?? []);

        return redirect()->route('school.cocurricular-areas.index')->with('success', 'Cocurricular Area updated successfully.');
    }

    public function destroy(CocurricularArea $cocurricularArea)
    {
        if (\App\Models\StudentCocurricularGrade::where('cocurricular_area_id', $cocurricularArea->id)->exists()) {
            return redirect()->route('school.cocurricular-areas.index')
                ->with('error', 'Cannot delete this area because student grades are linked to it. Remove student grades first.');
        }

        $cocurricularArea->delete();
        return redirect()->route('school.cocurricular-areas.index')->with('success', 'Cocurricular Area deleted successfully.');
    }
}
