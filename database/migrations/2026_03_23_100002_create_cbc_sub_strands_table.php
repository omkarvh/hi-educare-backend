<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_sub_strands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbc_strand_id')->constrained('cbc_strands')->cascadeOnDelete();
            $table->string('name');
            $table->text('learning_outcome')->nullable();
            $table->string('rubric_1')->nullable()->comment('Level 1: Below Expectation');
            $table->string('rubric_2')->nullable()->comment('Level 2: Approaching Expectation');
            $table->string('rubric_3')->nullable()->comment('Level 3: Meeting Expectation');
            $table->string('rubric_4')->nullable()->comment('Level 4: Exceeding Expectation');
            $table->timestamps();

            $table->index(['school_id', 'cbc_strand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_sub_strands');
    }
};
