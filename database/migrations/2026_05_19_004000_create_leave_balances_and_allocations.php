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
        // 1. Add default quota and carry-forward columns to leave_types table
        Schema::table('leave_types', function (Blueprint $table) {
            $table->decimal('default_yearly_quota', 5, 2)->default(0.00)->after('is_paid');
            $table->boolean('enable_carry_forward')->default(false)->after('default_yearly_quota');
            $table->decimal('max_carry_forward_days', 5, 2)->nullable()->after('enable_carry_forward');
            $table->string('accrual_frequency', 20)->default('accrued_fully')->after('max_carry_forward_days'); // 'accrued_fully' (at start of session), 'accrued_monthly_pro_rata'
        });

        // 2. Create leave_allocations table to track employee leave balance per session
        Schema::create('leave_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->cascadeOnDelete();
            
            $table->decimal('allocated_days', 5, 2)->default(0.00);
            $table->decimal('carried_forward_days', 5, 2)->default(0.00);
            $table->decimal('used_days', 5, 2)->default(0.00);
            $table->decimal('pending_approval_days', 5, 2)->default(0.00);
            
            $table->timestamps();

            // Unique constraint: one allocation per staff member per leave type per academic session
            $table->unique(['academic_session_id', 'staff_id', 'leave_type_id'], 'staff_leave_allocation_unique');
        });

        // 3. Add requested_days column to leave_requests table
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('requested_days', 5, 2)->nullable()->after('end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn('requested_days');
        });

        Schema::dropIfExists('leave_allocations');

        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn([
                'default_yearly_quota',
                'enable_carry_forward',
                'max_carry_forward_days',
                'accrual_frequency'
            ]);
        });
    }
};
