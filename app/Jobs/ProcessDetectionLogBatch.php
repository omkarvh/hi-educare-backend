<?php

namespace App\Jobs;

use App\Models\School\BiometricDevice;
use App\Models\School\FaceDetectionLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Processes a batch of face detection logs (monitoring mode) asynchronously.
 *
 * Handles: base64 decoding, snapshot file storage, and DB insert.
 * Dispatched from AgentApiController::pushDetectionLog().
 */
class ProcessDetectionLogBatch implements ShouldQueue
{
    use Queueable;

    /** @var int Max retry attempts before failing permanently */
    public int $tries = 3;

    /** @var int Backoff in seconds between retries */
    public int $backoff = 10;

    /**
     * @param array<int, array<string, mixed>> $detections Raw detection entries from the agent
     */
    public function __construct(
        private readonly array $detections
    ) {}

    public function handle(): void
    {
        $inserted = 0;

        foreach ($this->detections as $det) {
            try {
                $this->processSingleDetection($det);
                $inserted++;
            } catch (\Throwable $e) {
                Log::error('[DetectionLog] Failed to process detection', [
                    'stream_key' => $det['stream_key'] ?? 'unknown',
                    'user_id' => $det['user_id'] ?? null,
                    'error' => $e->getMessage(),
                ]);
                // Continue processing remaining detections — don't break batch
            }
        }

        if ($inserted > 0) {
            Log::info("[DetectionLog] Batch complete: {$inserted}/{$this->getDetectionCount()} records inserted.");
        }
    }

    private function processSingleDetection(array $det): void
    {
        $device = BiometricDevice::where('stream_key', $det['stream_key'])
            ->where('push_mode', 'camera')
            ->first();

        if (!$device) {
            return;
        }

        $snapshotPath = null;

        // Decode and save snapshot thumbnail if provided
        if (!empty($det['snapshot_b64'])) {
            $imageData = base64_decode($det['snapshot_b64']);
            if ($imageData !== false && strlen($imageData) > 100) {
                $date = now()->format('Y-m-d');
                $safeUserId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $det['user_id'] ?? 'unknown');
                $filename = now()->format('His') . '_' . $safeUserId . '_' . uniqid() . '.jpg';
                $relativePath = "biometric-snapshots/{$device->school_id}/{$date}/{$filename}";

                Storage::disk('public')->put($relativePath, $imageData);
                $snapshotPath = $relativePath;
            }
        }

        FaceDetectionLog::create([
            'school_id' => $device->school_id,
            'biometric_device_id' => $device->id,
            'detected_user_id' => $det['user_id'] ?? null,
            'detected_name' => $det['name'] ?? null,
            'detection_type' => $det['detection_type'],
            'confidence' => $det['confidence'] ?? null,
            'is_live' => $det['is_live'] ?? true,
            'snapshot_path' => $snapshotPath,
            'detected_at' => $det['detected_at'],
        ]);
    }

    private function getDetectionCount(): int
    {
        return count($this->detections);
    }
}
