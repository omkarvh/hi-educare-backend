<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks a survey as "important" — recipients who have not answered are prompted
 * with a launch-time popup in the apps (mirrors notices.is_popup). The nudge
 * stops on its own once the survey is answered or closes, so no expiry column is
 * needed: the survey's own open window bounds it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->boolean('force_popup')->default(false)->after('allow_resubmit');
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn('force_popup');
        });
    }
};
