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
        // 1. Create salary_templates table
        Schema::create('salary_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('basic_salary', 12, 2);
            $table->json('earnings')->nullable();
            $table->json('deductions')->nullable();

            // Statutory configs
            $table->boolean('enable_pf')->default(true);
            $table->decimal('pf_rate_percentage', 5, 2)->default(12.00);
            $table->boolean('enable_esi')->default(true);
            $table->decimal('esi_rate_percentage', 5, 2)->default(0.75);
            $table->boolean('enable_pt')->default(true);
            $table->string('pt_state')->default('Maharashtra');
            $table->boolean('enable_tds')->default(false);
            $table->decimal('tds_deduction_amount', 12, 2)->default(0.00);

            $table->timestamps();
        });

        // 2. Add statutory override fields to staff_salaries
        Schema::table('staff_salaries', function (Blueprint $table) {
            $table->foreignId('salary_template_id')->nullable()->constrained()->nullOnDelete();
            
            $table->boolean('enable_pf')->default(true);
            $table->decimal('pf_rate_percentage', 5, 2)->default(12.00);
            $table->boolean('enable_esi')->default(true);
            $table->decimal('esi_rate_percentage', 5, 2)->default(0.75);
            $table->boolean('enable_pt')->default(true);
            $table->string('pt_state')->default('Maharashtra');
            $table->boolean('enable_tds')->default(false);
            $table->decimal('tds_deduction_amount', 12, 2)->default(0.00);
        });

        // 3. Add explicit monthly statutory deduction columns to payroll_items
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('pf_deduction', 12, 2)->default(0.00)->after('loan_emi_deduction');
            $table->decimal('esi_deduction', 12, 2)->default(0.00)->after('pf_deduction');
            $table->decimal('pt_deduction', 12, 2)->default(0.00)->after('esi_deduction');
            $table->decimal('tds_deduction', 12, 2)->default(0.00)->after('pt_deduction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn(['pf_deduction', 'esi_deduction', 'pt_deduction', 'tds_deduction']);
        });

        Schema::table('staff_salaries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('salary_template_id');
            $table->dropColumn(['enable_pf', 'pf_rate_percentage', 'enable_esi', 'esi_rate_percentage', 'enable_pt', 'pt_state', 'enable_tds', 'tds_deduction_amount']);
        });

        Schema::dropIfExists('salary_templates');
    }
};
