<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
// database/migrations/xxxx_xx_xx_xxxxxx_add_proof_file_to_online_payment_records.php
public function up()
{
    Schema::table('online_payment_records', function (Blueprint $table) {
        $table->string('proof_file')->nullable()->after('status'); // To store screenshot path
        $table->text('admin_note')->nullable()->after('proof_file'); // For rejection reasons
    });
}

public function down()
{
    Schema::table('online_payment_records', function (Blueprint $table) {
        $table->dropColumn(['proof_file', 'admin_note']);
    });
}
};
