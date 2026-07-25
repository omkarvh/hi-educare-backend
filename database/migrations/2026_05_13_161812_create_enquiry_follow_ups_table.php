<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the enquiry_follow_ups table for tracking follow-up interactions
     * on admission enquiries. Each row = one follow-up event.
     */
    public function up(): void
    {
        Schema::create('enquiry_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_enquiry_id')->constrained('admission_enquiries')->onDelete('cascade');
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->date('follow_up_date');
            $table->date('next_follow_up_date')->nullable();
            $table->enum('response', ['Interested', 'Not Interested', 'Undecided', 'Call Back', 'No Response'])->default('Undecided');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['admission_enquiry_id', 'follow_up_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enquiry_follow_ups');
    }
};
