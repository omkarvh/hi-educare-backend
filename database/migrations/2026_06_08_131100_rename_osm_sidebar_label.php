<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * Shortens the OSM sidebar group label from "Digital Evaluation (OSM)" to
 * "OSM Module" so it no longer truncates in the AdminLTE sidebar.
 */
return new class extends Migration
{
    public function up(): void
    {
        MasterMenuItem::where('name', 'Digital Evaluation (OSM)')
            ->update(['name' => 'OSM Module']);
    }

    public function down(): void
    {
        MasterMenuItem::where('name', 'OSM Module')
            ->update(['name' => 'Digital Evaluation (OSM)']);
    }
};
