<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Designation::where('school_id', Auth::user()->school_id);
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('actions', function ($row) {
                    $btn = '<button type="button" class="tpl-icon-btn edit-btn" title="Edit" data-id="'.$row->id.'" data-name="'.e($row->name).'"><i class="fas fa-pen"></i></button>';
                    $btn .= ' <form action="'.route('school.designations.destroy', $row).'" method="POST" class="d-inline m-0">'.csrf_field().method_field('DELETE').'<button type="submit" class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm(\'Are you sure?\')"><i class="fas fa-trash"></i></button></form>';
                    return $btn;
                })
                ->rawColumns(['actions'])
                ->make(true);
        }
        return view('school.human-resource.designations.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('designations')->where('school_id', Auth::user()->school_id),
            ],
        ]);

        Designation::create([
            'school_id' => Auth::user()->school_id,
            'name' => $validated['name'],
        ]);

        return redirect()->back()->with('success', 'Designation created successfully.');
    }

    public function update(Request $request, Designation $designation)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('designations')->where('school_id', Auth::user()->school_id)->ignore($designation->id),
            ],
        ]);
        
        $designation->update($validated);

        return redirect()->back()->with('success', 'Designation updated successfully.');
    }

    public function destroy(Designation $designation)
    {
        // H2: Prevent deletion if any staff member is assigned to this designation
        if (\App\Models\Staff::where('designation', $designation->name)->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this designation — staff members are still assigned to it.');
        }

        $designation->delete();
        return redirect()->back()->with('success', 'Designation deleted successfully.');
    }
}