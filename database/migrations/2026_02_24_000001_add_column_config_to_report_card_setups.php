<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_card_setups', function (Blueprint $table) {
            // Stores the marks table column structure as a JSON array of column definitions.
            // When null, MarkSheetService falls back to the legacy buildConsolidatedMarksTable().
            $table->json('column_config')->nullable()->after('template_id');

            // Stores visual style overrides: header colors, font sizes, border styles, etc.
            $table->json('style_config')->nullable()->after('column_config');

            // Stores which layout sections to show: attendance, signatures, grading scale, etc.
            $table->json('section_config')->nullable()->after('style_config');
        });
    }

    public function down(): void
    {
        Schema::table('report_card_setups', function (Blueprint $table) {
            $table->dropColumn(['column_config', 'style_config', 'section_config']);
        });
    }
};
