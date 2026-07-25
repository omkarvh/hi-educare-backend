<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\FaceVector;
use App\Models\Student;
use App\Models\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateFaceVectors extends Command
{
    /** @var string */
    protected $signature = 'face:generate-vectors
        {--school= : Process only a specific school ID}
        {--limit=50 : Maximum number of users to process per run}
        {--type=all : User type to process: student, staff, or all}
        {--dry-run : Show what would be processed without actually running}';

    /** @var string */
    protected $description = 'Generate face vectors from profile photos for users who have not enrolled via the app/web. Requires Node.js with @vladmandic/face-api.';

    public function handle(): int
    {
        // 1. Check if Node.js is available
        $nodeCheck = $this->checkNodeJs();
        if (!$nodeCheck) {
            $this->error('❌ Node.js is not available on this system.');
            $this->line('   Face vectors can only be generated via the Flutter app or web portal.');
            $this->line('   To enable cron auto-enrollment, install Node.js and run:');
            $this->line('   cd ' . base_path('scripts') . ' && npm install @vladmandic/face-api canvas @tensorflow/tfjs-node');

            return self::FAILURE;
        }

        // 2. Check if the extraction script exists
        $scriptPath = base_path('scripts/extract_face_vector.js');
        if (!file_exists($scriptPath)) {
            $this->error("❌ Extraction script not found: {$scriptPath}");
            $this->line('   Run: php artisan face:install-scripts');

            return self::FAILURE;
        }

        $limit = (int) $this->option('limit');
        $schoolId = $this->option('school') ? (int) $this->option('school') : null;
        $type = $this->option('type');
        $dryRun = (bool) $this->option('dry-run');

        $processed = 0;
        $failed = 0;
        $skipped = 0;

        // 3. Process students with profile photos but no face vector
        if ($type === 'all' || $type === 'student') {
            $query = Student::whereNotNull('photo')
                ->where('photo', '!=', '')
                ->where('status', 'active')
                ->whereHas('user', function ($q) {
                    $q->whereDoesntHave('faceVector');
                })
                ->with('user:id,school_id')
                ->limit($limit);

            if ($schoolId) {
                $query->where('school_id', $schoolId);
            }

            $students = $query->get();

            $this->info("📷 Found {$students->count()} students with photos but no face vector.");

            foreach ($students as $student) {
                if ($processed >= $limit) {
                    break;
                }

                $photoPath = Storage::disk('public')->path($student->photo);
                if (!file_exists($photoPath)) {
                    $this->warn("  ⚠ Photo file missing: {$student->photo} (Student: {$student->first_name} {$student->last_name})");
                    $skipped++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("  [DRY-RUN] Would process: {$student->first_name} {$student->last_name} ({$student->photo})");
                    $processed++;
                    continue;
                }

                $vector = $this->extractVector($scriptPath, $photoPath);
                if ($vector === null) {
                    $this->warn("  ✗ No face detected in photo: {$student->first_name} {$student->last_name}");
                    $failed++;
                    continue;
                }

                FaceVector::create([
                    'user_id'       => $student->user_id,
                    'school_id'     => $student->school_id,
                    'vector'        => $vector,
                    'model_version' => 'faceapi-0.22',
                    'source'        => 'cron',
                    'is_active'     => true,
                ]);

                $this->info("  ✓ {$student->first_name} {$student->last_name}");
                $processed++;
            }
        }

        // 4. Process staff with profile photos but no face vector
        if ($type === 'all' || $type === 'staff') {
            $query = Staff::whereNotNull('photo')
                ->where('photo', '!=', '')
                ->whereHas('user', function ($q) {
                    $q->whereDoesntHave('faceVector');
                })
                ->with('user:id,school_id')
                ->limit($limit - $processed);

            if ($schoolId) {
                $query->where('school_id', $schoolId);
            }

            $staffMembers = $query->get();

            $this->info("📷 Found {$staffMembers->count()} staff with photos but no face vector.");

            foreach ($staffMembers as $staffMember) {
                if ($processed >= $limit) {
                    break;
                }

                $photoPath = Storage::disk('public')->path($staffMember->photo);
                if (!file_exists($photoPath)) {
                    $this->warn("  ⚠ Photo file missing: {$staffMember->photo}");
                    $skipped++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("  [DRY-RUN] Would process: Staff #{$staffMember->id} ({$staffMember->photo})");
                    $processed++;
                    continue;
                }

                $vector = $this->extractVector($scriptPath, $photoPath);
                if ($vector === null) {
                    $this->warn("  ✗ No face detected in photo: Staff #{$staffMember->id}");
                    $failed++;
                    continue;
                }

                FaceVector::create([
                    'user_id'       => $staffMember->user_id,
                    'school_id'     => $staffMember->school_id,
                    'vector'        => $vector,
                    'model_version' => 'faceapi-0.22',
                    'source'        => 'cron',
                    'is_active'     => true,
                ]);

                $this->info("  ✓ Staff #{$staffMember->id}");
                $processed++;
            }
        }

        // 5. Summary
        $this->newLine();
        $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("✅ Processed: {$processed}");
        $this->warn("✗  Failed:    {$failed}");
        $this->warn("⚠  Skipped:   {$skipped}");

        Log::info('face:generate-vectors completed', compact('processed', 'failed', 'skipped'));

        return self::SUCCESS;
    }

    /**
     * Extract face vector from an image file using the Node.js helper.
     *
     * @return array<int, float>|null
     */
    private function extractVector(string $scriptPath, string $imagePath): ?array
    {
        $cmd = sprintf(
            'node %s %s 2>&1',
            escapeshellarg($scriptPath),
            escapeshellarg($imagePath)
        );

        $output = shell_exec($cmd);

        if (empty($output)) {
            Log::warning('face:generate-vectors: Node.js returned empty output', [
                'image' => $imagePath,
            ]);

            return null;
        }

        $data = json_decode(trim($output), true);

        if (!is_array($data) || !isset($data['vector']) || !is_array($data['vector'])) {
            Log::warning('face:generate-vectors: Invalid response from Node.js', [
                'image'  => $imagePath,
                'output' => substr(trim($output), 0, 500),
            ]);

            return null;
        }

        return array_map('floatval', $data['vector']);
    }

    /**
     * Check if Node.js is available on the system.
     */
    private function checkNodeJs(): bool
    {
        $output = shell_exec('node --version 2>&1');

        return $output !== null && str_starts_with(trim($output), 'v');
    }
}
