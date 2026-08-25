<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ADMS overhaul groundwork.
 *
 * `protocol` splits the old `push_mode` into the wire protocol a device actually
 * speaks — because "push" conflated two very different things: TimeWatch-style
 * JSON webhooks and the ZKTeco/eSSL iclock (ADMS) protocol, which is why the
 * cloud-push docs were misleading. It is backfilled from `push_mode` so every
 * existing device keeps working unchanged.
 *
 * The rest support enrollment sync + observability, and the composite index
 * makes the every-2-minutes processing query (is_processed=0 ORDER BY timestamp)
 * stop table-scanning as the log table grows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            // agent | json_push | iclock | camera  (mirrors config/biometric_devices.php protocols)
            $table->string('protocol', 20)->nullable()->after('push_mode');
            // Catalog key from config/biometric_devices.php (zkteco, essl, timewatch, ...)
            $table->string('brand', 40)->nullable()->after('protocol');
            $table->boolean('enroll_sync_enabled')->default(false)->after('brand');
            $table->text('last_error')->nullable()->after('last_synced_at');
            $table->timestamp('last_command_at')->nullable()->after('last_error');
        });

        // Backfill protocol from the existing push_mode so nothing regresses.
        DB::table('biometric_devices')->where('push_mode', 'agent')->update(['protocol' => 'agent']);
        DB::table('biometric_devices')->where('push_mode', 'push')->update(['protocol' => 'json_push']);
        DB::table('biometric_devices')->where('push_mode', 'camera')->update(['protocol' => 'camera']);

        Schema::table('biometric_logs', function (Blueprint $table) {
            $table->index(['is_processed', 'timestamp'], 'bio_logs_unprocessed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('biometric_logs', function (Blueprint $table) {
            $table->dropIndex('bio_logs_unprocessed_idx');
        });

        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropColumn(['protocol', 'brand', 'enroll_sync_enabled', 'last_error', 'last_command_at']);
        });
    }
};
