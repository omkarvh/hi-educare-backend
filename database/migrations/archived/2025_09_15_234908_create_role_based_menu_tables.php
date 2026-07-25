<?php
// database/migrations/xxxx_xx_xx_xxxxxx_create_role_based_menu_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables if they exist for a clean slate
        Schema::dropIfExists('master_menu_role_order');
        Schema::dropIfExists('master_menu_item_role');
        Schema::dropIfExists('master_menu_items');

        // This table is the "palette" of all possible menu links.
        Schema::create('master_menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., 'Student List'
            $table->string('route')->nullable()->unique(); // e.g., 'school.students.index'
            $table->string('icon')->nullable();
            $table->boolean('is_header')->default(false); // For headers like "MANAGEMENT"
            $table->timestamps();
        });

        // This table defines the unique structure for each role.
        Schema::create('role_menu_structure', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->foreignId('master_menu_item_id')->constrained('master_menu_items')->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('role_menu_structure')->onDelete('cascade');
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_menu_structure');
        Schema::dropIfExists('master_menu_items');
    }
};