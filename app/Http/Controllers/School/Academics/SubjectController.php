<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject; // Make sure this is imported
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SubjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Subject::query();

            // Map class id → name once so the per-row "Available For" cell never
            // fires a query inside the loop.
            $classNames = SchoolClass::orderedByLevel()->pluck('name', 'id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('type', function ($row) {
                    if ($row->type == 'elective') {
                        return '<span class="badge badge-warning">Elective</span>';
                    }
                    return '<span class="badge badge-success">Compulsory</span>';
                })
                ->addColumn('available_for', function ($row) use ($classNames) {
                    $ids = $row->applicable_class_ids;

                    // Empty = available everywhere (the default).
                    if (empty($ids)) {
                        return '<span class="badge badge-light border text-muted">All ' . e(terms('class', lower: true)) . '</span>';
                    }

                    $chips = collect($ids)
                        ->map(fn ($id) => $classNames[$id] ?? null)
                        ->filter()
                        ->map(fn ($name) => '<span class="badge badge-info mr-1 mb-1">' . e($name) . '</span>');

                    return $chips->isEmpty()
                        ? '<span class="text-muted">—</span>'
                        : $chips->implode(' ');
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.subjects.edit', $row->id) . '" class="btn btn-xs btn-info mr-1">Edit</a>';
                    $btn .= '<form action="' . route('school.subjects.destroy', $row->id) . '" method="POST" class="d-inline">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')">Delete</button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['type', 'available_for', 'actions'])
                ->make(true);
        }

        return view('school.academics.subjects.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.academics.subjects.create', compact('classes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject_code' => 'nullable|string|max:50',
            'type' => 'required|in:compulsory,elective',
            'elective_group_name' => 'nullable|required_if:type,elective|string|max:255',
            'applicable_class_ids' => 'nullable|array',
            'applicable_class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $data = $request->only(['name', 'subject_code', 'type', 'elective_group_name']);
        $data['applicable_class_ids'] = $this->normalizeApplicableClasses($request);

        Subject::create($data);

        return redirect()->route('school.subjects.index')->with('success', term('subject') . ' created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Subject $subject): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('school.subjects.edit', $subject);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Subject $subject)
    {
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.academics.subjects.edit', compact('subject', 'classes'));
    }

    /**
     * Update the specified resource in storage.
     */
    // 👇 CHANGE THIS LINE
    public function update(Request $request, Subject $subject)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject_code' => 'nullable|string|max:50',
            'type' => 'required|in:compulsory,elective',
            'elective_group_name' => 'nullable|required_if:type,elective|string|max:255',
            'applicable_class_ids' => 'nullable|array',
            'applicable_class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $data = $request->only(['name', 'subject_code', 'type', 'elective_group_name']);
        $data['applicable_class_ids'] = $this->normalizeApplicableClasses($request);

        $subject->update($data);

        return redirect()->route('school.subjects.index')->with('success', term('subject') . ' updated successfully.');
    }

    /**
     * Turn the submitted class checkboxes into a clean array of ints, or NULL
     * when none are ticked (NULL = available to all classes). Kept private so
     * store() and update() share exactly one normalisation rule.
     */
    private function normalizeApplicableClasses(Request $request): ?array
    {
        $ids = collect($request->input('applicable_class_ids', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return empty($ids) ? null : $ids;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subject $subject)
    {
        // Check for class assignments
        $classCount = $subject->schoolClasses()->count();
        if ($classCount > 0) {
            return redirect()->route('school.subjects.index')
                ->with('error', "Cannot delete \"{$subject->name}\" — it is assigned to {$classCount} " . term('class', lower: true) . "(es). Remove assignments first.");
        }

        // Check for timetable entries
        $timetableCount = \App\Models\Timetable::where('subject_id', $subject->id)->count();
        if ($timetableCount > 0) {
            return redirect()->route('school.subjects.index')
                ->with('error', "Cannot delete \"{$subject->name}\" — it has {$timetableCount} timetable entries. Clear the timetable first.");
        }

        // Check for exam marks
        $markCount = \App\Models\ExamMark::whereHas('distribution', fn($q) => $q->where('subject_id', $subject->id))->count();
        if ($markCount > 0) {
            return redirect()->route('school.subjects.index')
                ->with('error', "Cannot delete \"{$subject->name}\" — it has {$markCount} exam mark entries. Remove exam data first.");
        }

        $subject->delete();
        return redirect()->route('school.subjects.index')->with('success', term('subject') . ' deleted successfully.');
    }
}
