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
        Schema::table('online_exam_answers', function (Blueprint $table) {
            // Change the column to allow NULL values
            $table->string('submitted_answer')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('online_exam_answers', function (Blueprint $table) {
            // Revert the column to NOT NULL
            // Note: This might fail if you have existing NULL data
            $table->string('submitted_answer')->nullable(false)->change();
        });
    }
};