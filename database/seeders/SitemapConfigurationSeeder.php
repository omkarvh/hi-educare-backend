<?php

namespace Database\Seeders;

use App\Models\SitemapConfiguration;
use Illuminate\Database\Seeder;

class SitemapConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            [
                'content_type' => 'homepage',
                'label'        => 'Homepage',
                'is_enabled'   => true,
                'url_prefix'   => '/',
                'priority'     => 1.0,
                'frequency'    => 'daily',
            ],
            [
                'content_type' => 'blog',
                'label'        => 'Blog Posts',
                'is_enabled'   => true,
                'url_prefix'   => 'blog',
                'priority'     => 0.8,
                'frequency'    => 'daily',
            ],
            [
                'content_type' => 'pages',
                'label'        => 'Custom Pages',
                'is_enabled'   => true,
                'url_prefix'   => '',
                'priority'     => 0.7,
                'frequency'    => 'weekly',
            ],
            [
                'content_type' => 'schools',
                'label'        => 'School Directory',
                'is_enabled'   => false,
                'url_prefix'   => 'schools',
                'priority'     => 0.6,
                'frequency'    => 'weekly',
            ],
            [
                'content_type' => 'knowledge_base',
                'label'        => 'Knowledge Base',
                'is_enabled'   => false,
                'url_prefix'   => 'knowledge-base',
                'priority'     => 0.5,
                'frequency'    => 'weekly',
            ],
        ];

        foreach ($configs as $config) {
            SitemapConfiguration::updateOrCreate(
                ['content_type' => $config['content_type']],
                $config
            );
        }
    }
}
