<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('notification_types')->updateOrInsert(
            ['name' => 'student_attendance'],
            ['description' => 'Sent when a student is marked as Present or Late.']
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('notification_types')->where('name', 'student_attendance')->delete();
    }
};
