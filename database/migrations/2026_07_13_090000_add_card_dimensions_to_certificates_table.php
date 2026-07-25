<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Physical card dimensions for print imposition (N-up layout on A4/A3/Letter).
     * Null = flow document (certificate/letter) with no fixed physical size.
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->decimal('card_width_mm', 6, 2)->nullable()->after('type');
            $table->decimal('card_height_mm', 6, 2)->nullable()->after('card_width_mm');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['card_width_mm', 'card_height_mm']);
        });
    }
};
