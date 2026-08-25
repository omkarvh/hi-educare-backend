<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prevents duplicate invitations for the same recipient within a survey cycle —
 * a concurrency backstop for SurveyPublisher's per-user dedupe. First removes any
 * pre-existing duplicates (keeping the earliest row), then adds the unique index.
 *
 * The index covers recurring cycles (non-null cycle_key); one-off surveys carry a
 * null cycle_key which MySQL treats as distinct, so those are guarded at the app
 * layer by the publisher's firstOrCreate.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Null-safe (<=>) dedupe: delete the higher-id duplicate, keep the earliest.
        DB::statement('
            DELETE i1 FROM survey_invitations i1
            INNER JOIN survey_invitations i2
                ON i1.survey_id = i2.survey_id
               AND i1.user_id   = i2.user_id
               AND i1.cycle_key <=> i2.cycle_key
               AND i1.id > i2.id
            WHERE i1.user_id IS NOT NULL
        ');

        Schema::table('survey_invitations', function (Blueprint $table) {
            $table->unique(['survey_id', 'user_id', 'cycle_key'], 'survey_invitations_recipient_unique');
        });
    }

    public function down(): void
    {
        Schema::table('survey_invitations', function (Blueprint $table) {
            $table->dropUnique('survey_invitations_recipient_unique');
        });
    }
};
