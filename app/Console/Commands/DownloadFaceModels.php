<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class DownloadFaceModels extends Command
{
    protected $signature = 'assets:download-face-models';
    protected $description = 'Downloads face-api.js weights and model configurations from jsdelivr CDN so they work completely offline.';

    public function handle(): int
    {
        $modelsDir = public_path('models');
        if (!File::isDirectory($modelsDir)) {
            File::makeDirectory($modelsDir, 0755, true);
        }

        $modelFiles = [
            'ssd_mobilenetv1_model-weights_manifest.json',
            'ssd_mobilenetv1_model-shard1',
            'face_landmark_68_model-weights_manifest.json',
            'face_landmark_68_model-shard1',
            'face_recognition_model-weights_manifest.json',
            'face_recognition_model-shard1'
        ];

        $this->info("Downloading face-api.js model files...");
        foreach ($modelFiles as $file) {
            $url = "https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/" . $file;
            $localPath = $modelsDir . '/' . $file;

            if (File::exists($localPath)) {
                $this->line("Already exists: $file");
                continue;
            }

            $this->line("Downloading: $file");
            $response = Http::timeout(30)->get($url);
            if ($response->successful()) {
                File::put($localPath, $response->body());
            } else {
                $this->error("Failed to download: $file (HTTP Status: " . $response->status() . ")");
            }
        }

        $this->info("Face models downloaded successfully to public/models/!");
        return Command::SUCCESS;
    }
}
