<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A database-level guarantee that the same physical punch can't be stored twice,
 * even under a concurrent double-delivery that slips past the application dedup.
 * Natural key = (school, device, user, timestamp).
 *
 * Existing exact duplicates are collapsed first (keeping the lowest id) so the
 * unique index can be created. NULL device_id rows (legacy agent logs) are
 * compared null-safely and remain allowed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Remove pre-existing exact duplicates, keeping the earliest row.
        DB::statement('
            DELETE b1 FROM biometric_logs b1
            INNER JOIN biometric_logs b2
              ON b1.school_id = b2.school_id
             AND b1.biometric_device_id <=> b2.biometric_device_id
             AND b1.user_id = b2.user_id
             AND b1.timestamp = b2.timestamp
             AND b1.id > b2.id
        ');

        // 2. Enforce it going forward.
        Schema::table('biometric_logs', function (Blueprint $table) {
            $table->unique(
                ['school_id', 'biometric_device_id', 'user_id', 'timestamp'],
                'bio_logs_natural_uniq'
            );
        });
    }

    public function down(): void
    {
        Schema::table('biometric_logs', function (Blueprint $table) {
            $table->dropUnique('bio_logs_natural_uniq');
        });
    }
};
