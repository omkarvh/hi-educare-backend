<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Anti-fraud metadata for self-punch:
     *  - device_uuid : which physical device performed the punch (buddy-punch defence)
     *  - is_mocked   : whether the OS reported the GPS fix as mocked (spoofing defence)
     *  - accuracy    : reported GPS accuracy in metres (sanity checks)
     */
    public function up(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->string('punch_in_device_uuid', 64)->nullable()->after('punch_in_ip');
            $table->boolean('punch_in_is_mocked')->default(false)->after('punch_in_device_uuid');
            $table->decimal('punch_in_accuracy', 8, 2)->nullable()->after('punch_in_is_mocked');

            $table->string('punch_out_device_uuid', 64)->nullable()->after('punch_out_ip');
            $table->boolean('punch_out_is_mocked')->default(false)->after('punch_out_device_uuid');
            $table->decimal('punch_out_accuracy', 8, 2)->nullable()->after('punch_out_is_mocked');

            $table->index('punch_in_device_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropIndex(['punch_in_device_uuid']);
            $table->dropColumn([
                'punch_in_device_uuid', 'punch_in_is_mocked', 'punch_in_accuracy',
                'punch_out_device_uuid', 'punch_out_is_mocked', 'punch_out_accuracy',
            ]);
        });
    }
};
