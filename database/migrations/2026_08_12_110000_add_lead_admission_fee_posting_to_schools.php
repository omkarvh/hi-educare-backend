<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opt-in: post a lead's already-paid admission fee to the student's fee ledger
 * on conversion.
 *
 * Default OFF, deliberately. Schools reconcile admission fees in different ways
 * (some bank them outside the ledger entirely), and silently creating a receipt
 * against a student would show up as unexplained collection in the day book. It
 * sits beside the existing admission_fee_enabled / admission_fee_amount columns
 * on `schools`, which is where the rest of the admission-fee settings live.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('lead_post_admission_fee')->default(false)->after('admission_fee_amount');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('lead_post_admission_fee');
        });
    }
};
