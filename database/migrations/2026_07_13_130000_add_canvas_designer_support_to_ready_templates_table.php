<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canvas Designer gallery support: a ReadyTemplate with `content_json`
     * opens in the full-screen fabric designer instead of Summernote when
     * picked from the gallery. Card mm size seeds the designer canvas.
     */
    public function up(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            $table->longText('content_json')->nullable()->after('content');
            $table->decimal('card_width_mm', 6, 2)->nullable()->after('content_json');
            $table->decimal('card_height_mm', 6, 2)->nullable()->after('card_width_mm');
        });
    }

    public function down(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            $table->dropColumn(['content_json', 'card_width_mm', 'card_height_mm']);
        });
    }
};
