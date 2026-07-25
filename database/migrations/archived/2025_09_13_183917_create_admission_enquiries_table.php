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
    Schema::create('admission_enquiries', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->string('student_name');
        $table->string('class_name'); // The class they are interested in
        $table->string('parent_name');
        $table->string('phone');
        $table->string('email')->nullable();
        $table->string('source')->nullable(); // e.g., Walk-in, Phone Call
        $table->text('notes')->nullable();
        $table->date('enquiry_date');
        $table->date('follow_up_date')->nullable();
        $table->enum('status', ['Pending', 'Followed-up', 'Admitted', 'Lost'])->default('Pending');
        $table->foreignId('assigned_to')->nullable()->constrained('staff')->onDelete('set null');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_enquiries');
    }
};
