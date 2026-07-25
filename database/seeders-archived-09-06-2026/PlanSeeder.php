<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Plan; // <-- Import the Plan model

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear the table first to avoid duplicates on re-seeding
        Plan::truncate();

        Plan::create([
            'name' => 'Sprout Plan',
            'max_students' => 200,
            'price_monthly' => 1499.00,
            'price_yearly' => 15000.00,
            'description' => 'Perfect for new and small schools getting started.',
        ]);

        Plan::create([
            'name' => 'Growth Plan',
            'max_students' => 500,
            'price_monthly' => 2999.00,
            'price_yearly' => 30000.00,
            'description' => 'Our most popular plan for established and growing schools.',
        ]);
        
        Plan::create([
            'name' => 'Enterprise Plan',
            'max_students' => 1500,
            'price_monthly' => 5999.00,
            'price_yearly' => 60000.00,
            'description' => 'For large institutions that require a higher capacity.',
        ]);
    }
}