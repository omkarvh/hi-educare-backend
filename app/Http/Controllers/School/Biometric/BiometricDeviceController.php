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
            'brand' => 'nullable|string|max:40',
            'is_attendance' => 'nullable|boolean',
            'is_monitoring' => 'nullable|boolean',
        ]);

        $pushMode = $request->input('push_mode', 'agent');
        $protocol = $this->resolveProtocol($pushMode, $request->input('brand'));

        // ADMS (iclock) devices are identified purely by serial number, so it is
        // mandatory for them — without it we can't match their inbound requests.
        if ($protocol === 'iclock' && !$request->filled('serial_number')) {
            return back()->withInput()->with('error', 'Serial Number is required for ZKTeco/eSSL/Realtime (ADMS) devices — it is how the device authenticates.');
        }

        $device = BiometricDevice::create([
            'school_id' => Auth::user()->school_id,
            'name' => $request->name,
            'ip_address' => $request->ip_address,
            'port' => $request->port,
            'serial_number' => $request->serial_number,
            'direction' => $request->direction,
            'status' => $request->status,
            'push_mode' => $pushMode,
            'protocol' => $protocol,
            'brand' => $request->input('brand'),
            'is_attendance' => $request->boolean('is_attendance', true),
            'is_monitoring' => $request->boolean('is_monitoring', false),
        ]);

        // iclock/ADMS devices authenticate by serial — no token needed. Send the
        // admin straight to the control panel where the ADMS setup guide lives.
        if ($protocol === 'iclock') {
            return redirect()->route('school.biometric.devices.control_panel', $device->id)
                ->with('success', 'ADMS device added. Configure its Cloud Server using the guide below — it will come online within a minute.');
        }

        // JSON-webhook devices authenticate by token.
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
     * Map (push_mode, brand) → wire protocol using the brand catalog.
     * Falls back sanely when no brand is chosen.
     */
    private function resolveProtocol(string $pushMode, ?string $brand): string
    {
        if ($pushMode === 'camera') {
            return 'camera';
        }
        if ($pushMode === 'agent') {
            return 'agent';
        }

        // Cloud push: the brand decides iclock vs json_push.
        $brands = config('biometric_devices.brands', []);
        if ($brand && isset($brands[$brand]['protocol'])) {
            return $brands[$brand]['protocol'];
        }

        return 'json_push';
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
            'brand' => 'nullable|string|max:40',
            'allowed_ips' => 'nullable|string|max:1000',
            'is_attendance' => 'nullable|boolean',
            'is_monitoring' => 'nullable|boolean',
        ]);

        $pushMode = $request->input('push_mode', $device->push_mode);
        $brand = $request->input('brand', $device->brand);

        $device->update(array_merge(
            $request->only([
                'name', 'ip_address', 'port', 'serial_number', 'allowed_ips',
                'direction', 'status', 'push_mode',
            ]),
            [
                'brand' => $brand,
                'protocol' => $this->resolveProtocol($pushMode, $brand),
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

        $schoolId = Auth::user()->school_id;

        // NOTE: no `user` relation here — BiometricLog has never had one, and
        // eager-loading it threw RelationNotFoundException on every page load.
        $query = \App\Models\School\BiometricLog::where('school_id', $schoolId)->with('device');

        if ($request->filled('device_id')) {
            $query->where('biometric_device_id', $request->device_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('timestamp', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('timestamp', '<=', $request->to);
        }
        if ($request->filled('status') && in_array($request->status, ['0', '1'], true)) {
            $query->where('status', (int) $request->status);
        }
        if ($request->filled('q')) {
            // Searching by person means searching the device IDs that resolve to
            // them — the punch itself only carries a number.
            $term = trim($request->q);
            $bioIds = $this->biometricIdsMatchingName($term, $schoolId);

            $query->where(function ($w) use ($term, $bioIds) {
                $w->where('user_id', 'like', "%{$term}%");
                if ($bioIds->isNotEmpty()) {
                    $w->orWhereIn('user_id', $bioIds->all());
                }
            });
        }

        // Headline numbers for the filtered set, as cheap aggregates.
        $stats = [
            'total' => (clone $query)->count(),
            'check_in' => (clone $query)->where('status', 0)->count(),
            'check_out' => (clone $query)->where('status', 1)->count(),
            'devices' => (clone $query)->distinct()->count('biometric_device_id'),
        ];

        $logs = $query->latest('timestamp')->paginate(50)->withQueryString();
        $deviceId = $request->query('device_id'); // ->get() is deprecated in symfony 7.4

        $people = $this->resolvePeopleForLogs($logs->getCollection(), $schoolId);

        return view('school.biometric.logs.index', compact('logs', 'devices', 'deviceId', 'people', 'stats'));
    }

    /**
     * Device-side biometric IDs belonging to anyone whose name matches $term:
     * the device-user mapping table first, then students/staff carrying a
     * biometric_id directly.
     */
    private function biometricIdsMatchingName(string $term, int $schoolId)
    {
        $ids = \App\Models\School\BiometricDeviceUser::where('name', 'like', "%{$term}%")
            ->pluck('biometric_id');

        $ids = $ids->merge(
            \App\Models\Student::where('school_id', $schoolId)
                ->whereNotNull('biometric_id')
                ->where(fn ($w) => $w->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%"))
                ->pluck('biometric_id')
        );

        $ids = $ids->merge(
            \App\Models\Staff::where('school_id', $schoolId)
                ->whereNotNull('biometric_id')
                ->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))
                ->pluck('biometric_id')
        );

        return $ids->filter()->unique()->values();
    }

    /**
     * Resolve each punch's device-side user id to a person, keyed
     * "{deviceId}|{biometricId}".
     *
     * Two lookups, in the same order the Attendance Live Log uses: the
     * device-user mapping table (the join key is the PAIR device+biometric_id,
     * which no belongsTo can express), then students/staff that carry the
     * biometric_id themselves.
     *
     * @return \Illuminate\Support\Collection<string, array{name: string, type: string, ref: ?string}>
     */
    private function resolvePeopleForLogs($logs, int $schoolId)
    {
        if ($logs->isEmpty()) {
            return collect();
        }

        $deviceIds = $logs->pluck('biometric_device_id')->filter()->unique();
        $bioIds = $logs->pluck('user_id')->filter()->unique();

        $mappings = \App\Models\School\BiometricDeviceUser::whereIn('biometric_device_id', $deviceIds)
            ->whereIn('biometric_id', $bioIds)
            ->with(['student', 'staff.user'])
            ->get();

        $people = collect();
        foreach ($mappings as $map) {
            $name = $map->student?->full_name ?? $map->staff?->user?->name ?? $map->name;
            if (!$name) {
                continue;
            }
            $people->put($map->biometric_device_id . '|' . $map->biometric_id, [
                'name' => $name,
                'type' => $map->student_id ? 'student' : ($map->staff_id ? 'staff' : 'device'),
                'ref' => $map->student?->admission_no ?? $map->staff?->staff_id_card,
            ]);
        }

        // Fallback for punches with no mapping row: a student/staff record that
        // carries this biometric_id directly.
        $unresolved = $logs->reject(fn ($l) => $people->has($l->biometric_device_id . '|' . $l->user_id))
            ->pluck('user_id')->filter()->unique();

        if ($unresolved->isNotEmpty()) {
            $students = \App\Models\Student::where('school_id', $schoolId)
                ->whereIn('biometric_id', $unresolved)->get()->keyBy('biometric_id');
            $staff = \App\Models\Staff::where('school_id', $schoolId)
                ->whereIn('biometric_id', $unresolved)->with('user')->get()->keyBy('biometric_id');

            foreach ($logs as $log) {
                $key = $log->biometric_device_id . '|' . $log->user_id;
                if ($people->has($key)) {
                    continue;
                }
                if ($student = $students->get($log->user_id)) {
                    $people->put($key, ['name' => $student->full_name, 'type' => 'student', 'ref' => $student->admission_no]);
                } elseif ($member = $staff->get($log->user_id)) {
                    $people->put($key, ['name' => $member->user?->name, 'type' => 'staff', 'ref' => $member->staff_id_card]);
                }
            }
        }

        return $people;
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
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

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
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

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
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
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
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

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
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        // Get device users for this device
        // We eager load 'student' and 'staff' to show current mappings
        $deviceUsers = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $id)
            ->with(['student.currentSession.schoolClass', 'student.currentSession.section', 'staff.user'])
            ->orderBy('biometric_id')
            ->get();

        // Fetch Classes for Filter
        $classes = \App\Models\SchoolClass::where('school_id', Auth::user()->school_id)->orderedByLevel()->get();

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

        $schoolId = Auth::user()->school_id;

        // The device must belong to the caller's school (validated `exists` above
        // only proves the row exists somewhere — not that it is ours).
        $device = \App\Models\School\BiometricDevice::where('school_id', $schoolId)
            ->where('id', $request->device_id)
            ->first();
        if (!$device) {
            return response()->json(['success' => false, 'error' => 'Device not found.'], 404);
        }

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

        // Update mapping. The Student/Staff write is school-scoped so a guessed
        // record_id can never rewrite another tenant's person.
        if ($request->user_type == 'student') {
            $updated = \App\Models\Student::where('id', $request->record_id)
                ->where('school_id', $schoolId)
                ->update(['biometric_id' => $bioId]);
            if (!$updated) {
                return response()->json(['success' => false, 'error' => 'Student not found.'], 404);
            }
            $deviceUser->student_id = $request->record_id;
            $deviceUser->staff_id = null;
        } else {
            $updated = \App\Models\Staff::where('id', $request->record_id)
                ->where('school_id', $schoolId)
                ->update(['biometric_id' => $bioId]);
            if (!$updated) {
                return response()->json(['success' => false, 'error' => 'Staff not found.'], 404);
            }
            $deviceUser->staff_id = $request->record_id;
            $deviceUser->student_id = null;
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
     * Enrollment ("Push users to device") screen.
     */
    public function enrollIndex($id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $service = app(\App\Services\Biometric\BiometricEnrollmentService::class);
        $canReceive = $service->canReceiveUsers($device);
        $roster = $service->roster($device);

        $classes = \App\Models\SchoolClass::where('school_id', Auth::user()->school_id)
            ->orderedByLevel()->get();

        return view('school.biometric.devices.enroll', compact('device', 'roster', 'classes', 'canReceive'));
    }

    /**
     * AJAX: candidate students (optionally by class/section) or staff, flagged
     * with whether they are already enrolled on this device.
     */
    public function enrollCandidates(Request $request, $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $schoolId = Auth::user()->school_id;
        $type = $request->get('type', 'student');

        $onDevice = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $device->id)
            ->get()->keyBy(fn ($u) => ($u->student_id ? 's' . $u->student_id : ($u->staff_id ? 't' . $u->staff_id : null)));

        if ($type === 'staff') {
            $rows = \App\Models\Staff::where('school_id', $schoolId)->with('user')->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->user?->name ?? ('Staff ' . $s->id),
                    'ref' => $s->staff_id_card,
                    'biometric_id' => $s->biometric_id,
                    'on_device' => $onDevice->has('t' . $s->id),
                ])->values();

            return response()->json(['data' => $rows]);
        }

        $query = \App\Models\Student::where('school_id', $schoolId)->onRoster();

        if ($request->filled('class_id')) {
            $classId = $request->class_id;
            $sectionId = $request->section_id;
            $query->whereHas('currentSession', function ($q) use ($classId, $sectionId) {
                $q->where('school_class_id', $classId);
                if ($sectionId) {
                    $q->where('section_id', $sectionId);
                }
            });
        }

        $rows = $query->orderBy('first_name')->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->full_name,
                'ref' => $s->admission_no,
                'biometric_id' => $s->biometric_id,
                'on_device' => $onDevice->has('s' . $s->id),
            ])->values();

        return response()->json(['data' => $rows]);
    }

    /**
     * Queue a push of the selected students/staff onto the device.
     */
    public function enrollPush(Request $request, $id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);

        $request->validate([
            'students' => 'nullable|array',
            'students.*' => 'integer',
            'staff' => 'nullable|array',
            'staff.*' => 'integer',
        ]);

        if (empty($request->students) && empty($request->staff)) {
            return response()->json(['success' => false, 'error' => 'Select at least one person to enroll.'], 422);
        }

        $service = app(\App\Services\Biometric\BiometricEnrollmentService::class);
        $result = $service->enroll($device, [
            'students' => $request->input('students', []),
            'staff' => $request->input('staff', []),
        ]);

        if ($result['queued'] === 0 && !empty($result['errors'])) {
            return response()->json(['success' => false, 'error' => implode(' ', $result['errors'])], 422);
        }

        return response()->json([
            'success' => true,
            'queued' => $result['queued'],
            'message' => "{$result['queued']} user(s) queued to push to {$device->name}. The device will apply them on its next sync.",
        ]);
    }

    /**
     * AJAX: current enrollment roster + push status (for live polling).
     */
    public function enrollStatus($id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $roster = app(\App\Services\Biometric\BiometricEnrollmentService::class)->roster($device);

        return response()->json(['data' => $roster->values()]);
    }

    /**
     * Live inbound diagnostics for a device: recent raw hits + health status.
     * Lets an admin confirm "the device is reaching us / in what format / or is
     * auth failing" without reading server logs.
     */
    public function diagnostics($id)
    {
        $device = BiometricDevice::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $health = app(\App\Services\Biometric\DeviceHealthService::class);

        return response()->json([
            'status' => $health->status($device),
            'inbound' => $health->inbound($device->id),
        ]);
    }

    /**
     * Serials of ADMS devices that have contacted us but aren't registered yet
     * (turns a silent failure into one-click onboarding on the Add Device page).
     */
    public function detectedSerials()
    {
        $seen = \Illuminate\Support\Facades\Cache::get(
            \App\Http\Controllers\Api\V1\Biometric\IclockController::UNREGISTERED_CACHE_KEY,
            []
        );

        return response()->json(['data' => array_values($seen)]);
    }

    /**
     * Biometric API Playground — an in-panel tester/simulator so admins and
     * integrators can fire sample punches at the real ingest code, see the
     * request/response, and get copy-paste cURL — without touching any code.
     */
    public function playground(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        // Playground targets the two cloud ingest paths (JSON webhook + iclock).
        $devices = BiometricDevice::where('school_id', $schoolId)
            ->where(function ($q) {
                $q->whereIn('protocol', ['iclock', 'json_push'])
                  ->orWhere('push_mode', 'push');
            })
            ->get();

        $selectedId = $request->query('device');
        $catalog = config('biometric_devices');

        return view('school.biometric.devices.playground', compact('devices', 'selectedId', 'catalog'));
    }

    /**
     * Execute a playground test IN-PROCESS against the exact ingest controller
     * a real device would hit. Dry-run by default (nothing persisted); "live"
     * actually inserts so the admin gets end-to-end proof.
     */
    public function playgroundSend(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $request->validate([
            'device_id' => 'required|integer',
            'scenario' => 'required|in:json_native,json_bulk,iclock_attlog,custom_json',
            'user_id' => 'nullable|string|max:50',
            'timestamp' => 'nullable|string|max:40',
            'custom_body' => 'nullable|string',
            'live' => 'nullable|boolean',
        ]);

        $device = BiometricDevice::where('school_id', $schoolId)->findOrFail($request->device_id);
        $device->makeVisible('api_token');

        $dryRun = ! $request->boolean('live');
        $pin = trim((string) ($request->input('user_id') ?: '101'));
        $ts = $request->input('timestamp') ?: now()->format('Y-m-d H:i:s');
        $serial = $device->serial_number ?: 'DEVICE_SN';

        try {
            [$preview, $response] = match ($request->scenario) {
                'json_native' => $this->runJsonPush($device, [
                    'DeviceID' => $serial, 'EmployeeID' => $pin,
                    'Date' => \Carbon\Carbon::parse($ts)->format('Y-m-d'),
                    'Time' => \Carbon\Carbon::parse($ts)->format('H:i:s'),
                    'ModeOfPunch' => 'finger',
                ], $dryRun),

                'json_bulk' => $this->runJsonPush($device, [
                    'logs' => [[
                        'user_id' => $pin, 'timestamp' => $ts, 'verify_mode' => 1, 'status' => 0,
                    ]],
                ], $dryRun),

                'custom_json' => $this->runJsonPush($device, $this->decodeCustom($request->input('custom_body')), $dryRun),

                'iclock_attlog' => $this->runIclock($device, $pin, $ts, $serial, $dryRun),
            };
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'dry_run' => $dryRun,
            'preview' => $preview,
            'response' => $response,
            'resolved' => $this->resolvePlaygroundPerson($device, $pin),
        ]);
    }

    private function decodeCustom(?string $raw): array
    {
        $data = json_decode((string) $raw, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Custom body is not valid JSON.');
        }
        return $data;
    }

    /**
     * Invoke the JSON webhook controller in-process (real ingest code path).
     */
    private function runJsonPush(BiometricDevice $device, array $payload, bool $dryRun): array
    {
        if (!$device->api_token) {
            $device->generateApiToken();
            $device->makeVisible('api_token');
        }

        $url = url('/api/v1/biometric/push-log');
        $body = $payload;
        if ($dryRun) {
            $body['dry_run'] = true;
        }

        $req = Request::create($url, 'POST', $body);
        $req->headers->set('Authorization', 'Bearer ' . $device->api_token);
        $req->headers->set('Accept', 'application/json');

        $resp = app(\App\Http\Controllers\Api\V1\Biometric\BiometricWebhookController::class)->pushLog($req);

        $preview = [
            'method' => 'POST',
            'url' => $url,
            'headers' => ['Authorization' => 'Bearer ' . Str::limit($device->api_token, 12, '…'), 'Content-Type' => 'application/json'],
            'body' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'curl' => $this->curlJson($url, $device->api_token, $payload),
        ];

        return [$preview, ['status' => $resp->getStatusCode(), 'body' => $resp->getData(true)]];
    }

    /**
     * Invoke the iclock (ADMS) controller in-process with a tab-separated ATTLOG.
     */
    private function runIclock(BiometricDevice $device, string $pin, string $ts, string $serial, bool $dryRun): array
    {
        $line = $pin . "\t" . \Carbon\Carbon::parse($ts)->format('Y-m-d H:i:s') . "\t0\t1";
        $url = url('/iclock/cdata') . '?SN=' . $serial . '&table=ATTLOG';

        $createUrl = $url . ($dryRun ? '&dry_run=1' : '');
        $req = Request::create($createUrl, 'POST', [], [], [], [], $line);

        $resp = app(\App\Http\Controllers\Api\V1\Biometric\IclockController::class)->receive($req);

        $respBody = $resp instanceof \Illuminate\Http\JsonResponse
            ? $resp->getData(true)
            : $resp->getContent();

        $preview = [
            'method' => 'POST',
            'url' => $url,
            'headers' => ['Content-Type' => 'text/plain'],
            'body' => $line,
            'curl' => "curl -X POST '" . $url . "' \\\n  --data-binary $'" . str_replace("\t", '\\t', $line) . "'",
        ];

        return [$preview, ['status' => $resp->getStatusCode(), 'body' => $respBody]];
    }

    private function curlJson(string $url, string $token, array $payload): string
    {
        return "curl -X POST '{$url}' \\\n"
            . "  -H 'Authorization: Bearer {$token}' \\\n"
            . "  -H 'Content-Type: application/json' \\\n"
            . "  -d '" . json_encode($payload, JSON_UNESCAPED_SLASHES) . "'";
    }

    /**
     * Resolve a device PIN to a student/staff name for the playground result.
     */
    private function resolvePlaygroundPerson(BiometricDevice $device, string $pin): ?array
    {
        $map = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $device->id)
            ->where('biometric_id', $pin)->with(['student', 'staff.user'])->first();

        $name = $map?->student?->full_name ?? $map?->staff?->user?->name ?? $map?->name;

        if (!$name) {
            $student = \App\Models\Student::where('school_id', $device->school_id)->where('biometric_id', $pin)->first();
            if ($student) {
                return ['name' => $student->full_name, 'type' => 'student', 'ref' => $student->admission_no];
            }
            $staff = \App\Models\Staff::where('school_id', $device->school_id)->where('biometric_id', $pin)->with('user')->first();
            if ($staff) {
                return ['name' => $staff->user?->name, 'type' => 'staff', 'ref' => $staff->staff_id_card];
            }
            return null;
        }

        return ['name' => $name, 'type' => $map->student_id ? 'student' : ($map->staff_id ? 'staff' : 'device'), 'ref' => null];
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
