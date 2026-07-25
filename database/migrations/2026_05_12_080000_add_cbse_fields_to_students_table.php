<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add CBSE/Indian-school-standard fields to students table.
     * All fields are nullable to maintain backward compatibility.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Student Identity Enhancements
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('place_of_birth')->nullable()->after('date_of_birth');
            $table->string('nationality')->nullable()->default('Indian')->after('place_of_birth');
            $table->string('sub_caste')->nullable()->after('caste');
            $table->boolean('is_bpl')->default(false)->after('religion');
            $table->boolean('is_rte')->default(false)->after('is_bpl');
            $table->string('pen_number')->nullable()->after('national_id_number');

            // Father Enhancements
            $table->string('father_middle_name')->nullable()->after('father_name');
            $table->string('father_qualification')->nullable()->after('father_occupation');
            $table->string('father_annual_income')->nullable()->after('father_qualification');
            $table->string('father_aadhaar', 20)->nullable()->after('father_annual_income');
            $table->string('father_photo')->nullable()->after('father_aadhaar');

            // Mother Enhancements
            $table->string('mother_middle_name')->nullable()->after('mother_name');
            $table->string('mother_qualification')->nullable()->after('mother_occupation');
            $table->string('mother_aadhaar', 20)->nullable()->after('mother_qualification');
            $table->string('mother_photo')->nullable()->after('mother_aadhaar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'middle_name',
                'place_of_birth',
                'nationality',
                'sub_caste',
                'is_bpl',
                'is_rte',
                'pen_number',
                'father_middle_name',
                'father_qualification',
                'father_annual_income',
                'father_aadhaar',
                'father_photo',
                'mother_middle_name',
                'mother_qualification',
                'mother_aadhaar',
                'mother_photo',
            ]);
        });
    }
};
