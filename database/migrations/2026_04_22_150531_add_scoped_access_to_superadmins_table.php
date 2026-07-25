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
        // 1. Add boolean flag to users table
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_restricted_admin')->default(false)->after('user_type');
        });

        // 2. Create pivot table for assignments
        Schema::create('managed_schools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['user_id', 'school_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('managed_schools');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_restricted_admin');
        });
    }
};
