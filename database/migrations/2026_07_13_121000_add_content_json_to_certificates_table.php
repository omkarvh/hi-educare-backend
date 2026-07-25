<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fabric.js canvas source (JSON) for templates with editor_type = 'fabric'.
     * `content` keeps holding the render-ready HTML (SVG export) so the
     * placeholder/imposition/Browsershot pipeline never forks.
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->longText('content_json')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn('content_json');
        });
    }
};
