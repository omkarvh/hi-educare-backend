<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional back side for card templates (Phase 3 of the certificate/ID-card
     * overhaul): render-ready HTML + fabric JSON source, mirroring the front's
     * content/content_json pair. Currently authored via the Canvas Designer's
     * Front/Back tabs; generation offers duplex or side-by-side imposition.
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->longText('back_content')->nullable()->after('content_json');
            $table->longText('back_content_json')->nullable()->after('back_content');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['back_content', 'back_content_json']);
        });
    }
};
