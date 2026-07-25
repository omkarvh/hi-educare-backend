<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use App\Support\NotificationMockFactory;
use Illuminate\Console\Command;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use ReflectionClass;

class NotifyTestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notify:test 
                            {notification? : The class name of the notification (e.g. LoginOtpNotification)}
                            {--all : Send ALL discovered notifications (Bulk Mode)}
                            {--school= : School ID to use for configuration}
                            {--user= : User ID to use as recipient}
                            {--email= : Override recipient email}
                            {--phone= : Override recipient WhatsApp number}
                            {--token= : Add a test FCM device token}
                            {--channel= : Comma-separated list of channels to force (mail,whatsapp,fcm)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Universal Notification Tester for debugging Email, WhatsApp, and Push dispatches.';

    protected $mockFactory;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->mockFactory = new NotificationMockFactory();
        
        $availableNotifications = $this->discoverNotifications();

        if (empty($availableNotifications)) {
            $this->error("No notifications found in app/Notifications directory.");
            return;
        }

        // 1. Bulk Mode logic
        if ($this->option('all')) {
            $this->bulkTest($availableNotifications);
            return;
        }

        // 2. Interactive / Specific Mode logic
        $targetClass = $this->argument('notification');

        if (!$targetClass) {
            $choices = array_map(fn($n) => $n['short_name'], $availableNotifications);
            $shortName = $this->choice('Select a notification to test', $choices);
            $target = collect($availableNotifications)->firstWhere('short_name', $shortName);
        } else {
            // Find by short name or full class name
            $target = collect($availableNotifications)->first(function ($n) use ($targetClass) {
                return $n['short_name'] === $targetClass || $n['class'] === $targetClass || $n['class'] === "App\\Notifications\\" . $targetClass;
            });
        }

        if (!$target) {
            $this->error("Notification [{$targetClass}] not found.");
            return;
        }

        $this->fireNotification($target['class']);
    }

    /**
     * Lists and fires ALL notifications.
     */
    protected function bulkTest(array $notifications)
    {
        $this->info("🚀 Starting Bulk Notification Test (Total: " . count($notifications) . ")");
        $this->warn("This will trigger REAL dispatches for every notification type.");
        
        if (!$this->confirm('Are you ready to proceed?', true)) {
            return;
        }

        $bar = $this->output->createProgressBar(count($notifications));
        $bar->start();

        foreach ($notifications as $notification) {
            $this->fireNotification($notification['class'], true);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("✅ Bulk Test Completed. Check logs for channel-specific results.");
    }

    /**
     * Logic to instantiate and send a specific notification.
     */
    protected function fireNotification(string $className, bool $silent = false)
    {
        if (!$silent) $this->info("Testing notification: {$className}");

        try {
            // 2. Resolve School
            $schoolId = $this->option('school');
            $school = $schoolId ? School::find($schoolId) : School::first();
            
            if (!$school) {
                throw new \Exception("No school found. Please provide --school=ID.");
            }

            // 1. Instantiate the Notification with Mock Data (NOW SCHOOL AWARE)
            $this->mockFactory->setSchool($school);
            $instance = $this->mockFactory->make($className);

            if (!$instance) {
                throw new \Exception("Could not instantiate class: {$className}");
            }

            // Inject school if notification supports it (common in this app)
            $reflection = new ReflectionClass($instance);
            if ($reflection->hasProperty('school')) {
                $prop = $reflection->getProperty('school');
                if ($prop->isPublic()) {
                    $instance->school = $school;
                }
            }

            // 3. Resolve Recipient
            $userId = $this->option('user');
            $recipient = $userId ? User::find($userId) : User::first();

            if (!$recipient) {
                // If no user exists, create a minimal mock (advanced: could use a synthetic object)
                $this->error("No recipient (User) found. Please create a user or provide --user=ID.");
                return;
            }

            // 4. Handle Overrides
            if ($this->option('email')) {
                $recipient->email = $this->option('email');
            }

            if ($this->option('phone')) {
                // Determine if it should go into staff or student phone depending on notification logic
                // For simplicity, we just inject it into a temporary property that channels can read
                $recipient->test_phone_override = $this->option('phone');
            }

            if ($this->option('token')) {
                $recipient->test_fcm_token_override = $this->option('token');
            }

            // 5. Fire!
            $requestedChannels = $this->option('channel') ? explode(',', $this->option('channel')) : (array) $instance->via($recipient);
            
            // Filter out SMS by default during testing to avoid gateway errors
            $channels = array_filter($requestedChannels, function($channel) {
                $channelName = is_string($channel) ? $channel : get_class($channel);
                return !str_contains($nameLower = strtolower($channelName), 'sms');
            });

            if (!$silent) $this->line("Channels targeted: " . implode(', ', (array) $channels));

            // Use sendNow to bypass queue and preserve dynamic property overrides (email/phone/token)
            // We pass the filtered channels to ensure SMS is skipped
            NotificationFacade::sendNow($recipient, $instance, (array) $channels);

            if (!$silent) $this->info("✅ Dispatch triggered successfully.");

        } catch (\Exception $e) {
            $this->error("❌ Error firing {$className}: " . $e->getMessage());
            Log::error("NotifyTestCommand Error [{$className}]: " . $e->getTraceAsString());
        }
    }

    /**
     * Recursively find all notifications in app/Notifications.
     */
    protected function discoverNotifications(): array
    {
        $path = app_path('Notifications');
        if (!File::isDirectory($path)) return [];

        $found = [];
        $files = File::allFiles($path);

        foreach ($files as $file) {
            $relativePath = $file->getRelativePathname();
            $className = 'App\\Notifications\\' . str_replace(['/', '.php'], ['\\', ''], $relativePath);
            
            if (class_exists($className)) {
                $reflection = new ReflectionClass($className);
                if (!$reflection->isAbstract()) {
                    $found[] = [
                        'short_name' => $reflection->getShortName(),
                        'class' => $className
                    ];
                }
            }
        }

        return $found;
    }
}
