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
        Schema::table('subjects', function (Blueprint $table) {
            $table->enum('type', ['compulsory', 'elective'])->default('compulsory')->after('subject_code');
            $table->string('elective_group_name')->nullable()->after('type'); // e.g. "Science Options"
            
            // Index for faster filtering
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'elective_group_name']);
        });
    }
};
