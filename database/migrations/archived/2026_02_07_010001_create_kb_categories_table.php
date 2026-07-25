<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->comment('NULL = global/platform-level category');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('For tree structure');
            $table->string('name');
            $table->string('slug');
            $table->string('icon')->nullable()->comment('FontAwesome or custom icon class');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->enum('visibility', ['public', 'staff', 'admin'])->default('public')
                ->comment('public=everyone, staff=staff+admin, admin=admin only');
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('parent_id')->references('id')->on('kb_categories')->nullOnDelete();

            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_categories');
    }
};
