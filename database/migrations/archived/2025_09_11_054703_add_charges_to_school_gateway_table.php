<?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::table('school_gateway', function (Blueprint $table) {
                $table->string('charge_type')->nullable()->after('credentials'); // e.g., 'fixed' or 'percentage'
                $table->decimal('charge_amount', 10, 2)->nullable()->after('charge_type');
            });
        }

        public function down(): void
        {
            Schema::table('school_gateway', function (Blueprint $table) {
                $table->dropColumn(['charge_type', 'charge_amount']);
            });
        }
    };