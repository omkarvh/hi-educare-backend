<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitemap_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 50)->unique();
            $table->string('label', 100);
            $table->boolean('is_enabled')->default(false);
            $table->string('url_prefix', 100)->default('');
            $table->decimal('priority', 2, 1)->default(0.8);
            $table->string('frequency', 20)->default('weekly');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitemap_configurations');
    }
};
