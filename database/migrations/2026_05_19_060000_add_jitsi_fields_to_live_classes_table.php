<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_classes', function (Blueprint $table): void {
            $table->string('provider')->default('external')->after('recording_link'); // 'jitsi' | 'external'
            $table->string('room_name')->nullable()->after('provider');                // unique Jitsi room ID
            $table->string('status')->default('scheduled')->after('room_name');        // 'scheduled'|'live'|'ended'|'cancelled'
            $table->timestamp('actual_start_time')->nullable()->after('status');      // when teacher clicked Start
            $table->timestamp('actual_end_time')->nullable()->after('actual_start_time');  // when teacher clicked End
            $table->unsignedInteger('max_participants')->default(0)->after('actual_end_time'); // peak concurrent count
        });
    }

    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table): void {
            $table->dropColumn([
                'provider',
                'room_name',
                'status',
                'actual_start_time',
                'actual_end_time',
                'max_participants',
            ]);
        });
    }
};
