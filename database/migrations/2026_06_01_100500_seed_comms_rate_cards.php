<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seeds default platform comms pricing (₹ per message, margin baked in). Superadmin
 * can edit these in the rate-card screen. Idempotent — re-running updates the rate
 * of an existing (channel, category) row rather than duplicating it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $rates = [
            // channel,   category,         rate
            ['whatsapp', 'utility',         0.85],
            ['whatsapp', 'marketing',       1.10],
            ['whatsapp', 'authentication',  0.85],
            ['whatsapp', null,              1.10],  // per-channel fallback
            ['sms',      'transactional',   0.20],
            ['sms',      'promotional',     0.25],
            ['sms',      null,              0.25],   // per-channel fallback
        ];

        foreach ($rates as [$channel, $category, $rate]) {
            $query = DB::table('comms_rate_cards')->where('channel', $channel);
            $query = $category === null
                ? $query->whereNull('category')
                : $query->where('category', $category);

            $existing = $query->first();

            if ($existing) {
                DB::table('comms_rate_cards')->where('id', $existing->id)->update([
                    'rate'       => $rate,
                    'is_active'  => true,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('comms_rate_cards')->insert([
                    'channel'        => $channel,
                    'category'       => $category,
                    'rate'           => $rate,
                    'is_active'      => true,
                    'effective_from' => $now->toDateString(),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('comms_rate_cards')->truncate();
    }
};
