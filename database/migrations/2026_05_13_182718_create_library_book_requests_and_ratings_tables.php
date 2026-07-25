<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_book_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->morphs('member'); // member_type, member_id (for Student, Employee)
            $table->enum('status', ['pending', 'approved', 'rejected', 'fulfilled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('library_book_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $table->morphs('member'); // member_type, member_id
            $table->unsignedTinyInteger('rating')->comment('1 to 5 stars');
            $table->text('review')->nullable();
            $table->timestamps();
            
            // A member can only rate a specific book once
            $table->unique(['library_book_id', 'member_type', 'member_id'], 'unique_member_rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_book_ratings');
        Schema::dropIfExists('library_book_requests');
    }
};
