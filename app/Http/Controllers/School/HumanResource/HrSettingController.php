<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HrSettingController extends Controller
{
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(WorkingDayCalculator $workingDayCalculator)
    {
        $this->workingDayCalculator = $workingDayCalculator;
    }

    /**
     * Show the HR/Payroll settings form.
     */
    public function index(): \Illuminate\View\View
    {
        $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);

        // Preview: calculate working days for current month
        $startDate = Carbon::now()->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();
        $preview = $this->workingDayCalculator->calculate($school, $startDate, $endDate);

        return view('school.human-resource.settings.index', compact('school', 'preview'));
    }

    /**
     * AJAX endpoint: calculate working days between two dates for leave preview.
     */
    public function preview(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);

        $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        $result = $this->workingDayCalculator->calculate($school, $startDate, $endDate);

        // The calculator returns total working days for the range; for leave requests
        // we need the count of working days within the selected span (inclusive).
        $totalDaysInRange = (int) $startDate->diffInDays($endDate) + 1;
        $nonWorkingDays = count($result['weekly_off_dates']) + count($result['holiday_dates']);
        $workingDays = max(0, $totalDaysInRange - $nonWorkingDays);

        return response()->json([
            'success'      => true,
            'working_days' => $workingDays,
        ]);
    }

    /**
     * Update weekly off and Saturday pattern settings.
     */
    public function update(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'weekly_off_days'  => 'nullable|array',
            'weekly_off_days.*' => 'string|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'saturday_pattern' => 'required|string|in:none,all,1st_3rd,2nd_4th,last',
        ]);

        $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);

        // Remove Saturday from weekly_off_days if a pattern is being used
        $weeklyOffDays = $validated['weekly_off_days'] ?? [];
        if ($validated['saturday_pattern'] !== 'none') {
            $weeklyOffDays = array_values(array_filter($weeklyOffDays, fn(string $day): bool => $day !== 'Saturday'));
        }

        $school->update([
            'weekly_off_days'  => $weeklyOffDays,
            'saturday_pattern' => $validated['saturday_pattern'],
        ]);

        return redirect()->route('school.hr-settings.index')
            ->with('success', 'Working day settings updated successfully.');
    }
}
