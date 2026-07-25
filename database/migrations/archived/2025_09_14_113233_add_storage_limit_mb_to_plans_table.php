<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('plans', function (Blueprint $table) {
        // Storage limit in Megabytes. Default to 1GB (1024 MB).
        $table->unsignedInteger('storage_limit_mb')->default(1024)->after('price_yearly');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            //
        });
    }
};
