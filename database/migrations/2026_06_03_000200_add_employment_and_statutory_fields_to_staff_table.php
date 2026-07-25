<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            // Employment
            $table->string('employee_code')->nullable()->after('staff_id_card');
            $table->string('employment_type')->nullable()->after('designation'); // full_time|part_time|contract|probation
            $table->date('confirmation_date')->nullable()->after('date_of_joining');
            $table->unsignedBigInteger('reporting_manager_id')->nullable()->after('confirmation_date');

            // Emergency & personal
            $table->string('emergency_contact_name')->nullable()->after('mother_name');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->string('blood_group')->nullable()->after('emergency_contact_phone');

            // Statutory IDs
            $table->string('pan_number')->nullable()->after('bank_ifsc_code');
            $table->string('aadhaar_number')->nullable()->after('pan_number');
            $table->string('pf_number')->nullable()->after('aadhaar_number');
            $table->string('esi_number')->nullable()->after('pf_number');
            $table->string('uan_number')->nullable()->after('esi_number');
            $table->string('tax_regime')->nullable()->after('uan_number');

            // Lifecycle / separation
            $table->string('status')->default('active')->after('tax_regime'); // active|on_leave|suspended|resigned|terminated
            $table->date('exit_date')->nullable()->after('status');
            $table->text('exit_reason')->nullable()->after('exit_date');

            // Self-referential reporting manager (nulls out if the manager record is removed).
            $table->foreign('reporting_manager_id')->references('id')->on('staff')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropForeign(['reporting_manager_id']);
            $table->dropColumn([
                'employee_code',
                'employment_type',
                'confirmation_date',
                'reporting_manager_id',
                'emergency_contact_name',
                'emergency_contact_phone',
                'blood_group',
                'pan_number',
                'aadhaar_number',
                'pf_number',
                'esi_number',
                'uan_number',
                'tax_regime',
                'status',
                'exit_date',
                'exit_reason',
            ]);
        });
    }
};
