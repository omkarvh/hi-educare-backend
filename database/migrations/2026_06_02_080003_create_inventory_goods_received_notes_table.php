<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_goods_received_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('grn_number');
            $table->unsignedBigInteger('inventory_purchase_order_id');
            $table->foreign('inventory_purchase_order_id', 'grns_po_id_fk')
                ->references('id')->on('inventory_purchase_orders')->cascadeOnDelete();
            $table->date('received_date');
            $table->text('remarks')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'grn_number'], 'inventory_grns_school_grn_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_goods_received_notes');
    }
};
