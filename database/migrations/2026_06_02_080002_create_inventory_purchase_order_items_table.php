<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inventory_purchase_order_id');
            $table->foreign('inventory_purchase_order_id', 'po_items_po_id_fk')
                ->references('id')->on('inventory_purchase_orders')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->onDelete('restrict');
            $table->string('item_name'); // snapshot
            $table->integer('quantity_ordered');
            $table->integer('quantity_received')->default(0);
            $table->decimal('unit_cost', 10, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);   // GST %
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_purchase_order_items');
    }
};
