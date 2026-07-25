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
    Schema::create('student_transports', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->foreignId('student_id')->constrained()->onDelete('cascade');
        $table->foreignId('transport_route_id')->constrained()->onDelete('cascade');
        $table->foreignId('route_stop_id')->constrained()->onDelete('cascade'); // Which stop is theirs
        $table->enum('status', ['boarded', 'departed', 'absent'])->nullable(); // For daily check-in/out
        $table->timestamps();

        $table->unique(['student_id']); // A student can only be on one route at a time
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_transports');
    }
};
