<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ProcessBiometricAttendance;
use Illuminate\Support\Facades\Log;

class ProcessBiometricAttendanceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:process-biometric';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manually trigger the biometric attendance processing job';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Dispatching biometric attendance processing job to queue...');
        Log::info('attendance:process-biometric command triggered.');

        try {
            // Dispatch to queue (async) — processed by the queue:work worker.
            // Previously used dispatchSync() which blocked the scheduler process
            // for the entire batch duration, causing CPU stacking when multiple
            // schedule:run ticks overlapped.
            ProcessBiometricAttendance::dispatch();

            $this->info('Job dispatched to queue successfully.');
            Log::info('attendance:process-biometric job dispatched to queue.');
            return 0;
        } catch (\Exception $e) {
            $errorMsg = $e->getMessage() . "\n" . $e->getTraceAsString();
            $this->error('Job dispatch failed: ' . $e->getMessage());
            Log::error('attendance:process-biometric command failed: ' . $errorMsg);
            return 1;
        }
    }
}
