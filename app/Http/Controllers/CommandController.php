<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class CommandController extends Controller
{
    /**
     * Run a whitelisted Artisan command.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function run(Request $request)
    {
        // 1. Authenticate the request
        if ($request->secret !== config('app.command_secret_key')) {
            Log::warning('Unauthorized attempt to run command.', ['ip' => $request->ip()]);
            abort(403, 'Unauthorized Access.');
        }

        // 2. Get the command name from the request
        $commandName = $request->command;
        $parameters = $request->except(['secret', 'command']);

        // 3. Whitelist of allowed commands
        $allowedCommands = [
            'schedule:run', // MASTER CRON: Runs all scheduled tasks
            'attendance:fetch-zkteco',
            'attendance:process-biometric',
            'subscription:process-expirations',
            'fees:calculate-fines',
            'school:send-daily-summary',
            'backup:clean',
            'audit:prune',
            'school:backup',
            'fees:send-reminders',
            'fees:send-invoices',
            'school:process-scheduled-tasks',
            'gps:simulate-ping',
        ];

        if (!in_array($commandName, $allowedCommands)) {
            Log::error('Attempt to run a non-whitelisted command.', ['command' => $commandName]);
            abort(400, 'This command is not allowed.');
        }

        try {
            // 4. Execute the command
            Artisan::call($commandName, $parameters);

            // 5. Capture and return the output
            $output = Artisan::output();

            // Return the output in a clean, readable format
            return response($output, 200)->header('Content-Type', 'text/plain');
        } catch (\Exception $e) {
            Log::error("Error running command '{$commandName}': " . $e->getMessage());
            return response("An error occurred: " . $e->getMessage(), 500);
        }
    }
}
