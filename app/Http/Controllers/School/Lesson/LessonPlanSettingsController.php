<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\DepartmentHead;
use App\Models\LessonPlanSetting;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin configuration for the Lesson Planner: the toggleable HOD review step,
 * the department → head mapping that routes plans, the weekly-reminder schedule,
 * and the submission deadline. All per-school (one lesson_plan_settings row).
 */
class LessonPlanSettingsController extends Controller
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function index(): View
    {
        $schoolId = Auth::user()->school_id;

        $settings = LessonPlanSetting::firstOrNew(['school_id' => $schoolId]);

        $departmentHeads = DepartmentHead::with('head.user')->orderBy('department')->get();

        // Distinct, non-empty department labels already used on staff records.
        $departments = Staff::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $staff = Staff::with('user')->get()
            ->sortBy(fn ($s) => $s->user->name ?? '')
            ->values();

        return view('school.lesson-plans.settings.index', [
            'settings'        => $settings,
            'departmentHeads' => $departmentHeads,
            'departments'     => $departments,
            'staff'           => $staff,
            'days'            => self::DAYS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reminder_day'             => ['required', Rule::in(self::DAYS)],
            'reminder_time'            => ['required', 'date_format:H:i'],
            'submission_deadline_day'  => ['required', Rule::in(self::DAYS)],
            'submission_deadline_time' => ['required', 'date_format:H:i'],
        ]);

        $data['hod_step_enabled']        = $request->boolean('hod_step_enabled');
        $data['reminder_enabled']        = $request->boolean('reminder_enabled');
        $data['allow_edit_after_submit'] = $request->boolean('allow_edit_after_submit');

        LessonPlanSetting::updateOrCreate(
            ['school_id' => Auth::user()->school_id],
            $data
        );

        return redirect()->route('school.lesson-plans.settings.index')
            ->with('success', 'Lesson Planner settings saved.');
    }

    public function storeDepartmentHead(Request $request): RedirectResponse
    {
        $schoolId = Auth::user()->school_id;

        $data = $request->validate([
            'department'    => ['required', 'string', 'max:255'],
            'head_staff_id' => ['required', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
        ]);

        DepartmentHead::updateOrCreate(
            ['school_id' => $schoolId, 'department' => $data['department']],
            ['head_staff_id' => $data['head_staff_id']]
        );

        return redirect()->route('school.lesson-plans.settings.index')
            ->with('success', "Head assigned for the “{$data['department']}” department.");
    }

    public function destroyDepartmentHead(DepartmentHead $departmentHead): RedirectResponse
    {
        // Auto-scoped to the current school via BelongsToSchool; guard anyway.
        abort_unless((int) $departmentHead->school_id === (int) Auth::user()->school_id, 403);

        $departmentHead->delete();

        return redirect()->route('school.lesson-plans.settings.index')
            ->with('success', 'Department head mapping removed.');
    }
}
