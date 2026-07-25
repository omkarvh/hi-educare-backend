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
        $table->boolean('otp_enabled')->default(false)->after('sms_notifications_enabled');
        $table->string('master_otp')->nullable()->after('otp_enabled');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            //
        });
    }
};
