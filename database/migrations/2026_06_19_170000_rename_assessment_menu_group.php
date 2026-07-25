<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * Renames the sidebar group label "Continuous Assessment" → "Assessment".
 * Runs after the wiring/menu migrations, so it covers both existing databases
 * and fresh installs (children link by id, not by name — rename is safe).
 * Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        MasterMenuItem::where('name', 'Continuous Assessment')
            ->where('module_key', 'assessment')
            ->whereNull('route')
            ->update(['name' => 'Assessment']);
    }

    public function down(): void
    {
        MasterMenuItem::where('name', 'Assessment')
            ->where('module_key', 'assessment')
            ->whereNull('route')
            ->update(['name' => 'Continuous Assessment']);
    }
};
