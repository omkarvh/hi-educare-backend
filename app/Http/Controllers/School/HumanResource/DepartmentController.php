<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Department::where('school_id', Auth::user()->school_id);
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('actions', function ($row) {
                    $btn = '<button type="button" class="tpl-icon-btn edit-btn" title="Edit" data-id="'.$row->id.'" data-name="'.e($row->name).'"><i class="fas fa-pen"></i></button>';
                    $btn .= ' <form action="'.route('school.departments.destroy', $row).'" method="POST" class="d-inline m-0">'.csrf_field().method_field('DELETE').'<button type="submit" class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></button></form>';
                    return $btn;
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
        return view('school.human-resource.departments.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where('school_id', Auth::user()->school_id),
            ],
        ]);

        Department::create([
            'school_id' => Auth::user()->school_id,
            'name' => $validated['name'],
        ]);

        return redirect()->back()->with('success', 'Department created successfully.');
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where('school_id', Auth::user()->school_id)->ignore($department->id),
            ],
        ]);
        
        $department->update($validated);

        return redirect()->back()->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        // H1: Prevent deletion if any staff member is assigned to this department
        if (\App\Models\Staff::where('department', $department->name)->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this department — staff members are still assigned to it.');
        }

        $department->delete();
        return redirect()->back()->with('success', 'Department deleted successfully.');
    }
}