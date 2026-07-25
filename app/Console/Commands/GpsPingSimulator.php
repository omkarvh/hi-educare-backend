<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GpsPingSimulator extends Command
{
    /**
     * The name and signature of the console command.
     * @var string
     */
    protected $signature = 'gps:simulate-ping {imei? : The specific IMEI to simulate. If not provided, a random trackable vehicle will be chosen.}';

    /**
     * The console command description.
     * @var string
     */
    protected $description = 'Simulates a GPS device sending a tracking ping to the API endpoint.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting GPS Ping Simulation...");

        $imei = $this->argument('imei');
        $vehicle = null;

        // --- Find a Vehicle to Simulate ---
        if ($imei) {
            $this->line("Attempting to find vehicle with IMEI: {$imei}");
            $vehicle = Vehicle::where('gps_device_imei', $imei)->first();
        } else {
            $this->line("No IMEI provided. Searching for a random, active, trackable vehicle...");
            $vehicle = Vehicle::where('tracking_enabled', true)
                ->whereNotNull('gps_device_imei')
                ->whereNotNull('api_token')
                ->inRandomOrder()
                ->first();
        }

        // --- Validation Checks ---
        if (!$vehicle) {
            $this->error("Could not find a configured and trackable vehicle to simulate.");
            $this->comment("Check that you have a vehicle with 'Tracking Enabled', a 'GPS Device IMEI', and an 'API Token' set.");
            return 1;
        }

        if (!$vehicle->tracking_enabled) {
            $this->error("Vehicle '{$vehicle->vehicle_number}' found, but tracking is disabled for it in the settings.");
            return 1;
        }

        $this->info("Found vehicle to simulate: '{$vehicle->vehicle_number}' (IMEI: {$vehicle->gps_device_imei})");

        // --- Prepare the Fake GPS Data (Payload) ---
        $payload = [
            'imei' => $vehicle->gps_device_imei,
            'api_key' => $vehicle->api_token,
            'lat' => 21.2514 + (rand(-100, 100) / 10000),
            'lng' => 81.6296 + (rand(-100, 100) / 10000),
            'speed' => rand(20, 60),
        ];

        // --- THE FIX: Build the full URL manually from the config ---
        $apiUrl = rtrim(config('app.url'), '/') . '/api/track';

        $this->line("Sending POST request to: " . $apiUrl);
        $this->info("Payload: " . json_encode($payload));

        // --- Make the HTTP Request using the full URL ---
        $response = Http::post($apiUrl, $payload);

        // --- Report the Result ---
        if ($response->successful()) {
            $this->info("API Response: SUCCESS (200 OK)");
            $this->comment("The tracking data was accepted and dispatched to the queue for processing.");
        } else {
            $this->error("API Response: FAILED ({$response->status()})");
            $this->comment("Response Body: " . $response->body());
        }

        return 0;
    }
}
