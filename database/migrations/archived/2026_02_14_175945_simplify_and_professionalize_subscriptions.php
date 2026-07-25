<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create Subscriptions table for historical tracking
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('plan_id')->constrained()->onDelete('cascade');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->enum('status', ['active', 'expired', 'cancelled', 'pending'])->default('active');
            $table->string('provider_payment_id')->nullable();
            $table->string('verification_method')->default('webhook'); // webhook, instant, manual
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Normalize Subscription Orders
        Schema::table('subscription_orders', function (Blueprint $table) {
            $table->renameColumn('razorpay_order_id', 'provider_order_id');
            $table->renameColumn('razorpay_payment_id', 'provider_payment_id');
            $table->string('gateway_name')->default('Razorpay')->after('currency');
            $table->string('verification_method')->default('webhook')->after('gateway_name');
        });

        // 3. Add is_trial to Plans
        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('is_trial')->default(false)->after('name');
        });

        // 4. Initial Data Migration: Populate subscriptions table from current schools
        $schools = DB::table('schools')->whereNotNull('plan_id')->get();
        foreach ($schools as $school) {
            DB::table('subscriptions')->insert([
                'school_id' => $school->id,
                'plan_id' => $school->plan_id,
                'starts_at' => $school->created_at,
                'ends_at' => $school->subscription_ends_at ?? now()->addYears(10), // Fallback for infinite/not set
                'status' => ($school->status === 'active') ? 'active' : 'expired',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        
        // Tag the first plan with 0 price as trial if exists
        DB::table('plans')->where('price_monthly', 0)->update(['is_trial' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        
        Schema::table('subscription_orders', function (Blueprint $table) {
            $table->renameColumn('provider_order_id', 'razorpay_order_id');
            $table->renameColumn('provider_payment_id', 'razorpay_payment_id');
            $table->dropColumn(['gateway_name', 'verification_method']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('is_trial');
        });
    }
};
