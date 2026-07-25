<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('academic_session_id')->constrained()->onDelete('cascade');
            $table->foreignId('timetable_id')->constrained()->onDelete('cascade'); // the period being covered
            $table->date('date'); // the specific calendar date of the absence
            $table->foreignId('original_staff_id')->constrained('staff')->onDelete('cascade');
            $table->foreignId('substitute_staff_id')->constrained('staff')->onDelete('cascade');
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One cover assignment per period per date.
            $table->unique(['timetable_id', 'date'], 'tt_sub_period_date_unique');
            $table->index(['school_id', 'date']);
            $table->index(['substitute_staff_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_substitutions');
    }
};
