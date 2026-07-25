<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_employment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();

            // promotion | transfer | demotion | salary_revision | confirmation | deputation
            $table->string('event_type');
            $table->date('effective_date');

            $table->string('from_designation')->nullable();
            $table->string('to_designation')->nullable();
            $table->string('from_department')->nullable();
            $table->string('to_department')->nullable();
            $table->decimal('from_salary', 12, 2)->nullable();
            $table->decimal('to_salary', 12, 2)->nullable();

            $table->foreignId('salary_template_id')->nullable()->constrained('salary_templates')->nullOnDelete();

            $table->text('reason')->nullable();
            $table->string('order_reference')->nullable();
            $table->string('document_path')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['school_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_employment_events');
    }
};
