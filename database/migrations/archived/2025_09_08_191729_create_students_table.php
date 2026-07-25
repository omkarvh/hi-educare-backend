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
        Schema::create('students', function (Blueprint $table) {
    $table->id();
    $table->foreignId('school_id')->constrained()->onDelete('cascade');
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // For parent/student login
    $table->string('admission_no')->unique();
    $table->string('roll_no');
    $table->string('first_name');
    $table->string('last_name');
    $table->string('gender');
    $table->date('date_of_birth');
    $table->string('photo')->nullable();
    $table->string('parent_name');
    $table->string('parent_phone');
    $table->text('address')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
