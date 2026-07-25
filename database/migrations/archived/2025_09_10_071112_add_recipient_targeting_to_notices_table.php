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
        Schema::table('notices', function (Blueprint $table) {
            // Who the notice is for: e.g., 'all', 'parents', 'staff', 'class', 'section'
            $table->string('recipient_type')->default('all')->after('published_at');
            
            // These two columns create the polymorphic relationship
            $table->unsignedBigInteger('noticable_id')->nullable()->after('recipient_type');
            $table->string('noticable_type')->nullable()->after('noticable_id');

            // Add an index for faster queries
            $table->index(['noticable_id', 'noticable_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->dropIndex(['noticable_id', 'noticable_type']);
            $table->dropColumn(['recipient_type', 'noticable_id', 'noticable_type']);
        });
    }
};