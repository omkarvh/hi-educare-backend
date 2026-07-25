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
    Schema::create('complaints', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->string('complainant_name');
        $table->string('phone');
        $table->string('type'); // E.g., Academic, Transport, Administrative
        $table->text('description');
        $table->text('action_taken')->nullable();
        $table->date('complaint_date');
        $table->foreignId('assigned_to')->nullable()->constrained('staff')->onDelete('set null');
        $table->enum('status', ['Open', 'In Progress', 'Resolved', 'Closed'])->default('Open');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
