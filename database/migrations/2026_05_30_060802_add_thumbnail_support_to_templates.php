<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ready_templates', function (Blueprint $table): void {
            $table->string('thumbnail_path')->nullable()->after('content');
        });

        Schema::table('certificates', function (Blueprint $table): void {
            $table->string('thumbnail_path')->nullable()->after('content');
            $table->foreignId('ready_template_id')->nullable()->after('thumbnail_path')
                  ->constrained('ready_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropForeign(['ready_template_id']);
            $table->dropColumn(['thumbnail_path', 'ready_template_id']);
        });

        Schema::table('ready_templates', function (Blueprint $table): void {
            $table->dropColumn('thumbnail_path');
        });
    }
};
