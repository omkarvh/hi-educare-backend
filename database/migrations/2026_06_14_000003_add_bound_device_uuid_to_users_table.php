<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Device binding: a staff account is tied to the first device it logs in from.
     * Login from a different device is blocked until an admin clears this column.
     * This stops one person from logging into 5-7 staff accounts on a single phone.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'bound_device_uuid')) {
                $table->string('bound_device_uuid', 64)->nullable()->after('password');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'bound_device_uuid')) {
                $table->dropColumn('bound_device_uuid');
            }
        });
    }
};
