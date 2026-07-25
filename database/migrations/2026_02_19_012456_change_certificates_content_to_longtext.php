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
        if (!Schema::hasTable('certificates')) {
            return;
        }

        Schema::table('certificates', function (Blueprint $table) {
            $table->longText('content')->change();
        });

        // Also update Ready Templates just in case
        if (Schema::hasTable('ready_templates')) {
            Schema::table('ready_templates', function (Blueprint $table) {
                // Check if content column exists first, though valid assumption it does
                if (Schema::hasColumn('ready_templates', 'content')) {
                    $table->longText('content')->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('certificates')) {
            Schema::table('certificates', function (Blueprint $table) {
                $table->text('content')->change();
            });
        }

        if (Schema::hasTable('ready_templates')) {
            Schema::table('ready_templates', function (Blueprint $table) {
                if (Schema::hasColumn('ready_templates', 'content')) {
                    $table->text('content')->change();
                }
            });
        }
    }
};
