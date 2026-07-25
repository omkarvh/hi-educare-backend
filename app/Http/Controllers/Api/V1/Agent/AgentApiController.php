<?php

namespace App\Http\Controllers\Api\V1\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\School;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricLog;
use App\Models\School\FaceDetectionLog;
use App\Jobs\ProcessDetectionLogBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AgentApiController extends Controller
{
    /**
     * Validate School API Key
     */
    private function getSchoolFromRequest(Request $request)
    {
        $apiKey = $request->header('X-School-API-Key');

        // Strict validation: Reject if key is missing, empty, or too short (insufficient entropy)
        if (!$apiKey || strlen($apiKey) < 16) {
            return null;
        }

        // Exact match. If multiple schools have the same key (unlikely with unique constraint, 
        // but safe for nulls), we still only return the FIRST one. 
        // Our strict check above prevents null-to-null matching.
        return School::where('api_key', $apiKey)->first();
    }

    /**
     * Get Device Configuration
     * GET /api/v1/agent/config
     */
    public function getConfig(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) {
            return response()->json(['error' => 'Invalid API Key'], 401);
        }

        // Fetch active devices for this school
        $devices = BiometricDevice::where('school_id', $school->id)
            ->where('status', 'active')
            ->select(
                'id',
                'name as Name',
                'ip_address as IpAddress',
                'port as Port'
            )
            ->get();

        // Fetch pending commands for this school (global or generic device instructions)
        // In this simple version, we send all pending commands for the school.
        // The Agent will filter/execute them.
        $commands = \App\Models\School\BiometricCommand::where('school_id', $school->id)
            ->where('status', 'pending')
            ->get();

        // Mark them as 'processing' or 'fetched' so we don't send them forever if agent crashes?
        // Better: Agent explicitly confirms receiving them.
        // For now, let's just send them. The Agent should ACK them via command-status.

        return response()->json([
            'school_name' => $school->name,
            'sync_interval' => 15, // minutes
            'devices' => $devices,
            'commands' => $commands
        ]);
    }

    /**
     * Update Command Status
     * POST /api/v1/agent/command-status
     */
    public function updateCommandStatus(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) return response()->json(['error' => 'Invalid API Key'], 401);

        $validated = $request->validate([
            'command_id' => 'required|exists:biometric_commands,id',
            'status' => 'required|string', // completed, failed
            'result' => 'nullable|string'
        ]);

        $cmd = \App\Models\School\BiometricCommand::where('id', $request->command_id)
            ->where('school_id', $school->id)
            ->first();

        if ($cmd) {
            $cmd->update([
                'status' => $request->status,
                'result' => $request->result,
                'executed_at' => now()
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Sync Logs from Agent
     * POST /api/v1/agent/sync-logs
     */
    public function syncLogs(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) {
            return response()->json(['error' => 'Invalid API Key'], 401);
        }

        $validated = $request->validate([
            'device_ip' => 'required|ip',
            'logs' => 'required|array',
            'logs.*.user_id' => 'required',
            'logs.*.timestamp' => 'required|date',
            // 'logs.*.status' => 'required' // verify field name from Agent
        ]);

        $deviceIp = $request->input('device_ip');
        $deviceId = $request->input('device_id');
        $logs = $request->input('logs');

        // Find the device - Use ID if provided (more accurate), fallback to IP
        $deviceQuery = BiometricDevice::where('school_id', $school->id);
        if ($deviceId) {
            $device = $deviceQuery->where('id', $deviceId)->first();
        } else {
            $device = $deviceQuery->where('ip_address', $deviceIp)->first();
        }

        if ($device) {
            // Update last synced time
            $device->update(['last_synced_at' => now(), 'status' => 'active']);
        }

        $count = 0;
        foreach ($logs as $logData) {
            // Deduplicate: Check if log already exists ON THIS DEVICE
            // We include biometric_device_id to allow DIFFERENT devices to have logs at the same second
            $exists = BiometricLog::where('school_id', $school->id)
                ->where('biometric_device_id', $device ? $device->id : null)
                ->where('user_id', $logData['user_id'])
                ->where('timestamp', $logData['timestamp'])
                ->exists();

            if (!$exists) {
                BiometricLog::create([
                    'school_id' => $school->id,
                    'biometric_device_id' => $device ? $device->id : null,
                    'user_id' => $logData['user_id'],
                    'timestamp' => $logData['timestamp'],
                    'status' => $logData['status'] ?? 0,
                    'verification_mode' => $logData['verify_mode'] ?? 1,
                    'raw_data' => json_encode($logData)
                ]);
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Synced $count new logs",
            'total_received' => count($logs)
        ]);
    }

    /**
     * Sync System Logs (Debug/Errors) from Agent
     * POST /api/v1/agent/system-logs
     */
    public function syncSystemLogs(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) {
            return response()->json(['error' => 'Invalid API Key'], 401);
        }

        $validated = $request->validate([
            'logs' => 'required|array',
            'logs.*.level' => 'required|string',
            'logs.*.message' => 'required|string',
            'logs.*.timestamp' => 'required|date',
        ]);

        foreach ($request->input('logs') as $log) {
            \App\Models\School\BiometricSystemLog::create([
                'school_id' => $school->id,
                'level' => $log['level'],
                'message' => $log['message'],
                'timestamp' => $log['timestamp']
            ]);
        }

        return response()->json(['success' => true]);
    }
    /**
     * Sync Templates from Agent (Backup)
     * POST /api/v1/agent/templates/upload
     */
    public function syncTemplates(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) return response()->json(['error' => 'Invalid API Key'], 401);

        $templates = $request->input('templates');
        if (empty($templates)) {
            return response()->json(['success' => true, 'message' => 'No templates provided']);
        }

        $count = 0;
        foreach ($templates as $tpl) {
            \App\Models\School\BiometricTemplate::updateOrCreate(
                [
                    'school_id' => $school->id,
                    'user_id'   => $tpl['user_id'],
                    'finger_index' => $tpl['finger_index']
                ],
                [
                    'template_data' => $tpl['template_data'],
                    'template_version' => $tpl['template_version'] ?? '10.0',
                    'updated_at' => now()
                ]
            );
            $count++;
        }

        return response()->json(['success' => true, 'synced_count' => $count]);
    }

    /**
     * Fetch Templates for Agent (Restore)
     * GET /api/v1/agent/templates/download
     */
    public function fetchTemplates(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) return response()->json(['error' => 'Invalid API Key'], 401);

        // Optional: filter by user_ids if provided
        $userIds = $request->input('user_ids');

        $query = \App\Models\School\BiometricTemplate::where('school_id', $school->id);

        if (!empty($userIds) && is_array($userIds)) {
            $query->whereIn('user_id', $userIds);
        }

        $templates = $query->select('user_id', 'finger_index', 'template_data', 'template_version')->get();

        return response()->json([
            'success' => true,
            'templates' => $templates
        ]);
    }
    /**
     * Sync Users from Agent (Backup)
     * POST /api/v1/agent/sync-users
     */
    public function syncUsers(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) return response()->json(['error' => 'Invalid API Key'], 401);

        $validated = $request->validate([
            'device_ip' => 'required|ip',
            'users' => 'required|array',
            'users.*.enroll_number' => 'required',
            'users.*.name' => 'nullable|string',
            'users.*.role' => 'nullable|integer',
            'users.*.card_number' => 'nullable|string'
        ]);

        $deviceIp = $request->input('device_ip');
        $deviceId = $request->input('device_id');
        $users = $request->input('users');

        // Find the device - Use ID if provided (more accurate), fallback to IP
        $deviceQuery = BiometricDevice::where('school_id', $school->id);
        if ($deviceId) {
            $device = $deviceQuery->where('id', $deviceId)->first();
        } else {
            $device = $deviceQuery->where('ip_address', $deviceIp)->first();
        }

        if (!$device) {
            return response()->json(['error' => 'Device not found'], 404);
        }

        $count = 0;
        foreach ($users as $userData) {
            $bioId = trim($userData['enroll_number']);
            if (empty($bioId)) continue;

            // 1. Cleanup duplicates for this device/id (if any exist due to prior padding issues)
            $existingRecords = \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $device->id)
                ->where('biometric_id', $bioId)
                ->get();

            if ($existingRecords->count() > 1) {
                // Keep the one with a mapping, delete others
                $mappedRecord = $existingRecords->first(fn($r) => !is_null($r->student_id) || !is_null($r->staff_id));
                $deviceUser = $mappedRecord ?? $existingRecords->first();

                \App\Models\School\BiometricDeviceUser::where('biometric_device_id', $device->id)
                    ->where('biometric_id', $bioId)
                    ->where('id', '!=', $deviceUser->id)
                    ->delete();
            } else {
                $deviceUser = $existingRecords->first();
            }

            $updateData = [
                'name' => trim($userData['name'] ?? ''),
                'role' => $userData['role'] ?? 0,
                'card_number' => $userData['card_number'] ?? null,
                'updated_at' => now()
            ];

            if (!$deviceUser) {
                // NEW RECORD: Try auto-map before creating
                $student = \App\Models\Student::where('school_id', $school->id)
                    ->where(DB::raw('TRIM(biometric_id)'), $bioId)
                    ->first();

                if ($student) {
                    $updateData['student_id'] = $student->id;
                    $updateData['staff_id'] = null;
                } else {
                    $staff = \App\Models\Staff::where('school_id', $school->id)
                        ->where(DB::raw('TRIM(biometric_id)'), $bioId)
                        ->first();
                    if ($staff) {
                        $updateData['staff_id'] = $staff->id;
                        $updateData['student_id'] = null;
                    }
                }

                \App\Models\School\BiometricDeviceUser::create(array_merge([
                    'biometric_device_id' => $device->id,
                    'biometric_id' => $bioId
                ], $updateData));
            } else {
                // EXISTING RECORD: Check if already mapped
                if (is_null($deviceUser->student_id) && is_null($deviceUser->staff_id)) {
                    // Try auto-map ONLY if not already mapped
                    $student = \App\Models\Student::where('school_id', $school->id)
                        ->where(DB::raw('TRIM(biometric_id)'), $bioId)
                        ->first();

                    if ($student) {
                        $updateData['student_id'] = $student->id;
                    } else {
                        $staff = \App\Models\Staff::where('school_id', $school->id)
                            ->where(DB::raw('TRIM(biometric_id)'), $bioId)
                            ->first();
                        if ($staff) {
                            $updateData['staff_id'] = $staff->id;
                        }
                    }
                } else {
                    // Mapping exists, ensure we don't null it out in update()
                    unset($updateData['student_id']);
                    unset($updateData['staff_id']);
                }

                // Update only the basic info + auto-mapped field if empty
                $deviceUser->update($updateData);
            }
            $count++;
        }

        return response()->json(['success' => true, 'synced_count' => $count]);
    }

    /**
     * Fetch Users for Agent (Restore)
     * GET /api/v1/agent/users/download
     */
    public function fetchUsers(Request $request)
    {
        $school = $this->getSchoolFromRequest($request);
        if (!$school) return response()->json(['error' => 'Invalid API Key'], 401);

        // Fetch all unique users associated with this school's devices
        $users = \App\Models\School\BiometricDeviceUser::join('biometric_devices', 'biometric_device_users.biometric_device_id', '=', 'biometric_devices.id')
            ->where('biometric_devices.school_id', $school->id)
            ->select(
                'biometric_device_users.biometric_id as enroll_number',
                'biometric_device_users.name',
                'biometric_device_users.role',
                'biometric_device_users.card_number' // string or null
            )
            ->distinct('biometric_device_users.biometric_id')
            ->get();

        return response()->json([
            'success' => true,
            'users' => $users
        ]);
    }

    /**
     * Fetch Active IP Cameras for the Go Orchestrator
     * GET /api/v1/agent/cameras
     */
    public function getActiveCameras(Request $request)
    {
        // For the camera orchestrator, we might not pass school API key if we manage
        // cameras globally across all schools on a single root server.
        // But for security, we'll allow fetching all cameras if a global token is passed,
        // or just fetch all active cameras system-wide since the Orchestrator is internal.
        // We'll restrict this by an internal orchestrator secret header.
        
        $orchestratorSecret = $request->header('X-Orchestrator-Secret');
        if ($orchestratorSecret !== env('ORCHESTRATOR_SECRET', 'super-secret-key')) {
             return response()->json(['error' => 'Unauthorized Orchestrator'], 401);
        }

        // Fetch all devices that are explicitly 'camera' and 'active'
        $cameras = BiometricDevice::where('push_mode', 'camera')
            ->where('status', 'active')
            ->select('id', 'school_id', 'name', 'stream_key', 'rtmp_server_url', 'is_attendance', 'is_monitoring')
            ->get();

        return response()->json([
            'success' => true,
            'cameras' => $cameras
        ]);
    }

    /**
     * Get the latest update timestamp for face photos.
     * GET /api/v1/agent/faces/version
     */
    public function getFacesVersion(Request $request)
    {
        $orchestratorSecret = $request->header('X-Orchestrator-Secret');
        if ($orchestratorSecret !== env('ORCHESTRATOR_SECRET', 'super-secret-key')) {
             return response()->json(['error' => 'Unauthorized Orchestrator'], 401);
        }

        $maxStudent = DB::table('students')
            ->whereNotNull('photo')->whereNotNull('biometric_id')
            ->max('updated_at');
            
        $maxStaff = DB::table('staff')
            ->whereNotNull('photo')->whereNotNull('biometric_id')
            ->max('updated_at');

        $t1 = $maxStudent ? \Carbon\Carbon::parse($maxStudent)->timestamp : 0;
        $t2 = $maxStaff ? \Carbon\Carbon::parse($maxStaff)->timestamp : 0;

        return response()->json([
            'version' => max($t1, $t2)
        ]);
    }

    /**
     * Download Face Photos that were updated since a specific timestamp.
     * GET /api/v1/agent/faces/download?since=1680000000
     */
    public function downloadFaces(Request $request)
    {
        $orchestratorSecret = $request->header('X-Orchestrator-Secret');
        if ($orchestratorSecret !== env('ORCHESTRATOR_SECRET', 'super-secret-key')) {
             return response()->json(['error' => 'Unauthorized Orchestrator'], 401);
        }

        $since = (int) $request->query('since', 0);
        $sinceDate = \Carbon\Carbon::createFromTimestamp($since);

        $students = \App\Models\Student::whereNotNull('photo')
            ->whereNotNull('biometric_id')
            ->where('updated_at', '>', $sinceDate)
            ->get(['biometric_id', 'photo', 'updated_at']);

        $staff = \App\Models\Staff::whereNotNull('photo')
            ->whereNotNull('biometric_id')
            ->where('updated_at', '>', $sinceDate)
            ->get(['biometric_id', 'photo', 'updated_at']);

        $faces = [];
        
        foreach ($students as $student) {
            $faces[] = [
                'biometric_id' => trim($student->biometric_id),
                'photo_url' => \App\Support\Media::url($student->photo),
                'updated_at' => $student->updated_at->timestamp,
                'type' => 'student'
            ];
        }

        foreach ($staff as $s) {
            $faces[] = [
                'biometric_id' => trim($s->biometric_id),
                'photo_url' => \App\Support\Media::url($s->photo),
                'updated_at' => $s->updated_at->timestamp,
                'type' => 'staff'
            ];
        }

        return response()->json([
            'success' => true,
            'count' => count($faces),
            'faces' => $faces
        ]);
    }

    /**
     * Receive heartbeat from Go orchestrator with per-camera health stats.
     * POST /api/v1/agent/heartbeat
     */
    public function heartbeat(Request $request)
    {
        $orchestratorSecret = $request->header('X-Orchestrator-Secret');
        if ($orchestratorSecret !== env('ORCHESTRATOR_SECRET', 'super-secret-key')) {
            return response()->json(['error' => 'Unauthorized Orchestrator'], 401);
        }

        $validated = $request->validate([
            'cameras' => 'required|array',
            'cameras.*.stream_key' => 'required|string',
            'cameras.*.stream_connected' => 'required|boolean',
            'cameras.*.faces_loaded' => 'nullable|integer',
            'cameras.*.detection_fps' => 'nullable|numeric',
            'cameras.*.last_detection_at' => 'nullable|date',
            'cameras.*.mediamtx_path_active' => 'nullable|boolean',
        ]);

        $updated = 0;
        foreach ($request->input('cameras') as $camData) {
            $device = BiometricDevice::where('stream_key', $camData['stream_key'])
                ->where('push_mode', 'camera')
                ->first();

            if ($device) {
                $updateFields = [
                    'last_heartbeat_at' => now(),
                ];

                if (isset($camData['faces_loaded'])) {
                    $updateFields['faces_loaded'] = (int) $camData['faces_loaded'];
                }
                if (isset($camData['detection_fps'])) {
                    $updateFields['detection_fps'] = (float) $camData['detection_fps'];
                }

                // If stream is disconnected, mark status accordingly but don't deactivate
                if (!$camData['stream_connected']) {
                    $updateFields['status'] = 'active'; // Keep active for auto-reconnect
                }

                $device->update($updateFields);
                $updated++;
            }
        }

        return response()->json([
            'success' => true,
            'cameras_updated' => $updated,
        ]);
    }

    /**
     * Receive face detection logs from monitoring-mode cameras.
     * POST /api/v1/agent/detection-log
     */
    public function pushDetectionLog(Request $request)
    {
        $orchestratorSecret = $request->header('X-Orchestrator-Secret');
        if ($orchestratorSecret !== env('ORCHESTRATOR_SECRET', 'super-secret-key')) {
            return response()->json(['error' => 'Unauthorized Orchestrator'], 401);
        }

        $validated = $request->validate([
            'detections' => 'required|array|max:100',
            'detections.*.stream_key' => 'required|string',
            'detections.*.user_id' => 'nullable|string',
            'detections.*.name' => 'nullable|string',
            'detections.*.detection_type' => 'required|string|in:face,qr',
            'detections.*.confidence' => 'nullable|numeric',
            'detections.*.is_live' => 'nullable|boolean',
            'detections.*.snapshot_b64' => 'nullable|string',
            'detections.*.detected_at' => 'required|date',
        ]);

        $detections = $request->input('detections');

        // Dispatch to queue — respond immediately with 202 Accepted
        ProcessDetectionLogBatch::dispatch($detections)->onQueue('default');

        return response()->json([
            'success' => true,
            'queued' => count($detections),
        ], 202);
    }
}
