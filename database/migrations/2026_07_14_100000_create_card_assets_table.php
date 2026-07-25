<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reusable design assets for the Card Designer's Uploads library (Phase 4 E6).
 * A NULL school_id = a global asset uploaded by a superadmin, available to every
 * school; a set school_id = that school's private upload.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('type', 20)->default('image'); // image | logo | signature
            $table->string('name');
            $table->string('path');
            $table->string('disk', 20)->default('public');
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_assets');
    }
};
