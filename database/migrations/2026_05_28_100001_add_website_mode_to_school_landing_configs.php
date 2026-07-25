<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_landing_configs', function (Blueprint $table): void {
            $table->string('website_mode', 20)->default('theme')->after('is_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('school_landing_configs', function (Blueprint $table): void {
            $table->dropColumn('website_mode');
        });
    }
};
