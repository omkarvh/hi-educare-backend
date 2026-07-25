<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use App\Models\School;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Calculates actual working days for a given month/year by excluding:
 *   1. School-defined weekly off days (e.g. Sunday)
 *   2. Saturday patterns (all off, 1st & 3rd off, 2nd & 4th off, none)
 *   3. Holidays from Event calendar (filtered by applies_to for staff context)
 *
 * This service is consumed by:
 *   - PayrollController::generate() — for pro-rata salary calculation
 *   - StaffAttendanceController — for accurate member stats
 */
class WorkingDayCalculator
{
    /**
     * Calculate the working-day breakdown for staff payroll / attendance.
     *
     * @return array{
     *     total_days_in_month: int,
     *     weekly_offs: int,
     *     holidays: int,
     *     working_days: int,
     *     holiday_dates: list<string>,
     *     weekly_off_dates: list<string>
     * }
     */
    public function calculate(School $school, Carbon $startDate, Carbon $endDate): array
    {
        $totalDaysInMonth = $startDate->daysInMonth;

        // 1. Determine weekly off dates (Sundays + Saturday pattern)
        $weeklyOffDates = $this->getAllWeeklyOffDates($school, $startDate, $endDate);

        // 2. Fetch staff-applicable holiday dates from Event calendar
        $holidayDates = $this->getStaffHolidayDates($school, $startDate, $endDate);

        // 3. Remove overlap: a holiday on a weekly off should not be double-counted
        $uniqueHolidayDates = array_values(array_diff($holidayDates, $weeklyOffDates));

        // 4. Calculate actual working days
        $weeklyOffs = count($weeklyOffDates);
        $holidays = count($uniqueHolidayDates);
        $workingDays = max(0, $totalDaysInMonth - $weeklyOffs - $holidays);

        return [
            'total_days_in_month' => $totalDaysInMonth,
            'weekly_offs'         => $weeklyOffs,
            'holidays'            => $holidays,
            'working_days'        => $workingDays,
            'holiday_dates'       => $uniqueHolidayDates,
            'weekly_off_dates'    => $weeklyOffDates,
        ];
    }

    /**
     * Combine regular weekly offs (Sunday etc.) with Saturday pattern.
     *
     * @return list<string> Y-m-d formatted dates
     */
    private function getAllWeeklyOffDates(School $school, Carbon $startDate, Carbon $endDate): array
    {
        $dates = [];
        $period = CarbonPeriod::create($startDate, $endDate);

        // 1. Get configured weekly off days (default: Sunday only)
        $weeklyOffDayNames = $this->getWeeklyOffDays($school);

        // 2. Get Saturday pattern
        $saturdayPattern = $school->saturday_pattern ?? 'none';

        foreach ($period as $date) {
            $dayName = $date->format('l');

            // Regular weekly offs (but skip Saturday — handled by pattern below)
            if ($dayName !== 'Saturday' && in_array($dayName, $weeklyOffDayNames, true)) {
                $dates[] = $date->format('Y-m-d');
                continue;
            }

            // Saturday pattern logic
            if ($dayName === 'Saturday') {
                // If Saturday is already in weekly_off_days, treat as all-off
                if (in_array('Saturday', $weeklyOffDayNames, true)) {
                    $dates[] = $date->format('Y-m-d');
                    continue;
                }

                // Otherwise use the saturday_pattern setting
                if ($this->isSaturdayOff($date, $saturdayPattern)) {
                    $dates[] = $date->format('Y-m-d');
                }
            }
        }

        return $dates;
    }

    /**
     * Determine if a specific Saturday is off based on the school's pattern.
     *
     * Patterns:
     *   - 'none'     → No Saturdays off (default)
     *   - 'all'      → Every Saturday off
     *   - '1st_3rd'  → 1st and 3rd Saturday of the month off
     *   - '2nd_4th'  → 2nd and 4th Saturday of the month off
     *   - 'last'     → Last Saturday of the month off
     */
    private function isSaturdayOff(Carbon $date, string $pattern): bool
    {
        if ($pattern === 'none') {
            return false;
        }

        if ($pattern === 'all') {
            return true;
        }

        if ($pattern === 'last') {
            // The last Saturday is the one where the next Saturday falls in another month
            return $date->copy()->addDays(7)->month !== $date->month;
        }

        // Calculate which Saturday of the month this is (1st, 2nd, 3rd, 4th, 5th)
        $weekNumber = (int) ceil($date->day / 7);

        if ($pattern === '1st_3rd') {
            return in_array($weekNumber, [1, 3], true);
        }

        if ($pattern === '2nd_4th') {
            return in_array($weekNumber, [2, 4], true);
        }

        return false;
    }

    /**
     * Get the configured weekly off day names for a school.
     * Falls back to ['Sunday'] if not configured.
     *
     * @return list<string>
     */
    private function getWeeklyOffDays(School $school): array
    {
        $configured = $school->weekly_off_days;

        if (empty($configured) || !is_array($configured)) {
            return ['Sunday'];
        }

        return $configured;
    }

    /**
     * Get holiday dates from the Event calendar that apply to STAFF.
     *
     * Filters by applies_to:
     *   - 'all' → holiday applies to everyone (staff included)
     *   - 'staff_only' → holiday only for staff
     *   - 'students_only' → EXCLUDED — staff are working on these days
     *
     * @return list<string> Y-m-d formatted dates (de-duplicated)
     */
    private function getStaffHolidayDates(School $school, Carbon $startDate, Carbon $endDate): array
    {
        $holidays = Event::where('school_id', $school->id)
            ->where('type', 'holiday')
            ->whereIn('applies_to', ['all', 'staff_only'])
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where('start_date', '<=', $endDate)
                      ->where('end_date', '>=', $startDate);
            })
            ->get();

        $dates = [];

        foreach ($holidays as $holiday) {
            // Clamp the holiday range to our payroll month boundaries
            $hStart = Carbon::parse($holiday->start_date)->max($startDate);
            $hEnd = Carbon::parse($holiday->end_date)->min($endDate);

            $period = CarbonPeriod::create($hStart, $hEnd);
            foreach ($period as $date) {
                $dates[] = $date->format('Y-m-d');
            }
        }

        // De-duplicate (overlapping holiday events)
        return array_values(array_unique($dates));
    }
}
