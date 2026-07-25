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
        Schema::table('schools', function (Blueprint $table) {
            $table->string('zk_device_ip')->nullable()->after('fee_receipt_template_id');
            $table->unsignedInteger('zk_device_port')->default(4370)->after('zk_device_ip');
            $table->string('zk_device_password')->nullable()->after('zk_device_port');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['zk_device_ip', 'zk_device_port', 'zk_device_password']);
        });
    }
};
