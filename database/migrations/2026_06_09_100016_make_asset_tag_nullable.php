<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The asset tag is assigned *after* insert (it is derived from the new id), so
 * the column must accept a transient null at create time. The composite
 * unique(school_id, asset_tag) still applies — MySQL allows multiple NULLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('asset_tag')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('asset_tag')->nullable(false)->change();
        });
    }
};
