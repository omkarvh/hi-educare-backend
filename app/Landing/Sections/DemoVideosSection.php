<?php

namespace App\Landing\Sections;

class DemoVideosSection extends SectionType
{
    public static function key(): string { return 'demo_videos'; }
    public static function label(): string { return 'Demo Videos (Showcase)'; }
    public static function icon(): string { return 'fa-play-circle'; }
    public static function blurb(): string { return 'Video gallery with player modal — walkthroughs and feature demos.'; }

    public static function defaultTitle(): ?string { return 'See It {In Action}'; }
    public static function defaultSubtitle(): ?string { return 'Watch our platform demo videos to explore every feature before you commit.'; }

    public static function defaults(): array
    {
        return [
            'bg_style' => 'gradient',
            'layout' => 'grid',
            'videos' => [
                [
                    'url' => '',
                    'title' => 'Complete Platform Walkthrough',
                    'description' => 'A full tour of the admin dashboard, school panel, and all major modules.',
                    'duration' => '5:30',
                    'category' => 'Overview',
                    'thumbnail' => '',
                ],
                [
                    'url' => '',
                    'title' => 'Fee Collection & Finance',
                    'description' => 'See how fees are collected, receipts generated, and reports analyzed.',
                    'duration' => '3:45',
                    'category' => 'Finance',
                    'thumbnail' => '',
                ],
                [
                    'url' => '',
                    'title' => 'Student & Parent App Demo',
                    'description' => 'Experience the mobile app from the parent\'s perspective.',
                    'duration' => '4:10',
                    'category' => 'Mobile App',
                    'thumbnail' => '',
                ],
            ],
        ];
    }

    protected static function thumbPattern(): array
    {
        return [['r',14,14,92,44,4,'b'], ['c',60,36,12,'a'], ['s','<polygon points="56,30 68,36 56,42" fill="#fff"/>'], ['r',14,64,28,6,3,'c'], ['r',48,64,28,6,3,'c'], ['r',82,64,24,6,3,'c']];
    }
}
