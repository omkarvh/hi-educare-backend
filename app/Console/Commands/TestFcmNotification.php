<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\User;
use App\Models\FcmDeviceToken;
use App\Services\FcmService;
use Illuminate\Support\Facades\Log;

class TestFcmNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:fcm {--school=1 : The ID of the school to test} {--user= : Optional: Test only for a specific user ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a bulk test push notification to all registered devices in a school.';

    /**
     * Execute the console command.
     */
    public function handle(FcmService $fcmService)
    {
        $schoolId = $this->option('school');
        $userId = $this->option('user');

        $school = School::find($schoolId);
        if (!$school) {
            $this->error("School with ID {$schoolId} not found.");
            return Command::FAILURE;
        }

        if (!$school->fcm_enabled) {
            $this->warn("Note: FCM is currently DISABLED in settings for {$school->name}. Notifications may be skipped by the channel logic.");
        }

        $this->info("🚀 Starting Bulk FCM Test for: {$school->name}");

        $query = FcmDeviceToken::where('school_id', $schoolId)->active();

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $tokens = $query->get();

        if ($tokens->isEmpty()) {
            $this->error("No active FCM tokens found for " . ($userId ? "User {$userId}" : "School {$schoolId}") . ".");
            $this->line("Ensure you have logged into the mobile app at least once to register a token.");
            return Command::FAILURE;
        }

        $this->info("Found " . $tokens->count() . " active device(s). Sending test payload...");

        $title = "🔔 System Test: " . $school->short_name;
        $body = "This is a bulk test notification from the school management system. Sent at: " . now()->format('H:i:s');
        $data = [
            'type' => 'test_notification',
            'sent_at' => now()->toIso8601String(),
            'school_id' => (string) $schoolId
        ];

        $successCount = 0;
        $failCount = 0;

        $bar = $this->output->createProgressBar($tokens->count());
        $bar->start();

        foreach ($tokens as $deviceToken) {
            try {
                // We use the service directly to bypass school-disable checks if we want to force test,
                // but usually it's better to respect settings. 
                // For this TEST command, we call fcmService->sendToTokens directly.
                $fcmService->sendToTokens([$deviceToken->token], $title, $body, $data);
                $successCount++;
            } catch (\Exception $e) {
                Log::error("FCM Test Failed for token {$deviceToken->id}: " . $e->getMessage());
                $failCount++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("✅ Test Complete!");
        $this->line("Successfully Dispatched: <info>{$successCount}</info>");
        if ($failCount > 0) {
            $this->line("Failed: <error>{$failCount}</error> (Check laravel.log for errors)");
        }

        return Command::SUCCESS;
    }
}
