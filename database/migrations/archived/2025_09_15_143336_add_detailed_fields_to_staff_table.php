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
    Schema::table('staff', function (Blueprint $table) {
        // Add after 'date_of_birth'
        $table->string('marital_status')->nullable()->after('date_of_birth');
        $table->string('father_name')->nullable()->after('marital_status');
        $table->string('mother_name')->nullable()->after('father_name');
        $table->string('qualification')->nullable()->after('mother_name');
        $table->string('work_experience')->nullable()->after('qualification');
        $table->text('note')->nullable()->after('work_experience');

        // Bank Account Details
        $table->string('bank_account_title')->nullable()->after('note');
        $table->string('bank_name')->nullable()->after('bank_account_title');
        $table->string('bank_branch_name')->nullable()->after('bank_name');
        $table->string('bank_account_number')->nullable()->after('bank_branch_name');
        $table->string('bank_ifsc_code')->nullable()->after('bank_account_number');

        // Social Media Links
        $table->string('facebook_url')->nullable()->after('bank_ifsc_code');
        $table->string('twitter_url')->nullable()->after('facebook_url');
        $table->string('linkedin_url')->nullable()->after('twitter_url');
        $table->string('instagram_url')->nullable()->after('linkedin_url');

        // Add Staff ID
        $table->string('staff_id_card')->unique()->nullable()->after('user_id');
    });
}

// Make sure the down() method can reverse all these changes
public function down(): void
{
    Schema::table('staff', function (Blueprint $table) {
        $table->dropColumn([
            'marital_status', 'father_name', 'mother_name', 'qualification', 
            'work_experience', 'note', 'bank_account_title', 'bank_name', 
            'bank_branch_name', 'bank_account_number', 'bank_ifsc_code',
            'facebook_url', 'twitter_url', 'linkedin_url', 'instagram_url', 'staff_id_card'
        ]);
    });
}
};
