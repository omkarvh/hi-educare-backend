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
        Schema::table('staff_attendances', function (Blueprint $table) {
            // Add a method column to track how attendance was taken
            $table->string('method')->default('manual')->after('status');
            
            // Rename 'note' to 'remarks' for consistency with the students table
            $table->renameColumn('note', 'remarks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropColumn('method');
            $table->renameColumn('remarks', 'note');
        });
    }
};