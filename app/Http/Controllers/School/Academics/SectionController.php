<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SectionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Section::with(['schoolClass', 'coordinator.user'])->select('sections.*');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('class_name', function ($row) {
                    return $row->schoolClass->name ?? 'N/A';
                })
                ->addColumn('coordinator', function ($row) {
                    if ($row->coordinator) {
                        return '<span class="badge badge-info">' . e($row->coordinator->user->full_name ?? 'N/A') . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.sections.edit', $row->id) . '" class="btn btn-xs btn-info mr-1">Edit</a>';
                    $btn .= '<form action="' . route('school.sections.destroy', $row->id) . '" method="POST" class="d-inline">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')">Delete</button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['coordinator', 'actions'])
                ->make(true);
        }

        return view('school.academics.sections.index');
    }

    public function create()
    {
        // Fetch all classes to populate the dropdown
        $classes = SchoolClass::orderedByLevel()->get();
        $staffs = Staff::select('id', 'user_id', 'school_id', 'staff_id_card')->with('user:id,name')->get();
        return view('school.academics.sections.create', compact('classes', 'staffs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'coordinator_id' => 'nullable|exists:staff,id',
        ]);

        $sectionNames = array_map('trim', explode(',', $request->name));
        $createdCount = 0;

        foreach ($sectionNames as $name) {
            if (!empty($name)) {
                // updateOrCreate, not firstOrCreate: with firstOrCreate the
                // in-charge was silently discarded whenever the section already
                // existed, while the page still reported success.
                Section::updateOrCreate(
                    [
                        'name' => $name,
                        'school_class_id' => $request->school_class_id,
                    ],
                    [
                        'coordinator_id' => $request->coordinator_id,
                    ]
                );
                $createdCount++;
            }
        }

        $message = $createdCount > 1
            ? "{$createdCount} " . terms('section', lower: true) . " generated successfully."
            : term('section') . ' created successfully.';
        
        return redirect()->route('school.sections.index')->with('success', $message);
    }

    public function edit(Section $section)
    {
        // Fetch all classes for the dropdown
        $classes = SchoolClass::orderedByLevel()->get();
        $staffs = Staff::select('id', 'user_id', 'school_id', 'staff_id_card')->with('user:id,name')->get();
        return view('school.academics.sections.edit', compact('section', 'classes', 'staffs'));
    }

    public function update(Request $request, Section $section)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'coordinator_id' => 'nullable|exists:staff,id',
        ]);
        $section->update($request->only('name', 'school_class_id', 'coordinator_id'));
        return redirect()->route('school.sections.index')->with('success', term('section') . ' updated successfully.');
    }

    public function destroy(Section $section)
    {
        // Check for students enrolled in this section
        $studentCount = $section->students()->count();
        if ($studentCount > 0) {
            return redirect()->route('school.sections.index')
                ->with('error', "Cannot delete \"{$section->name}\" — {$studentCount} student(s) are enrolled. Transfer or remove them first.");
        }

        // Check for timetable entries
        $timetableCount = \App\Models\Timetable::where('section_id', $section->id)->count();
        if ($timetableCount > 0) {
            return redirect()->route('school.sections.index')
                ->with('error', "Cannot delete \"{$section->name}\" — it has {$timetableCount} timetable entries. Clear the timetable first.");
        }

        $section->delete();
        return redirect()->route('school.sections.index')->with('success', term('section') . ' deleted successfully.');
    }
}
