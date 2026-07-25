<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Apps\Core\Models\AppsTool;
use App\Apps\Tools\FinancialAnalytics\FinancialAnalyticsTool;

class FinancialAnalyticsAppSeeder extends Seeder
{
    public function run(): void
    {
        $toolClass = new FinancialAnalyticsTool();
        $toolData = $toolClass->toArray();

        // Register the tool
        AppsTool::updateOrCreate(
            ['key' => $toolData['key']],
            [
                'name'        => $toolData['name'],
                'description' => $toolData['description'],
                'category'    => $toolData['category'],
                'icon'        => $toolData['icon'],
                'route'       => $toolData['route'],
                'roles_json'  => $toolData['roles_json'],
                'status'      => 'active', // Set to active
                'is_new'      => true,
                'is_popular'  => false,
                'sort_order'  => AppsTool::max('sort_order') + 10,
            ]
        );
    }
}
