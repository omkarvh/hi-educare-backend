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
            $table->string('recurrence')->default('none')->after('max_participants'); // 'none' | 'daily' | 'weekly'
            $table->date('recurrence_end_date')->nullable()->after('recurrence');
            $table->string('series_id')->nullable()->index()->after('recurrence_end_date'); // To group recurring sessions
        });
    }

    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table): void {
            $table->dropColumn([
                'recurrence',
                'recurrence_end_date',
                'series_id',
            ]);
        });
    }
};
