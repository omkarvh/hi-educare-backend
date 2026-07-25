<?php

namespace App\Http\Controllers\School\Biometric;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\School\BiometricDevice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BiometricDeviceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $devices = BiometricDevice::where('school_id', Auth::user()->school_id)->get();
        return view('school.biometric.devices.index', compact('devices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('school.biometric.devices.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'ip_address' => 'nullable|string',
            'port' => 'nullable|integer',
            'direction' => 'required|in:in,out,auto',
            'status' => 'required|in:active,inactive',
            'push_mode' => 'nullable|in:agent,push,camera',
            'is_attendance' => 'nullable|boolean',
            'is_monitoring' => 'nullable|boolean',
        ]);

        $pushMode = $request->input('push_mode', 'agent');

        $device = BiometricDevice::create([
            'school_id' => Auth::user()->school_id,
            'name' => $request->name,
            'ip_address' => $request->ip_address,
            'port' => $request->port,
            'serial_number' => $request->serial_number,
            'direction' => $request->direction,
            'status' => $request->status,
            'push_mode' => $pushMode,
            'is_attendance' => $request->boolean('is_attendance', true),
            'is_monitoring' => $request->boolean('is_monitoring', false),
        ]);

        // Auto-generate API token for push-mode devices
        if ($pushMode === 'push') {
            $device->generateApiToken();
            return redirect()->route('school.biometric.devices.edit', $device->id)
                ->with('success', 'Device added successfully. Please copy your API Token below.');
        } elseif ($pushMode === 'camera') {
            $device->generateStreamKey();
            return redirect()->route('school.biometric.devices.edit', $device->id)
                ->with('success', 'Camera added successfully. Please copy your RTMP Server URL and Stream Key below.');
        }

        return redirect()->route('school.biometric.devices.index')->with('success', 'Device added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        // Make api_token visible for the edit form (it is hidden by default)
        $device->makeVisible('api_token');
        return view('school.biometric.devices.edit', compact('device'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'ip_address' => 'nullable|string',
            'port' => 'nullable|integer',
            'direction' => 'required|in:in,out,auto',
            'status' => 'required|in:active,inactive',
            'push_mode' => 'nullable|in:agent,push,camera',
            'is_attendance' => 'nullable|boolean',
            'is_monitoring' => 'nullable|boolean',
        ]);

        $device->update(array_merge(
            $request->only([
                'name', 'ip_address', 'port', 'serial_number',
                'direction', 'status', 'push_mode',
            ]),
            [
                'is_attendance' => $request->boolean('is_attendance', $device->is_attendance),
                'is_monitoring' => $request->boolean('is_monitoring', $device->is_monitoring),
            ]
        ));

        // Auto-generate token if switching to push mode and no token exists
        if ($request->input('push_mode') === 'push' && !$device->api_token) {
            $device->generateApiToken();
        }
        
        // Auto-generate stream key if switching to camera and no key exists
        if ($request->input('push_mode') === 'camera' && !$device->stream_key) {
            $device->generateStreamKey();
        }

        return redirect()->route('school.biometric.devices.index')->with('success', 'Device updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $device->delete();

        return redirect()->route('school.biometric.devices.index')->with('success', 'Device deleted successfully.');
    }

    /**
     * Generate or regenerate the API token for a push-mode device.
     */
    public function generateToken(string $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $token = $device->generateApiToken();

        // Ensure device is in push mode
        if ($device->push_mode !== 'push') {
            $device->update(['push_mode' => 'push']);
        }

        return redirect()->route('school.biometric.devices.edit', $device->id)
            ->with('success', 'API Token generated successfully. Copy it now — it will be visible on this page.');
    }

    /**
     * Show Logs for a specific device or all devices.
     */
    public function logs(Request $request)
    {
        $devices = BiometricDevice::where('school_id', Auth::user()->school_id)->get();

        $query = \App\Models\School\BiometricLog::where('school_id', Auth::user()->school_id)
            ->with(['device', 'user']); // Assuming user relation exists or we just show user_id

        if ($request->has('device_id')) {
            $query->where('biometric_device_id', $request->device_id);
        }

        $logs = $query->latest('timestamp')->paginate(50);
        $deviceId = $request->get('device_id'); // Keep deviceId for view if needed

        return view('school.biometric.logs.index', compact('logs', 'devices', 'deviceId'));
    }

    /**
     * Show Logs for a specific device or all devices.
     */
    public function systemLogs(Request $request)
    {
        $logs = \App\Models\School\BiometricSystemLog::where('school_id', Auth::user()->school_id)
            ->latest('timestamp')
            ->paginate(50);

        return view('school.biometric.logs.system', compact('logs'));
    }

    /**
     * Send a remote command to the agent.
     */
    public function sendCommand(Request $request, $id)
    {
        $device = BiometricDevice::findOrFail($id);

        $validated = $request->validate([
            'command' => 'required|string', // clear_logs, reboot, etc.
            'payload' => 'nullable|array'
        ]);

        \App\Models\School\BiometricCommand::create([
            'school_id' => Auth::user()->school_id,
            'biometric_device_id' => $device->id,
            'command' => $validated['command'],
            'payload' => $validated['payload'] ?? null,
            'status' => 'pending'
        ]);

        return back()->with('success', "Command '{$validated['command']}' queued successfully. Agent will pick it up shortly.");
    }

    /**
     * Show the Device Control Panel (Grid View).
     */
    public function controlPanel($id)
    {
        $device = BiometricDevice::findOrFail($id);

        // IP Camera devices have their own dashboard on the edit page
        if ($device->push_mode === 'camera') {
            return redirect()->route('school.biometric.devices.edit', $device->id);
        }

        // Fetch recent commands for the "Response Log"
        $recentCommands = \App\Models\School\BiometricCommand::where('biometric_device_id', $device->id)
            ->latest()
            ->take(10)
            ->get();

        return view('school.biometric.devices.control_panel', compact('device', 'recentCommands'));
    }

    public function controlPanelLogs($id)
    {
        $device = BiometricDevice::findOrFail($id);
        $recentCommands = \App\Models\School\BiometricCommand::where('biometric_device_id', $device->id)
            ->latest()
            ->take(10)
            ->get();
        return view('school.biometric.devices.partials.log_content', compact('recentCommands'));
    }

    /**
     * Show Device Attendance Logs.
     */
    public function deviceLogs($id)
    {
        $device = BiometricDevice::findOrFail($id);

        return view('school.biometric.devices.device_logs', compact('device'));
    }

    /**
     * AJAX endpoint: Return device logs as JSON for DataTables.
     */
    public function deviceLogsData(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $logs = \App\Models\School\BiometricLog::where('biometric_device_id', $device->id)
            ->with('device')
            ->latest('timestamp')
            ->limit(1000)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'timestamp_formatted' => $log->timestamp->format('d M Y, h:i A'),
                    'status' => $log->status == 0 ? 'Check-In' : 'Check-Out',
                    'verification_mode' => match ((int) ($log->verification_mode ?? 1)) {
                        1 => 'Fingerprint',
                        4 => 'Face',
                        15 => 'Card',
                        default => 'Unknown',
                    },
                    'timestamp_raw' => $log->timestamp->toDateTimeString(),
                ];
            });

        return response()->json(['data' => $logs]);
    }

    /**
     * Clear all biometric logs for a specific device.
     */
    public function clearDeviceLogs(int $id): \Illuminate\Http\RedirectResponse
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $deleted = \App\Models\School\BiometricLog::where('biometric_device_id', $device->id)->delete();

        return redirect()->route('school.biometric.devices.logs', $device->id)
            ->with('success', "Cleared {$deleted} log(s) from {$device->name}.");
    }

    /**
     * Export device logs as CSV (Excel-compatible).
     */
    public function exportDeviceLogs(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $logs = \App\Models\School\BiometricLog::where('biometric_device_id', $device->id)
            ->latest('timestamp')
            ->limit(10000)
            ->get();

        $filename = 'device_logs_' . Str::slug($device->name) . '_' . now()->format('Y-m-d_H-i') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['Log ID', 'User ID (On Device)', 'Timestamp', 'Status', 'Verification Mode', 'Processed']);

            foreach ($logs as $log) {
                $status = $log->status == 0 ? 'Check-In' : 'Check-Out';
                $verify = match ((int) ($log->verification_mode ?? 1)) {
                    1 => 'Fingerprint',
                    4 => 'Face',
                    15 => 'Card',
                    default => 'Unknown',
                };

                fputcsv($handle, [
                    $log->id,
                    $log->user_id,
                    $log->timestamp->format('Y-m-d H:i:s'),
                    $status,
                    $verify,
                    $log->is_processed ? 'Yes' : 'No',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Show User Mapping Interface.
     */
    public function userMapping($id)
    {
        $device = BiometricDevice::findOrFail($id);

        // Get device users for this device
        // We eager load 'student' and 'staff' to show current mappings
        $deviceUsers = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $id)
            ->with(['student.currentSession.schoolClass', 'student.currentSession.section', 'staff.user'])
            ->orderBy('biometric_id')
            ->get();

        // Fetch Classes for Filter
        $classes = \App\Models\SchoolClass::where('school_id', Auth::user()->school_id)->get();

        // Fetch All Staff for Dropdown
        $allStaff = \App\Models\Staff::where('school_id', Auth::user()->school_id)
            ->with(['user' => function ($q) {
                $q->select('id', 'name');
            }])
            ->get();

        return view('school.biometric.devices.user_mapping', compact('device', 'deviceUsers', 'classes', 'allStaff'));
    }

    /**
     * Map a biometric ID to a Student or Staff.
     */
    public function mapUser(Request $request)
    {
        $request->validate([
            'biometric_id' => 'required|string',
            'device_id' => 'required|exists:biometric_devices,id',
            'user_type' => 'required|in:student,staff',
            'record_id' => 'required|integer'
        ]);

        // Find the device user record with trimmed ID
        $bioId = trim($request->biometric_id);
        $deviceUser = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $request->device_id)
            ->where('biometric_id', $bioId)
            ->first();

        if (!$deviceUser) {
            // Fallback: If not found, it might be due to historical padding
            // Try searching with padding or partial match if safe, but better to create/return error
            return response()->json(['success' => false, 'error' => 'Device user record not found. Please refresh the list.'], 404);
        }

        // Update mapping
        if ($request->user_type == 'student') {
            $deviceUser->student_id = $request->record_id;
            $deviceUser->staff_id = null;

            // Also update the core Student record's biometric_id to match (Normalization)
            \App\Models\Student::where('id', $request->record_id)->update(['biometric_id' => $bioId]);
        } else {
            $deviceUser->staff_id = $request->record_id;
            $deviceUser->student_id = null;

            // Also update Staff if needed
            \App\Models\Staff::where('id', $request->record_id)->update(['biometric_id' => $bioId]);
        }

        $deviceUser->save();

        \Log::info("Biometric mapping saved: Device {$request->device_id}, BioID {$bioId} -> {$request->user_type} {$request->record_id}");

        return response()->json(['success' => true]);
    }

    /**
     * Search for students/staff to map.
     */
    public function searchUserToMap(Request $request)
    {
        try {
            $term = $request->get('q');
            $type = $request->get('type', 'student');

            $results = [];

            if ($type == 'student') {
                $students = \App\Models\Student::where(function ($q) use ($term) {
                    $q->where('first_name', 'like', "%$term%")
                        ->orWhere('last_name', 'like', "%$term%")
                        ->orWhere('admission_no', 'like', "%$term%");
                })
                    ->select('id', 'first_name', 'last_name', 'admission_no')
                    ->limit(20)
                    ->get();

                foreach ($students as $s) {
                    $results[] = [
                        'id' => $s->id,
                        'text' => $s->first_name . ' ' . $s->last_name . ' (' . $s->admission_no . ')'
                    ];
                }
            } else {
                \Log::info("Staff Search: Starting search for term '{$term}' with School ID: " . Auth::user()->school_id);

                $query = \App\Models\Staff::where('school_id', Auth::user()->school_id)
                    ->whereHas('user', function ($q) use ($term) {
                        $q->where('name', 'like', "%$term%");
                    })
                    ->with('user')
                    ->limit(20);

                // Log the SQL for debugging
                \Log::info("Staff Search SQL: " . $query->toSql());
                \Log::info("Staff Search Bindings: " . json_encode($query->getBindings()));

                $staff = $query->get();

                \Log::info("Staff Search: Found " . $staff->count() . " records.");

                foreach ($staff as $s) {
                    $name = $s->user ? $s->user->name : 'Unknown Staff';
                    // Log if a user relation is missing
                    if (!$s->user) {
                        \Log::warning("Staff Search: Staff ID {$s->id} has NO User relation!");
                    }

                    $results[] = [
                        'id' => $s->id,
                        'text' => $name . ' (' . ($s->designation ?? 'Staff') . ')'
                    ];
                }
            }

            \Log::info("Staff Search: Returning " . count($results) . " results.");
            return response()->json(['results' => $results]);
        } catch (\Exception $e) {
            \Log::error("User Mapping Search Error: " . $e->getMessage());
            \Log::error($e->getTraceAsString()); // Log full trace
            return response()->json(['results' => [], 'error' => 'Server Error: ' . $e->getMessage()]);
        }
    }
    /**
     * Export Templates to JSON.
     */
    public function exportTemplates($id)
    {
        $schoolId = Auth::user()->school_id;

        // We export ALL templates for the school
        $templates = \App\Models\School\BiometricTemplate::where('school_id', $schoolId)
            ->get(['user_id', 'finger_index', 'template_data', 'template_version']);

        $filename = "biometric_templates_" . date('Y-m-d_H-i-s') . ".json";

        return response()->streamDownload(function () use ($templates) {
            echo $templates->toJson();
        }, $filename);
    }

    /**
     * Import Templates from JSON.
     */
    public function importTemplates(Request $request, $id)
    {
        $request->validate([
            'json_file' => 'required|file',
        ]);

        try {
            $file = $request->file('json_file');
            $json = file_get_contents($file->getRealPath());
            $data = json_decode($json, true);

            if (!is_array($data)) {
                return back()->with('error', 'Invalid JSON format.');
            }

            $count = 0;
            $schoolId = Auth::user()->school_id;

            foreach ($data as $item) {
                if (isset($item['user_id']) && isset($item['finger_index']) && isset($item['template_data'])) {
                    \App\Models\School\BiometricTemplate::updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'user_id' => $item['user_id'],
                            'finger_index' => $item['finger_index']
                        ],
                        [
                            'template_data' => $item['template_data'],
                            'template_version' => $item['template_version'] ?? '10.0',
                            'updated_at' => now()
                        ]
                    );
                    $count++;
                }
            }

            return back()->with('success', "Successfully imported {$count} templates.");
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Show Live Monitor (WebRTC Kiosk view) for IP Cameras.
     */
    public function liveMonitor($id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        if ($device->push_mode !== 'camera') {
            abort(404, "This device is not an IP Camera.");
        }

        return view('school.biometric.devices.monitor', compact('device'));
    }

    /**
     * AJAX endpoint: Fetch the most recent 10 punches for the Live Monitor
     */
    public function liveMonitorData($id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        // Get the latest 10 logs
        $logs = \App\Models\School\BiometricLog::where('biometric_device_id', $device->id)
            ->latest('timestamp')
            ->take(10)
            ->get();

        $formattedLogs = [];
        foreach ($logs as $log) {
            // Retrieve mapped user info
            $deviceUser = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $device->id)
                ->where('biometric_id', $log->user_id)
                ->first();

            $name = $deviceUser ? $deviceUser->name : '';

            // Fallback resolution directly via Students or Staff table if not dynamically mapped to this specific device
            if (!$name) {
                $student = \App\Models\Student::where('school_id', $device->school_id)
                    ->where('biometric_id', $log->user_id)
                    ->first();
                if ($student) {
                    $name = $student->first_name . ' ' . $student->last_name;
                } else {
                    $staff = \App\Models\Staff::where('school_id', $device->school_id)
                        ->where('biometric_id', $log->user_id)
                        ->with('user')
                        ->first();
                    if ($staff && $staff->user) {
                        $name = $staff->user->name;
                    }
                }
            }

            if (!$name || $name == '') {
                $name = "ID: " . $log->user_id;
            }

            $formattedLogs[] = [
                'id' => $log->id,
                'name' => str::title($name),
                'biometric_id' => $log->user_id,
                'time' => $log->timestamp->format('h:i:s A'),
                'status' => $log->status == 0 ? 'Check-In' : 'Check-Out',
            ];
        }

        return response()->json(['logs' => $formattedLogs]);
    }

    /**
     * Show Monitoring Logs (Face Detection Surveillance).
     */
    public function monitoringLogs(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $query = \App\Models\School\FaceDetectionLog::where('school_id', $schoolId)
            ->with('device');

        // Filter by device
        if ($request->filled('device_id')) {
            $query->where('biometric_device_id', $request->device_id);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('detected_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('detected_at', '<=', $request->date_to);
        }

        // Filter by detection type
        if ($request->filled('detection_type')) {
            $query->where('detection_type', $request->detection_type);
        }

        // Filter: only unknown faces
        if ($request->boolean('unknown_only')) {
            $query->whereNull('detected_user_id');
        }

        $logs = $query->latest('detected_at')->paginate(50);

        $devices = BiometricDevice::where('school_id', $schoolId)
            ->where('push_mode', 'camera')
            ->where('is_monitoring', true)
            ->get();

        return view('school.biometric.monitoring.index', compact('logs', 'devices'));
    }
}
