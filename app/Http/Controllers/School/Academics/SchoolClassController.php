<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SchoolClassController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

            // orderedByLevel() is the base order so the list matches the order the
            // rest of the app (dropdowns, reports, dashboards) shows classes in,
            // and so a drag-reorder is immediately visible here. The blade sends
            // no DataTables `order` param, which is what lets this survive — if
            // the user clicks a column header, Yajra overrides it, as expected.
            $query = SchoolClass::with('coordinator.user')
                ->select('school_classes.*')
                ->orderedByLevel()
                ->withCount(['studentSessions as students_count' => function ($query) use ($currentSessionId) {
                    if ($currentSessionId) {
                        $query->where('academic_session_id', $currentSessionId);
                    }
                }]);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('coordinator', function ($row) {
                    if ($row->coordinator) {
                        return '<span class="badge badge-info">' . ($row->coordinator->user->full_name ?? 'N/A') . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.classes.edit', $row->id) . '" class="btn btn-xs btn-info mr-1">Edit</a>';
                    $btn .= '<form action="' . route('school.classes.destroy', $row->id) . '" method="POST" class="d-inline">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')">Delete</button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['coordinator', 'actions'])
                ->make(true);
        }

        // Staffs might be used in a modal or filter, keeping it for now if needed,
        // though index.blade doesn't seem to use it currently.
        $staffs = Staff::select('id', 'user_id', 'school_id', 'designation')->with('user:id,name')->get();

        // Backs the reorder modal. Loaded with the page rather than fetched on
        // open: it's one row per class (14 at the largest school here), so an
        // extra endpoint and round-trip would cost more than the query does.
        $orderedClasses = SchoolClass::orderedByLevel()->get(['id', 'name']);

        return view('school.academics.classes.index', compact('staffs', 'orderedClasses'));
    }

    public function create()
    {
        $staffs = Staff::select('id', 'user_id', 'school_id', 'designation')->with('user:id,name')->get();
        return view('school.academics.classes.create', compact('staffs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'coordinator_id' => 'nullable|exists:staff,id',
        ]);

        // sort_order is NULL for a school still on the name heuristic, so a new
        // "Class VI" slots into its natural place instead of being pinned to the
        // end. It's max+1 only once the school has opted into explicit ordering.
        // See SchoolClass::nextSortOrder().
        SchoolClass::create($request->only('name', 'coordinator_id') + [
            'sort_order' => SchoolClass::nextSortOrder((int) Auth::user()->school_id),
        ]);

        return redirect()->route('school.classes.index')->with('success', term('class') . ' created successfully.');
    }

    /**
     * Persist an explicit drag-order for this school's classes.
     *
     * Requires the posted id list to be the school's COMPLETE set of classes,
     * not a subset. That is the invariant the whole feature rests on: every row
     * for the school ends up with a non-NULL sort_order in one transaction, so
     * the mixed NULL/non-NULL state — where COALESCE would interleave explicit
     * ranks with heuristic ranks and produce nonsense — is unreachable.
     *
     * A stale tab (posting a list from before another admin added a class) is
     * the realistic way to send a subset, and it is rejected with 409 rather
     * than silently writing a partial order.
     */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order'   => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer'],
        ]);

        $posted = array_map('intval', $data['order']);

        if (count($posted) !== count(array_unique($posted))) {
            return response()->json(['message' => 'Duplicate ' . terms('class', lower: true) . ' in the submitted order.'], 422);
        }

        // SchoolScope constrains this to the caller's school, so ids belonging to
        // another tenant simply won't appear here and the count check below fails.
        $owned = SchoolClass::pluck('id')->map(fn ($id) => (int) $id)->all();

        if (array_diff($posted, $owned) !== [] || array_diff($owned, $posted) !== []) {
            return response()->json([
                'message' => 'This list is out of date — the ' . terms('class', lower: true) . ' changed while you were reordering. Reload and try again.',
            ], 409);
        }

        // One UPDATE per class. At the natural size of this table (one row per
        // class per school; the largest school here has 14) a bulk CASE update
        // would trade real clarity for an unmeasurable gain.
        DB::transaction(function () use ($posted) {
            foreach ($posted as $position => $id) {
                SchoolClass::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return response()->json(['message' => term('class') . ' order saved.']);
    }

    public function edit(SchoolClass $class)
    {
        $staffs = Staff::select('id', 'user_id', 'school_id', 'designation')->with('user:id,name')->get();
        return view('school.academics.classes.edit', compact('class', 'staffs'));
    }

    public function update(Request $request, SchoolClass $class)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'coordinator_id' => 'nullable|exists:staff,id',
        ]);

        $class->update($request->only('name', 'coordinator_id'));
        return redirect()->route('school.classes.index')->with('success', term('class') . ' updated successfully.');
    }

    public function destroy(SchoolClass $class)
    {
        // Check for linked sections
        $sectionCount = $class->sections()->count();
        if ($sectionCount > 0) {
            return redirect()->route('school.classes.index')
                ->with('error', "Cannot delete \"{$class->name}\" — it has {$sectionCount} " . term('section', lower: true) . "(s). Delete or reassign them first.");
        }

        // Check for assigned subjects
        $subjectCount = $class->subjects()->count();
        if ($subjectCount > 0) {
            return redirect()->route('school.classes.index')
                ->with('error', "Cannot delete \"{$class->name}\" — it has {$subjectCount} " . term('subject', lower: true) . "(s) assigned. Remove assignments first.");
        }

        $class->delete();
        return redirect()->route('school.classes.index')->with('success', term('class') . ' deleted successfully.');
    }
}
