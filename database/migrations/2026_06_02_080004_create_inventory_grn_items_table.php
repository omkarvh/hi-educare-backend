<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_grn_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_goods_received_note_id')->constrained()->onDelete('cascade');
            $table->foreignId('inventory_item_id')->constrained()->onDelete('restrict');
            $table->foreignId('inventory_purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name'); // snapshot
            $table->integer('quantity_received');
            $table->integer('quantity_rejected')->default(0);
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_grn_items');
    }
};
