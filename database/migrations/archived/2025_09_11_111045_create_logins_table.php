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
    Schema::create('logins', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->string('username')->unique();
        $table->string('password'); // Note: For simplicity, we'll store the plain text password.
                                     // In a high-security app, you'd hash this and store the plain one temporarily.
        $table->string('plain_password'); // To show to the admin
        $table->morphs('loginable'); // Creates `loginable_id` and `loginable_type`
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logins');
    }
};
