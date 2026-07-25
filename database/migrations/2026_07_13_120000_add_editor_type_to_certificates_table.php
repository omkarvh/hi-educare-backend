<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-template editor mode: 'summernote' (WYSIWYG flow docs, legacy default)
     * or 'fabric' (canvas card designer). The generation pipeline is
     * editor-agnostic — `content` always stores render-ready HTML regardless
     * of mode. (A planned 'grapesjs' mode was dropped before implementation.)
     */
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('editor_type', 20)->default('summernote')->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn('editor_type');
        });
    }
};
