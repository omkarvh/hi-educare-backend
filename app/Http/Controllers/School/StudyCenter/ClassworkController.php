<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Models\Classwork;
use App\Models\SchoolClass;
use App\Models\Staff;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ClassworkController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    /**
     * Returns the Staff record when the current user is a class teacher who must be
     * restricted to their own classes/entries, or null for school admins (full rights).
     */
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    /** Classes the current user may pick — all for admins, only allotted for teachers. */
    private function selectableClasses(?Staff $staff)
    {
        if ($staff) {
            return SchoolClass::whereIn('id', $staff->getAllottedClassIds())->orderedByLevel()->get();
        }
        return SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
    }

    /** Abort if a restricted teacher tries to touch another teacher's entry. */
    private function authorizeOwnership(Classwork $classwork): void
    {
        $staff = $this->restrictedStaff();
        if ($staff && (int) $classwork->staff_id !== (int) $staff->id) {
            abort(403, 'You can only manage your own classwork / logbook entries.');
        }
    }

    public function index(Request $request): View
    {
        $classes = $this->selectableClasses($this->restrictedStaff());
        $showAll = $request->query('session') === 'all';
        return view('school.study-center.classwork.index', compact('classes', 'showAll'));
    }

    public function getData(Request $request): JsonResponse
    {
        $query = Classwork::with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->where('school_id', Auth::user()->school_id);

        if ($window = $this->sessionWindow($request)) {
            $query->whereBetween('date', $window);
        }

        // Teachers only ever see their own entries.
        if ($staff = $this->restrictedStaff()) {
            $query->where('staff_id', $staff->id);
        }

        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }
        
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        return DataTables::of($query)
            ->addColumn('class_section', function ($classwork) {
                return ($classwork->schoolClass->name ?? 'N/A') . ' - ' . ($classwork->section->name ?? 'N/A');
            })
            ->editColumn('date', function ($classwork) {
                return $classwork->date ? $classwork->date->format('d M, Y') : 'N/A';
            })
            ->editColumn('type', function ($classwork) {
                $badges = [
                    'classwork' => 'primary',
                    'logbook' => 'info',
                    'notes' => 'success'
                ];
                $color = $badges[$classwork->type] ?? 'secondary';
                return '<span class="badge badge-' . $color . ' px-2 py-1">' . ucfirst($classwork->type) . '</span>';
            })
            ->addColumn('teacher', function ($classwork) {
                return $classwork->staff->user->name ?? 'N/A';
            })
            ->addColumn('actions', function ($classwork) {
                $editUrl = route('school.study-center.classwork.edit', $classwork);
                $deleteUrl = route('school.study-center.classwork.destroy', $classwork);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <div class="d-flex">
                        <a href="' . $editUrl . '" class="btn btn-sm btn-primary mr-2" title="Edit"><i class="fas fa-edit"></i></a>
                        <form action="' . $deleteUrl . '" method="POST" onsubmit="return confirm(\'Are you sure you want to delete this record?\')" class="m-0 p-0">
                            ' . $csrf . '
                            ' . $method . '
                            <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </div>
                ';
            })
            ->rawColumns(['type', 'actions'])
            ->make(true);
    }

    public function create(): View
    {
        $staff = $this->restrictedStaff();
        $classes = $this->selectableClasses($staff);
        $teachers = $staff ? collect([$staff->load('user')]) : Staff::with('user')->get();
        $isTeacher = (bool) $staff;
        $currentStaffId = optional($staff)->id;
        return view('school.study-center.classwork.create', compact('classes', 'teachers', 'isTeacher', 'currentStaffId'));
    }

    /**
     * Validation rules with tenant-scoped foreign keys (the referenced class/section/
     * subject/staff must belong to the current school). For teachers, staff_id is forced
     * to themselves so it is not accepted from the request.
     */
    private function rules(bool $isTeacher): array
    {
        $schoolId = Auth::user()->school_id;

        $rules = [
            'school_class_id' => ['required', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'section_id'      => ['required', Rule::exists('sections', 'id')->where('school_id', $schoolId)],
            'subject_id'      => [Rule::requiredIf(fn () => request('type') !== 'logbook'), 'nullable', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'type'            => 'required|in:classwork,logbook,notes',
            'date'            => 'required|date',
            'topic'           => 'required|string|max:255',
            'content'         => 'nullable|string',
            'file'            => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,zip|max:10240',
        ];

        if (!$isTeacher) {
            // Admins choose the teacher; it must belong to this school.
            $rules['staff_id'] = ['required', Rule::exists('staff', 'id')->where('school_id', $schoolId)];
        }

        return $rules;
    }

    /**
     * For a restricted teacher: force staff_id to self and ensure the class/section is
     * within their allotment. Returns an error string, or null when allowed.
     */
    private function applyTeacherScope(?Staff $staff, array &$validated): ?string
    {
        if (!$staff) {
            return null;
        }

        $validated['staff_id'] = $staff->id;

        $allowedClass = $staff->getAllottedClassIds()->contains((int) $validated['school_class_id']);
        $allowedSection = $staff->getAllottedSectionIds()->contains((int) $validated['section_id']);

        if (!$allowedClass || !$allowedSection) {
            return 'You can only add entries for classes and sections assigned to you.';
        }

        return null;
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = $this->restrictedStaff();
        $validated = $request->validate($this->rules((bool) $staff));

        if ($error = $this->applyTeacherScope($staff, $validated)) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $validated['school_id'] = Auth::user()->school_id;

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('classwork_attachments', 'public');
            $validated['attachments'] = [$path];
        } else {
            $validated['attachments'] = [];
        }

        try {
            Classwork::create($validated);
        } catch (\Exception $e) {
            \Log::error('Failed to create classwork: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'An error occurred while creating the entry.');
        }

        return redirect()->route('school.study-center.classwork.index')->with('success', 'Classwork/Logbook entry created successfully.');
    }

    public function edit(Classwork $classwork): View
    {
        $this->authorizeOwnership($classwork);

        $staff = $this->restrictedStaff();
        $classes = $this->selectableClasses($staff);
        $teachers = $staff ? collect([$staff->load('user')]) : Staff::with('user')->get();
        $isTeacher = (bool) $staff;
        $currentStaffId = optional($staff)->id;
        return view('school.study-center.classwork.edit', compact('classwork', 'classes', 'teachers', 'isTeacher', 'currentStaffId'));
    }

    public function update(Request $request, Classwork $classwork): RedirectResponse
    {
        $this->authorizeOwnership($classwork);

        $staff = $this->restrictedStaff();
        $validated = $request->validate($this->rules((bool) $staff));

        if ($error = $this->applyTeacherScope($staff, $validated)) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        if ($request->hasFile('file')) {
            // Delete old attachments
            if (is_array($classwork->attachments)) {
                foreach ($classwork->attachments as $oldPath) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                }
            }
            $path = $request->file('file')->store('classwork_attachments', 'public');
            $validated['attachments'] = [$path];
        } else {
            $validated['attachments'] = $classwork->attachments ?? [];
        }

        try {
            $classwork->update($validated);
        } catch (\Exception $e) {
            \Log::error('Failed to update classwork: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'An error occurred while updating the entry.');
        }

        return redirect()->route('school.study-center.classwork.index')->with('success', 'Classwork/Logbook entry updated successfully.');
    }

    public function destroy(Classwork $classwork): RedirectResponse
    {
        $this->authorizeOwnership($classwork);

        try {
            if (is_array($classwork->attachments)) {
                foreach ($classwork->attachments as $path) {
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
            }
            $classwork->delete();
        } catch (\Exception $e) {
            \Log::error('Failed to delete classwork: ' . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while deleting the entry.');
        }

        return redirect()->route('school.study-center.classwork.index')->with('success', 'Classwork/Logbook entry deleted successfully.');
    }
}
