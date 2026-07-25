<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apps_tools_registry', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('category', 50);
            $table->string('icon', 100);
            $table->string('route', 255);
            $table->json('roles_json');
            $table->enum('status', ['active', 'beta', 'coming_soon', 'disabled'])->default('active');
            $table->boolean('is_new')->default(false);
            $table->boolean('is_popular')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps_tools_registry');
    }
};
