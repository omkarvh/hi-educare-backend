<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('route_stops', function (Blueprint $table) {
            $table->time('pickup_time')->nullable()->after('stop_order');
            $table->time('drop_time')->nullable()->after('pickup_time');
        });

        Schema::table('transport_routes', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('fare');
            $table->time('end_time')->nullable()->after('start_time');
        });
    }

    public function down(): void
    {
        Schema::table('route_stops', function (Blueprint $table) {
            $table->dropColumn(['pickup_time', 'drop_time']);
        });

        Schema::table('transport_routes', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
        });
    }
};
