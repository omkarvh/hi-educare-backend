<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('due_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->unsignedInteger('slip_number');
            $table->string('slip_code', 20);
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->date('month');
            $table->decimal('previous_due', 10, 2)->default(0);
            $table->decimal('current_month_total', 10, 2)->default(0);
            $table->decimal('total_balance_due', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'month']);
            $table->unique(['school_id', 'slip_number']);
            $table->index(['school_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('due_slips');
    }
};
