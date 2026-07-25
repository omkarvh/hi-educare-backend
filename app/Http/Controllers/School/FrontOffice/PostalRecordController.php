<?php
namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\PostalRecord;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PostalRecordController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = PostalRecord::latest();

            if ($window = $this->sessionWindow($request)) {
                $data->whereBetween('date', $window);
            }
            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('type', function ($row) {
                    $badgeClass = $row->type === 'dispatch' ? 'primary' : 'success';
                    return '<span class="badge badge-' . $badgeClass . '">' . ucfirst($row->type) . '</span>';
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.front-office.postal-records.edit', $row) . '" class="btn btn-xs btn-primary mr-1"><i class="fas fa-edit"></i></a>';
                    $btn .= '<form action="' . route('school.front-office.postal-records.destroy', $row) . '" method="POST" class="d-inline">
                                ' . csrf_field() . method_field('DELETE') . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['type', 'actions'])
                ->make(true);
        }
        return view('school.front-office.postal-records.index', [
            'showAll' => $request->query('session') === 'all',
        ]);
    }

    public function create()
    {
        return view('school.front-office.postal-records.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:dispatch,receive',
            'from_name' => 'required|string|max:255',
            'to_name' => 'required|string|max:255',
            'to_address' => 'required|string',
            'reference_number' => 'nullable|string|max:255',
            'date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $record = new PostalRecord($validated);
        // school_id is auto-set by BelongsToSchool trait
        $record->save();

        return redirect()->route('school.front-office.postal-records.index')->with('success', 'Postal record saved successfully.');
    }

    public function edit(PostalRecord $postalRecord)
    {
        return view('school.front-office.postal-records.edit', ['record' => $postalRecord]);
    }

    public function update(Request $request, PostalRecord $postalRecord)
    {
        $validated = $request->validate([
            'type' => 'required|in:dispatch,receive',
            'from_name' => 'required|string|max:255',
            'to_name' => 'required|string|max:255',
            'to_address' => 'required|string',
            'reference_number' => 'nullable|string|max:255',
            'date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $postalRecord->update($validated);

        return redirect()->route('school.front-office.postal-records.index')->with('success', 'Postal record updated successfully.');
    }

    public function destroy(PostalRecord $postalRecord)
    {
        $postalRecord->delete();
        return redirect()->route('school.front-office.postal-records.index')->with('success', 'Postal record deleted successfully.');
    }
}