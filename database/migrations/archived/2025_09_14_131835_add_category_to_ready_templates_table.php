<?php
// In the new migration file

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            // e.g., 'id_card', 'certificate', 'marksheet', 'fee_receipt'
            $table->string('category')->default('general')->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('ready_templates', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};