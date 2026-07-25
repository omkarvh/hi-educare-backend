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
            // Rename generic parent fields for clarity and add new ones
            $table->renameColumn('parent_name', 'father_name');
            $table->renameColumn('parent_phone', 'father_phone');
            $table->string('father_occupation')->nullable()->after('father_phone');
            $table->string('mother_name')->nullable()->after('father_occupation');
            $table->string('mother_phone')->nullable()->after('mother_name');
            $table->string('mother_occupation')->nullable()->after('mother_phone');

            // Add more specific student details
            $table->foreignId('student_category_id')->nullable()->after('photo')->constrained()->onDelete('set null');
            $table->string('religion')->nullable()->after('student_category_id');
            $table->string('caste')->nullable()->after('religion');
            $table->string('blood_group')->nullable()->after('caste');
            $table->string('national_id_number')->nullable()->after('blood_group');

            // Add detailed guardian information
            $table->string('guardian_is')->default('father')->after('mother_occupation');
            $table->string('guardian_name')->nullable()->after('guardian_is');
            $table->string('guardian_relation')->nullable()->after('guardian_name');
            $table->string('guardian_phone')->nullable()->after('guardian_relation');
            $table->string('guardian_occupation')->nullable()->after('guardian_phone');
            $table->string('guardian_email')->nullable()->after('guardian_occupation');
            $table->text('guardian_address')->nullable()->after('guardian_email');
            
            // Refine address fields
            $table->renameColumn('address', 'current_address');
            $table->text('permanent_address')->nullable()->after('current_address'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_category_id');
            $table->dropColumn([
                'religion', 'caste', 'blood_group', 'national_id_number', 'father_occupation', 'mother_name', 
                'mother_phone', 'mother_occupation', 'guardian_is', 'guardian_name', 
                'guardian_relation', 'guardian_phone', 'guardian_occupation', 'guardian_email', 
                'guardian_address', 'permanent_address'
            ]);
            
            $table->renameColumn('father_name', 'parent_name');
            $table->renameColumn('father_phone', 'parent_phone');
            $table->renameColumn('current_address', 'address');
        });
    }
};

