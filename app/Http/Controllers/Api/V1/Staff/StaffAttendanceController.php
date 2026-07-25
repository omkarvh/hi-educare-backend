<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StaffAttendanceController extends Controller
{
    /**
     * Get staff list with attendance for a specific date.
     */
    public function index(Request $request)
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'school_id' => 'nullable|exists:schools,id', // Optional for superadmins
        ]);

        $date = $request->date;
        $user = $request->user();
        
        // If superadmin, use provided school_id or default to the user's school_id
        $schoolId = $user->user_type === 'superadmin' ? ($request->school_id ?? $user->school_id) : $user->school_id;

        if (!$schoolId) {
            return response()->json(['data' => [], 'message' => 'School ID is required for superadmin access.'], 400);
        }

        $staffMembers = Staff::where('school_id', $schoolId)
            ->whereDoesntHave('attendances', function ($query) use ($date) {
                $query->whereDate('attendance_date', $date);
            })
            ->with(['user'])
            ->get();

        $formatted = $staffMembers->map(function ($staff) {
            return [
                'id' => $staff->id,
                'name' => $staff->user->name ?? 'Unknown',
                'employee_code' => $staff->employee_code ?? $staff->staff_id_card ?? ('EMP-' . $staff->id),
                'designation' => $staff->designation,
                'photo_url' => $staff->photo ? url(\App\Support\Media::url($staff->photo)) : null,
                'status' => 'Not Marked',
                'remarks' => '',
                'has_punch' => false,
            ];
        });

        return response()->json(['data' => $formatted]);
    }

    /**
     * Bulk store staff attendance.
     */
    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'school_id' => 'nullable|exists:schools,id', // Optional for superadmins
            'attendances' => 'required|array',
            'attendances.*.staff_id' => 'required|exists:staff,id',
            'attendances.*.status' => 'required|in:Present,Absent,Late,Half Day',
        ]);

        $user = $request->user();
        $schoolId = $user->user_type === 'superadmin' ? ($request->school_id ?? $user->school_id) : $user->school_id;

        if (!$schoolId) {
            return response()->json(['message' => 'School ID is required for superadmin access.'], 400);
        }

        foreach ($request->attendances as $att) {
            $staffId = $att['staff_id'];
            
            // Skip if ANY attendance record already exists for this staff/date
            $existing = StaffAttendance::where('staff_id', $staffId)
                ->where('attendance_date', $request->date)
                ->exists();

            if ($existing) {
                continue; // Skip already marked records to prevent overwriting
            }

            StaffAttendance::create([
                'school_id' => $schoolId,
                'staff_id' => $staffId,
                'attendance_date' => $request->date,
                'status' => $att['status'],
                'remarks' => $att['remarks'] ?? '',
                'method' => 'Manual',
            ]);
        }

        return response()->json(['message' => 'Staff attendance saved successfully.']);
    }

    /**
     * Get attendance report data (Monthly/Member views).
     */
    public function report(Request $request)
    {
        $user = $request->user();
        
        // Security check: non-admins can only see their own member report
        if (!$user->hasRole('school_admin')) {
            $staff = Staff::where('user_id', $user->id)->first();
            if (!$staff) {
                return response()->json(['message' => 'Staff profile not found'], 404);
            }
            $request->merge([
                'view' => 'member',
                'staff_id' => $staff->id,
            ]);
        }

        $request->validate([
            'view' => 'required|in:monthly,member',
            'month' => 'required|date_format:Y-m', // e.g., 2026-03
            'staff_id' => 'required_if:view,member|exists:staff,id',
            'school_id' => 'nullable|exists:schools,id', // Optional for superadmins
        ]);

        $user = $request->user();
        $view = $request->view;
        $month = $request->month;
        $schoolId = $user->user_type === 'superadmin' ? ($request->school_id ?? $user->school_id) : $user->school_id;

        if (!$schoolId) {
            return response()->json(['message' => 'School ID is required for superadmin access.'], 400);
        }
        
        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = Carbon::parse($month . '-01')->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        if ($view === 'monthly') {
            $staffMembers = Staff::where('school_id', $schoolId)->with('user')->get();
            $attendances = StaffAttendance::where('school_id', $schoolId)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->get()
                ->groupBy('staff_id');

            $formatted = $staffMembers->map(function ($staff) use ($attendances, $daysInMonth, $month) {
                $staffAttendances = collect($attendances->get($staff->id, []))->keyBy(function($item) {
                    return Carbon::parse($item->attendance_date)->format('Y-m-d');
                });
                
                $days = [];
                $presentCount = 0;
                
                for ($i = 1; $i <= $daysInMonth; $i++) {
                    $dateStr = Carbon::parse($month . '-' . str_pad($i, 2, '0', STR_PAD_LEFT))->format('Y-m-d');
                    if (isset($staffAttendances[$dateStr])) {
                        $status = $staffAttendances[$dateStr]->status ?? 'Present'; // Handle app punches implicitly
                        $days[$i] = $status;
                        if (strcasecmp($status, 'Present') === 0 || $status == '') {
                            $presentCount++;
                        }
                    } else {
                        $days[$i] = null;
                    }
                }

                return [
                    'id' => $staff->id,
                    'name' => $staff->user->name ?? 'Unknown',
                    'designation' => $staff->designation,
                    'days' => $days,
                    'total_present' => $presentCount,
                    'total_days' => $daysInMonth,
                ];
            });

            return response()->json(['data' => $formatted, 'days_in_month' => $daysInMonth]);
            
        } elseif ($view === 'member') {
            $staffId = $request->staff_id;
            
            $memberAttendances = StaffAttendance::where('school_id', $schoolId)
                ->where('staff_id', $staffId)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->orderBy('attendance_date', 'desc')
                ->get();
                
            $stats = [
                'working_days' => $daysInMonth,
                'present' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Present') === 0 || ($a->punch_in_time && !$a->status))->count(),
                'absent' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Absent') === 0)->count(),
                'late' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Late') === 0)->count(),
                'half_day' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Half Day') === 0)->count(),
            ];
            
            $logs = $memberAttendances->map(function ($att) {
                return [
                    'date' => $att->attendance_date,
                    'status' => $att->status ?? 'Present',
                    'punch_in' => $att->punch_in_time ? Carbon::parse($att->punch_in_time)->format('h:i A') : null,
                    'punch_out' => $att->punch_out_time ? Carbon::parse($att->punch_out_time)->format('h:i A') : null,
                    'punch_in_ip' => $att->punch_in_ip,
                    'punch_out_ip' => $att->punch_out_ip,
                    'punch_in_lat' => $att->punch_in_lat,
                    'punch_in_lng' => $att->punch_in_lng,
                    'punch_out_lat' => $att->punch_out_lat,
                    'punch_out_lng' => $att->punch_out_lng,
                    'remarks' => $att->remarks,
                ];
            });
            
            return response()->json([
                'stats' => $stats,
                'logs' => $logs
            ]);
        }
    }
}
