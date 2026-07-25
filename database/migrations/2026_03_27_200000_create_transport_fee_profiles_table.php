<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_fee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('fee_type_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('fee_group_id')->nullable()->constrained()->onDelete('set null');
            $table->unsignedSmallInteger('billing_months')->default(12);
            $table->date('session_start_date')->nullable();
            $table->unsignedTinyInteger('due_day_of_month')->default(10);
            $table->boolean('auto_assign_on_route')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_fee_profiles');
    }
};
