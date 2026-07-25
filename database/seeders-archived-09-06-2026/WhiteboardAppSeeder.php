<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Apps\Core\Models\AppsTool;
use App\Apps\Tools\Whiteboard\WhiteboardTool;

class WhiteboardAppSeeder extends Seeder
{
    public function run(): void
    {
        $toolClass = new WhiteboardTool();
        $toolData = $toolClass->toArray();

        AppsTool::updateOrCreate(
            ['key' => $toolData['key']],
            [
                'name'        => $toolData['name'],
                'description' => $toolData['description'],
                'category'    => $toolData['category'],
                'icon'        => $toolData['icon'],
                'route'       => $toolData['route'],
                'roles_json'  => $toolData['roles_json'],
                'status'      => 'active',
                'is_new'      => true,
                'is_popular'  => true,
                'sort_order'  => AppsTool::max('sort_order') + 10,
            ]
        );
    }
}
