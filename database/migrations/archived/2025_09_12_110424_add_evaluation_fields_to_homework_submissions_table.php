<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homework_submissions', function (Blueprint $table) {
            $table->decimal('marks', 5, 2)->nullable()->after('file_path');
            $table->text('remarks')->nullable()->after('marks');
            $table->foreignId('evaluated_by')->nullable()->constrained('staff')->onDelete('set null')->after('remarks');
            $table->timestamp('evaluated_at')->nullable()->after('evaluated_by');
        });
    }

    public function down(): void
    {
        Schema::table('homework_submissions', function (Blueprint $table) {
            $table->dropForeign(['evaluated_by']);
            $table->dropColumn(['marks', 'remarks', 'evaluated_by', 'evaluated_at']);
        });
    }
};