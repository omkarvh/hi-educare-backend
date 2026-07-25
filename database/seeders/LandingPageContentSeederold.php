<?php

namespace Database\Seeders;

use App\Models\LandingPageSection;
use App\Models\MenuItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LandingPageContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data to prevent duplicates on re-seeding
        LandingPageSection::truncate();
        MenuItem::truncate();

        // =========================================================================
        // SEED LANDING PAGE SECTIONS
        // =========================================================================

        // 1. Hero Section
        LandingPageSection::create([
            'section_type' => 'hero',
            'title' => 'Projectworlds School Management With Our All-in-One SaaS Platform',
            'subtitle' => 'Experience the future of education. Streamline attendance, assignments, exams, and communication. Elevate your school\'s efficiency and engagement.',
            'content' => [
                'cta_text_primary' => 'Start Free Trial',
                'cta_link_primary' => '/register',
                'cta_text_secondary' => 'Request a Demo',
                'cta_link_secondary' => '#contact',
            ],
            'order' => 1,
            'is_visible' => true,
        ]);

        // 2. Features Section
        LandingPageSection::create([
            'section_type' => 'features',
            'title' => 'Explore Our Top Features',
            'subtitle' => 'Our powerful modules are designed to simplify every aspect of school administration.',
            'content' => [
                'features' => [
                    ['icon' => 'fa-user-graduate', 'title' => 'Student Management'],
                    ['icon' => 'fa-chalkboard-teacher', 'title' => 'Academics Management'],
                    ['icon' => 'fa-users-cog', 'title' => 'Staff Management'],
                    ['icon' => 'fa-money-bill-wave', 'title' => 'Online Fee Collection'],
                    ['icon' => 'fa-graduation-cap', 'title' => 'Exams & Marksheets'],
                    ['icon' => 'fa-bullhorn', 'title' => 'Parent Communication'],
                ]
            ],
            'order' => 2,
            'is_visible' => true,
        ]);

        // 3. Panel Preview (School Admin)
        LandingPageSection::create([
            'section_type' => 'panel_preview',
            'title' => 'Intuitive School Admin Panel',
            'subtitle' => 'Manage your entire school\'s operations from a single, powerful, and easy-to-use dashboard.',
            'content' => [
                'image_position' => 'right',
                'image' => null, // Admin can upload this later
                'points' => [
                    ['title' => 'Effortless Student Management', 'description' => 'Create admission forms, add students individually or in bulk, and manage parent details seamlessly.'],
                    ['title' => 'Flexible Timetable Creation', 'description' => 'Customize schedules for divisions and teachers effortlessly with our dynamic timetable.'],
                    ['title' => 'Announcements Made Simple', 'description' => 'Keep your school community informed and engaged with targeted SMS, Email, and in-app messaging.'],
                ]
            ],
            'order' => 3,
            'is_visible' => true,
        ]);

        // 4. Pricing Section
        LandingPageSection::create([
            'section_type' => 'pricing',
            'title' => 'Flexible Pricing Packages',
            'subtitle' => 'Choose a plan that fits your school\'s needs. No hidden fees, ever.',
            'order' => 4,
            'is_visible' => true,
        ]);

        // 5. FAQ Section
        LandingPageSection::create([
            'section_type' => 'faq',
            'title' => 'Frequently Asked Questions',
            'subtitle' => 'Have questions? We have answers. If you can\'t find what you are looking for, feel free to contact us.',
            'content' => [
                'faqs' => [
                    ['question' => 'Is there a setup fee?', 'answer' => 'No, there are absolutely no hidden setup fees or onboarding charges on any of our plans.'],
                    ['question' => 'Can I upgrade or downgrade my plan later?', 'answer' => 'Yes, you can easily upgrade or downgrade your plan at any time from your school\'s subscription management panel.'],
                    ['question' => 'Is my school\'s data safe and secure?', 'answer' => 'Absolutely. We use industry-standard encryption, secure cloud infrastructure, and daily backups to ensure your school\'s data is always safe.'],
                    ['question' => 'Do you provide customer support?', 'answer' => 'Yes, all our plans come with dedicated email support. Our Growth and Enterprise plans also include priority phone and chat support.']
                ]
            ],
            'order' => 5,
            'is_visible' => true,
        ]);

        // 6. Contact Section
        LandingPageSection::create([
            'section_type' => 'contact',
            'title' => 'Let\'s Get In Touch',
            'subtitle' => 'Have a question or just want to say hi? We\'d love to hear from you.',
            'content' => [
                'phone' => '+91 6263056779',
                'email' => 'support@projectworlds.com',
                'address' => '123 Tech Avenue, Innovation Park, India',
            ],
            'order' => 6,
            'is_visible' => true,
        ]);


        // =========================================================================
        // SEED NAVIGATION MENU ITEMS
        // =========================================================================

        MenuItem::create(['title' => 'Features', 'url' => '#features', 'order' => 1]);
        MenuItem::create(['title' => 'Pricing', 'url' => '#pricing', 'order' => 2]);
        MenuItem::create(['title' => 'FAQ', 'url' => '#faq', 'order' => 3]);
        MenuItem::create(['title' => 'Contact', 'url' => '#contact', 'order' => 4]);
        MenuItem::create(['title' => 'Login', 'url' => '/login', 'order' => 5, 'is_button' => false]);
        MenuItem::create(['title' => 'Start Trial', 'url' => '/register', 'order' => 6, 'is_button' => true]);
    }
}