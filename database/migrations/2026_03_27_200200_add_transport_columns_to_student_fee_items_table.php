<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->foreignId('transport_route_id')->nullable()->after('fee_type_id')
                  ->constrained('transport_routes')->onDelete('set null');
            $table->foreignId('route_stop_id')->nullable()->after('transport_route_id')
                  ->constrained('route_stops')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->dropForeign(['transport_route_id']);
            $table->dropForeign(['route_stop_id']);
            $table->dropColumn(['transport_route_id', 'route_stop_id']);
        });
    }
};
