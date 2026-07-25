<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LandingPageTableSeeder extends Seeder
{
    public function run()
    {
        DB::table('landing_page_sections')->truncate();

        $sections = [
            [
                'section_type' => 'hero_modern_glass',
                'title' => 'Transform Your School Management Today',
                'subtitle' => 'Next-Gen School ERP',
                'content' => json_encode([
                    'description' => 'Experience the future of education with our all-in-one cloud platform. Seamlessly manage students, fees, exams, and more with a stunning interface.',
                    'cta_text_primary' => 'Get Started Free',
                    'cta_link_primary' => '/register',
                    'cta_text_secondary' => 'Book Demo',
                    'cta_link_secondary' => '/contact-us',
                ]),
                'background_image' => null,
                'background_color' => '#FFFFFF',
                'order' => 1,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section_type' => 'stats_counter',
                'title' => 'Trusted by Top Institutions',
                'subtitle' => 'Our Impact',
                'content' => json_encode([
                    'stats' => [ // Array of stat objects
                        ['label' => 'Schools', 'number' => '500', 'suffix' => '+', 'icon' => 'fas fa-university'],
                        ['label' => 'Students', 'number' => '50', 'suffix' => 'k+', 'icon' => 'fas fa-user-graduate'],
                        ['label' => 'Teachers', 'number' => '2500', 'suffix' => '+', 'icon' => 'fas fa-chalkboard-teacher'],
                        ['label' => 'Countries', 'number' => '12', 'suffix' => '', 'icon' => 'fas fa-globe-americas'],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#FFFFFF',
                'order' => 2,
                'background_image' => null,
                'background_color' => '#FFFFFF',
                'order' => 2,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section_type' => 'usp_grid',
                'title' => '40+ Premium Modules',
                'subtitle' => 'Everything You Need',
                'content' => json_encode([
                    'description' => 'A complete ecosystem for your school. From admissions to alumni, we cover every aspect of campus administration.',
                    'modules' => [
                        ['title' => 'Sudent Info', 'icon' => 'fas fa-user-graduate'],
                        ['title' => 'Fee Collection', 'icon' => 'fas fa-file-invoice-dollar'],
                        ['title' => 'Exam & Result', 'icon' => 'fas fa-clipboard-check'],
                        ['title' => 'Attendance', 'icon' => 'fas fa-calendar-check'],
                        ['title' => 'Lesson Plan', 'icon' => 'fas fa-chalkboard'],
                        ['title' => 'Academics', 'icon' => 'fas fa-book'],
                        ['title' => 'Human Resource', 'icon' => 'fas fa-users'],
                        ['title' => 'Communication', 'icon' => 'fas fa-comments'],
                        ['title' => 'Download Center', 'icon' => 'fas fa-download'],
                        ['title' => 'Homework', 'icon' => 'fas fa-book-open'],
                        ['title' => 'Library', 'icon' => 'fas fa-book-reader'],
                        ['title' => 'Inventory', 'icon' => 'fas fa-boxes'],
                        ['title' => 'Transport', 'icon' => 'fas fa-bus'],
                        ['title' => 'Hostel', 'icon' => 'fas fa-bed'],
                        ['title' => 'Front Office', 'icon' => 'fas fa-building'],
                        ['title' => 'Alumni', 'icon' => 'fas fa-graduation-cap'],
                        ['title' => 'Reports', 'icon' => 'fas fa-chart-line'],
                        ['title' => 'System Settings', 'icon' => 'fas fa-cogs'],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#FFFFFF',
                'order' => 3,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section_type' => 'features_grid_animated',
                'title' => 'Why Choose Us?',
                'subtitle' => 'Powerful Features',
                'content' => json_encode([
                    'features' => [
                        [
                            'title' => 'Cloud Based',
                            'description' => 'Access your data from anywhere, anytime. Secure cloud storage ensures you never lose a file.',
                            'icon' => 'fas fa-cloud'
                        ],
                        [
                            'title' => 'Smart Attendance',
                            'description' => 'Automated attendance tracking with biometric integration and instant parent notifications.',
                            'icon' => 'fas fa-user-check'
                        ],
                        [
                            'title' => 'Online Fees',
                            'description' => 'Secure payment gateway integration for hassle-free fee collection and receipt generation.',
                            'icon' => 'fas fa-credit-card'
                        ],
                        [
                            'title' => 'Exam Management',
                            'description' => 'Comprehensive exam scheduling, grading, and report card generation system.',
                            'icon' => 'fas fa-file-alt'
                        ],
                        [
                            'title' => 'Mobile Apps',
                            'description' => 'Dedicated Android & iOS apps for Parents, Teachers, and Drivers.',
                            'icon' => 'fas fa-mobile-alt'
                        ],
                        [
                            'title' => 'Live Bus Tracking',
                            'description' => 'Real-time GPS tracking for school buses to ensure student safety.',
                            'icon' => 'fas fa-bus'
                        ],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#FFFFFF',
                'order' => 4,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 5. Testimonials
            [
                'section_type' => 'testimonials_grid',
                'title' => 'What They Say',
                'subtitle' => 'Trusted by 500+ Schools',
                'content' => json_encode([
                    'testimonials' => [
                        ['name' => 'Sarah Johnson', 'role' => 'Principal, St. Mary High', 'quote' => 'This software has completely revolutionized how we manage our school. The automation is a lifesaver.'],
                        ['name' => 'David Lee', 'role' => 'Administrator', 'quote' => 'The fee collection module alone has saved us hours of work every week. Highly recommended!'],
                        ['name' => 'Emily Chen', 'role' => 'Teacher', 'quote' => 'I love how easy it is to upload homework and track student attendance. The mobile app is great too.'],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#f8f9fa',
                'order' => 5,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 6. Clients / Partners
            [
                'section_type' => 'clients_logo_carousel',
                'title' => 'Our Trusted Partners',
                'subtitle' => null,
                'content' => json_encode([
                    'clients' => [
                        ['name' => 'Adani School', 'logo_url' => 'https://adanielectronics.com/wp-content/uploads/2021/07/adani-logo.png'],
                        ['name' => 'Jio School', 'logo_url' => 'https://jio-schools.com/wp-content/uploads/2021/07/jio-logo.png'],
                        ['name' => 'Reliance Foundation', 'logo_url' => 'https://www.reliancefoundation.org/sites/default/files/RF_Logo.png'],
                        ['name' => 'Tata Trust', 'logo_url' => 'https://www.tatatrusts.org/images/logo_tata_trusts.jpg'],
                        ['name' => 'Microsoft Education', 'logo_url' => 'https://img-prod-cms-rt-microsoft-com.akamaized.net/cms/api/am/imageFileData/RE1Mu3b?ver=5c31'],
                        ['name' => 'Google Classroom', 'logo_url' => 'https://upload.wikimedia.org/wikipedia/commons/5/59/Google_Classroom_Logo.png'],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#ffffff',
                'order' => 6,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 7. Mobile App
            [
                'section_type' => 'mobile_app',
                'title' => 'Manage on the Go',
                'subtitle' => 'Mobile App',
                'content' => json_encode([
                    'description' => 'Stay connected with your school community anytime, anywhere. Parents can pay fees, check results, and track buses - all from their pocket.',
                    'ios_link' => '#',
                    'android_link' => '#',
                    'image_url' => 'https://cdn.dribbble.com/users/3838424/screenshots/10695042/media/89334d7d13032525389656209581a052.png?compress=1&resize=400x300', 
                ]),
                'background_image' => null,
                'background_color' => '#eef2f5',
                'order' => 7,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

             // 8. Knowledge Base
             [
                'section_type' => 'knowledge_base',
                'title' => 'Help & Resources',
                'subtitle' => 'Self-Service Support',
                'content' => json_encode([
                    'articles' => [
                        ['icon' => 'fas fa-rocket', 'title' => 'Getting Started', 'description' => 'Quick guide to setting up your school.', 'link' => '#'],
                        ['icon' => 'fas fa-credit-card', 'title' => 'Payments', 'description' => 'How to configure payment gateways.', 'link' => '#'],
                        ['icon' => 'fas fa-user-plus', 'title' => 'Admissions', 'description' => 'Managing student enrollments.', 'link' => '#'],
                    ]
                ]),
                'background_image' => null,
                'background_color' => '#f8f9fa',
                'order' => 8,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ];

        DB::table('landing_page_sections')->insert($sections);
    }
}
