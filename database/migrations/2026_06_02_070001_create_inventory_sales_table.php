<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('invoice_number');
            $table->enum('billing_mode', ['school', 'vendor_on_behalf'])->default('school');
            $table->foreignId('vendor_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
            $table->string('buyer_type')->default('walk_in'); // student, staff, walk_in
            $table->unsignedBigInteger('buyer_id')->nullable();
            $table->string('buyer_name')->nullable(); // for walk-in / display snapshot
            $table->decimal('total_amount', 12, 2)->default(0);   // gross (sum of qty * unit_price)
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->enum('payment_mode', ['cash', 'upi', 'card', 'wallet', 'bank_transfer'])->default('cash');
            $table->string('payment_reference')->nullable();
            $table->enum('status', ['completed', 'refunded', 'partial_refund'])->default('completed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Invoice number is unique per school (multi-tenant safe).
            $table->unique(['school_id', 'invoice_number'], 'inventory_sales_school_invoice_unique');
            $table->index(['buyer_type', 'buyer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_sales');
    }
};
