<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_card_exams', function (Blueprint $table) {
            $table->decimal('weightage', 5, 2)->after('exam_id')->default(100.00);
        });
    }

    public function down(): void
    {
        Schema::table('report_card_exams', function (Blueprint $table) {
            $table->dropColumn('weightage');
        });
    }
};