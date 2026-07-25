<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CronLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Scheduling\Schedule;
use Carbon\Carbon;

class CronMonitoringController extends Controller
{
    /**
     * Display the cron monitoring dashboard.
     */
    public function index()
    {
        // 1. Get Scheduled Tasks from Laravel
        $schedule = app(Schedule::class);
        $scheduledTasks = collect($schedule->events())->map(function ($event) {
            return [
                'command' => $this->cleanupCommandName($event->command),
                'expression' => $event->expression,
                'next_run' => $event->nextRunDate()->toDateTimeString(),
                'timezone' => $event->timezone,
                'description' => $event->description,
            ];
        });

        // 2. Scan app/Console/Commands for ALL available system commands
        $availableCommands = [];
        $commandFiles = glob(app_path('Console/Commands/*.php'));

        foreach ($commandFiles as $file) {
            $className = 'App\\Console\\Commands\\' . basename($file, '.php');
            if (class_exists($className) && ! (new \ReflectionClass($className))->isAbstract()) {
                try {
                    $instance = app($className);
                    // Check if it's a command and get its signature
                    if (method_exists($instance, 'getName') && $instance->getName()) {
                        $availableCommands[] = [
                            'name' => $instance->getName(),
                            'description' => $instance->getDescription(),
                        ];
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        // 3. Get Execution History
        $recentLogs = CronLog::orderBy('created_at', 'desc')->paginate(50);

        // 4. System Health (Check if any cron is stale - last 24 hours)
        $isCronRunning = CronLog::where('started_at', '>', now()->subDay())->exists();

        return view('superadmin.cron.index', compact('scheduledTasks', 'availableCommands', 'recentLogs', 'isCronRunning'));
    }

    /**
     * View specific log details.
     */
    public function show($id)
    {
        $log = CronLog::findOrFail($id);
        return view('superadmin.cron.show', compact('log'));
    }

    /**
     * Manually run a command.
     */
    public function runCommand(Request $request)
    {
        $command = $request->input('command');

        try {
            Artisan::call($command);
            return back()->with('success', "Command '{$command}' executed successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to run '{$command}': " . $e->getMessage());
        }
    }

    /**
     * Cleanup PHP binary path from command strings.
     */
    protected function cleanupCommandName($fullCommand)
    {
        // Extracts "artisan <command>" part
        if (preg_match("/artisan\s+([^\s]+)/", $fullCommand, $matches)) {
            return $matches[1];
        }
        return $fullCommand;
    }
}
