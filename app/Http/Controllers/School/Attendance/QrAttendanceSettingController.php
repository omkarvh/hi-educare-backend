<?php

namespace App\Http\Controllers\School\Attendance;

use App\Http\Controllers\Controller;
use App\Models\QrAttendanceSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QrAttendanceSettingController extends Controller
{
    /** Show the per-school QR attendance settings form. */
    public function index()
    {
        $setting = QrAttendanceSetting::first() ?: new QrAttendanceSetting([
            'auto_attendance'      => false,
            'machine_types'        => ['camera'],
            'camera_facing'        => 'environment',
            'require_signed_token' => false,
            'allowed_formats'      => QrAttendanceSetting::DEFAULT_FORMATS,
            'scan_cooldown_seconds' => 3,
            'enabled'              => true,
        ]);

        return view('school.attendance.qr.settings', compact('setting'));
    }

    /** Persist the settings (one row per school). */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'auto_attendance'       => 'nullable|boolean',
            'machine_types'         => 'required|array|min:1',
            'machine_types.*'       => 'in:gun,camera',
            'camera_facing'         => 'required|in:environment,user',
            'require_signed_token'  => 'nullable|boolean',
            'allowed_formats'       => 'nullable|array',
            'allowed_formats.*'     => 'in:QR_CODE,CODE_128',
            // Minimum 1s: the server-side double-scan guard is skipped entirely when
            // the cooldown is 0, which lets one card mark IN then OUT in the same second.
            'scan_cooldown_seconds' => 'nullable|integer|min:1|max:60',
            'enabled'               => 'nullable|boolean',
        ]);

        QrAttendanceSetting::updateOrCreate(
            ['school_id' => Auth::user()->school_id],
            [
                'auto_attendance'       => (bool) $request->boolean('auto_attendance'),
                'machine_types'         => $validated['machine_types'],
                'camera_facing'         => $validated['camera_facing'],
                'require_signed_token'  => (bool) $request->boolean('require_signed_token'),
                'allowed_formats'       => $validated['allowed_formats'] ?? QrAttendanceSetting::DEFAULT_FORMATS,
                'scan_cooldown_seconds' => $validated['scan_cooldown_seconds'] ?? 3,
                'enabled'               => $request->has('enabled') ? (bool) $request->boolean('enabled') : true,
            ]
        );

        return redirect()
            ->route('school.qr-attendance.settings')
            ->with('success', 'QR attendance settings saved.');
    }
}
