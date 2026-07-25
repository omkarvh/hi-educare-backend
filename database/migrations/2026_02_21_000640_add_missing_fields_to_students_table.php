<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->date('admission_date')->nullable()->after('date_of_birth');
            $table->string('mother_tongue')->nullable()->after('caste');

            // Health Details
            $table->string('height')->nullable()->after('mother_tongue');
            $table->string('weight')->nullable()->after('height');
            $table->text('medical_history')->nullable()->after('weight');

            // Bank Details
            $table->string('bank_account_no')->nullable()->after('medical_history');
            $table->string('bank_name')->nullable()->after('bank_account_no');
            $table->string('ifsc_code')->nullable()->after('bank_name');

            // Emergency Contact
            $table->string('emergency_contact_name')->nullable()->after('ifsc_code');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');

            // Previous School
            $table->text('previous_school_details')->nullable()->after('permanent_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'admission_date',
                'mother_tongue',
                'height',
                'weight',
                'medical_history',
                'bank_account_no',
                'bank_name',
                'ifsc_code',
                'emergency_contact_name',
                'emergency_contact_phone',
                'previous_school_details'
            ]);
        });
    }
};
