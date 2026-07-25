<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Seeds PayuMoney and Cashfree gateways into the gateways table.
     */
    public function up(): void
    {
        $now = now();

        // Only insert if they don't already exist (idempotent)
        $existing = DB::table('gateways')
            ->whereIn('name', ['PayuMoney', 'Cashfree'])
            ->pluck('name')
            ->toArray();

        $toInsert = [];

        if (!in_array('PayuMoney', $existing, true)) {
            $toInsert[] = [
                'name' => 'PayuMoney',
                'type' => 'payment',
                'credentials' => encrypt([
                    'sandbox_key_id' => '',
                    'sandbox_key_secret' => '',
                    'live_key_id' => '',
                    'live_key_secret' => '',
                    'webhook_secret' => '',
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!in_array('Cashfree', $existing, true)) {
            $toInsert[] = [
                'name' => 'Cashfree',
                'type' => 'payment',
                'credentials' => encrypt([
                    'sandbox_key_id' => '',
                    'sandbox_key_secret' => '',
                    'live_key_id' => '',
                    'live_key_secret' => '',
                    'webhook_secret' => '',
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($toInsert)) {
            DB::table('gateways')->insert($toInsert);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('gateways')
            ->whereIn('name', ['PayuMoney', 'Cashfree'])
            ->delete();
    }
};
