<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite\Blueprints;

/**
 * "Skyline" — a bold, contemporary school website. Geometric sans headings,
 * deep blue + amber, split hero, tech-forward voice. Suits progressive urban
 * schools that lead with innovation, STEM and smart infrastructure.
 */
class ModernBlueprint extends SiteBlueprint
{
    public function key(): string
    {
        return 'modern';
    }

    public function name(): string
    {
        return 'Skyline';
    }

    public function description(): string
    {
        return 'A bold, contemporary look — crisp sans-serif type, deep blue & amber, split hero and confident copy. Ideal for modern, tech-forward schools.';
    }

    public function tagline(): string
    {
        return 'Bold · Contemporary · Future-ready';
    }

    public function headerStyle(): string
    {
        return 'compact';
    }

    public function footerStyle(): string
    {
        return 'detailed';
    }

    public function theme(): array
    {
        return [
            'colors' => [
                'primary'   => '#1d4ed8',
                'secondary' => '#101d4d',
                'accent'    => '#f59e0b',
                'bg_mode'   => 'light',
            ],
            'typography' => ['pairing' => 'modern'],
        ];
    }

    public function slides(): array
    {
        return [
            ['title' => 'Learning, Reimagined', 'subtitle' => 'At {school_name}, curiosity meets technology — and every child builds the skills tomorrow demands.', 'cta_text' => 'Apply for Admission', 'cta_link' => '/admission'],
            ['title' => 'Think. Create. Lead.', 'subtitle' => 'A CBSE education powered by smart classrooms, maker labs and mentors who believe in every learner.', 'cta_text' => 'See Our Campus', 'cta_link' => '/facilities'],
        ];
    }

    public function facilities(): array
    {
        return [
            ['title' => 'STEM & Robotics Lab', 'icon' => 'atom', 'description' => 'Coding, robotics and design-thinking studios where ideas become working prototypes.'],
            ['title' => 'Smart Classrooms', 'icon' => 'monitor', 'description' => 'Interactive flat panels, high-speed connectivity and digital-first lessons in every room.'],
            ['title' => 'Innovation Library', 'icon' => 'book-open', 'description' => 'A hybrid library blending print collections with e-resources and quiet maker corners.'],
            ['title' => 'Sports & Fitness Arena', 'icon' => 'activity', 'description' => 'Professional coaching across athletics, football, basketball and indoor sports.'],
            ['title' => 'Creative Studios', 'icon' => 'palette', 'description' => 'Art, music and media studios that give every talent a stage and a toolkit.'],
            ['title' => 'Safe Smart Transport', 'icon' => 'bus', 'description' => 'GPS-tracked buses with live parent alerts covering {city} and nearby localities.'],
        ];
    }

    public function testimonials(): array
    {
        return [
            ['name' => 'Kavita Rao', 'role' => 'Parent, Grade IV', 'content' => 'The school communicates everything through the app — attendance, results, fees. As a working parent, that transparency means the world.'],
            ['name' => 'Arjun Singh', 'role' => 'Alumnus, Batch of 2021', 'content' => 'The robotics lab at {school_name} is where I found my path. I walked into engineering college already knowing how to build.'],
            ['name' => 'Dr. Sameer Kulkarni', 'role' => 'Parent, Grade IX', 'content' => 'Rigorous academics without the pressure-cooker culture. My son is challenged, supported and genuinely happy.'],
        ];
    }

    public function pages(): array
    {
        return [
            [
                'title' => 'Home', 'slug' => 'home', 'type' => 'home', 'nav_label' => 'Home', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'hero_slider', 'style' => 'style-2', 'content' => ['eyebrow' => 'Admissions Open {session}']],
                    ['type' => 'highlights', 'style' => 'style-2', 'content' => ['items' => [
                        ['icon' => 'lightbulb', 'title' => 'Learn by Doing', 'text' => 'Projects, labs and real problems — not just textbooks.'],
                        ['icon' => 'shield-check', 'title' => 'Safe & Connected', 'text' => 'Secure campus with live updates to parents.'],
                        ['icon' => 'trophy', 'title' => 'Proven Results', 'text' => 'Consistently strong CBSE board outcomes.'],
                    ]]],
                    ['type' => 'about', 'style' => 'style-2', 'content' => [
                        'eyebrow' => 'Why {school_name}', 'title' => 'A School Built for the Future',
                        'body' => "{school_name} pairs the depth of the CBSE curriculum with the tools of the modern world. In {city}, we are known for classrooms that hum with questions, teachers who mentor rather than lecture, and students who leave ready for anything.",
                        'cta_text' => 'Our Story', 'cta_link' => '/about',
                    ]],
                    ['type' => 'stats', 'style' => 'style-3', 'content' => ['eyebrow' => 'At a Glance', 'title' => '{school_name} in Numbers']],
                    ['type' => 'features', 'style' => 'style-2', 'content' => ['eyebrow' => 'Campus & Labs', 'title' => 'Infrastructure That Inspires']],
                    ['type' => 'announcements', 'style' => 'style-1', 'content' => ['eyebrow' => 'Stay in the Loop', 'title' => 'News & Announcements']],
                    ['type' => 'gallery', 'style' => 'style-2', 'content' => ['eyebrow' => 'Life at School', 'title' => 'Moments at {school_name}']],
                    ['type' => 'fee_pay', 'style' => 'style-1', 'content' => []],
                    ['type' => 'testimonials', 'style' => 'style-2', 'content' => ['eyebrow' => 'Community Voices', 'title' => 'What Families Say']],
                    ['type' => 'cta', 'style' => 'style-2', 'content' => ['eyebrow' => 'Seats Filling Fast', 'title' => 'Ready to Join Us?', 'cta_text' => 'Start Your Application', 'cta_link' => '/admission']],
                    ['type' => 'contact', 'style' => 'style-1', 'content' => ['eyebrow' => 'Get in Touch', 'title' => 'Visit or Contact Us']],
                ],
            ],
            [
                'title' => 'About Us', 'slug' => 'about', 'type' => 'about', 'nav_label' => 'About', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'about', 'style' => 'style-1', 'content' => [
                        'eyebrow' => 'Our Story', 'title' => 'Ambition With Heart', 'badge' => 'CBSE Affiliated',
                        'body' => "Since {established}, {school_name} has grown alongside {city} — a school where high expectations and genuine care go hand in hand. We measure success not only in marks, but in confidence, character and the courage to try.",
                    ]],
                    ['type' => 'highlights', 'style' => 'style-1', 'content' => ['items' => [
                        ['icon' => 'target', 'title' => 'Our Mission', 'text' => 'To equip every student with the knowledge, skills and values to thrive in a changing world.'],
                        ['icon' => 'compass', 'title' => 'Our Vision', 'text' => 'To be the region\'s most future-ready school, where innovation is a habit.'],
                        ['icon' => 'heart', 'title' => 'Our Values', 'text' => 'Curiosity, integrity, resilience and respect — practised daily, not just displayed.'],
                    ]]],
                    ['type' => 'stats', 'style' => 'style-1', 'content' => ['eyebrow' => 'Our Impact', 'title' => 'Growing Every Year']],
                    ['type' => 'testimonials', 'style' => 'style-1', 'content' => ['eyebrow' => 'Testimonials', 'title' => 'Trusted by Families']],
                ],
            ],
            [
                'title' => 'Academics', 'slug' => 'academics', 'type' => 'academics', 'nav_label' => 'Academics', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'Curriculum', 'title' => 'Structured for Every Stage', 'items' => [
                        ['icon' => 'sparkle', 'title' => 'Primary Wing (I–V)', 'text' => 'Play-powered foundations in literacy, numeracy and confidence.'],
                        ['icon' => 'compass', 'title' => 'Middle Wing (VI–VIII)', 'text' => 'Exploration, projects and concept mastery across disciplines.'],
                        ['icon' => 'pencil', 'title' => 'Secondary (IX–X)', 'text' => 'Focused CBSE board preparation with mentoring and analytics.'],
                        ['icon' => 'graduation-cap', 'title' => 'Senior Secondary (XI–XII)', 'text' => 'Science, Commerce and Humanities with career-track guidance.'],
                    ]]],
                    ['type' => 'stats', 'style' => 'style-2', 'content' => ['eyebrow' => 'Outcomes', 'title' => 'Results That Speak']],
                    ['type' => 'results', 'style' => 'style-1', 'content' => ['eyebrow' => 'Live Results', 'title' => 'Check Your Result Online']],
                    ['type' => 'toppers', 'style' => 'style-1', 'content' => ['eyebrow' => 'Achievers']],
                    ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Questions', 'title' => 'Academics — FAQs', 'items' => [
                        ['q' => 'Which board is the school affiliated to?', 'a' => 'We are affiliated to the Central Board of Secondary Education (CBSE), New Delhi.'],
                        ['q' => 'How is technology used in classrooms?', 'a' => 'Every classroom is equipped with interactive panels; students use digital tools for projects, assessments and revision.'],
                        ['q' => 'How is progress shared with parents?', 'a' => 'Through continuous assessment reports and the parent app — results, attendance and teacher feedback in one place.'],
                        ['q' => 'Are there enrichment programmes?', 'a' => 'Yes — olympiad coaching, coding clubs, sports academies and performing-arts programmes run through the year.'],
                    ]]],
                    ['type' => 'cta', 'style' => 'style-1', 'content' => ['eyebrow' => 'Take the Next Step', 'title' => 'See the Classrooms Yourself', 'cta_text' => 'Book a Campus Tour', 'cta_link' => '/contact']],
                ],
            ],
            [
                'title' => 'Facilities', 'slug' => 'facilities', 'type' => 'facilities', 'nav_label' => 'Facilities', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'World-Class Infrastructure', 'title' => 'Explore Our Campus']],
                    ['type' => 'gallery', 'style' => 'style-1', 'content' => ['eyebrow' => 'Photo Tour', 'title' => 'Inside {school_name}']],
                    ['type' => 'cta', 'style' => 'style-2', 'content' => ['eyebrow' => 'Experience It Live', 'title' => 'Schedule a Campus Visit', 'cta_text' => 'Book a Visit', 'cta_link' => '/contact']],
                ],
            ],
            [
                'title' => 'Contact', 'slug' => 'contact', 'type' => 'contact', 'nav_label' => 'Contact', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'contact', 'style' => 'style-2', 'content' => ['eyebrow' => 'Reach Us', 'title' => 'Let\'s Talk']],
                    ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions', 'title' => 'Common Questions', 'items' => [
                        ['q' => 'How do I apply for admission?', 'a' => 'Submit the enquiry form and our admissions team will call you within 1–2 working days.'],
                        ['q' => 'What are the school timings?', 'a' => 'School runs Monday to Saturday; detailed wing-wise timings are shared at admission.'],
                        ['q' => 'Is transport available in my area?', 'a' => 'Our GPS-tracked buses cover most of {city}. Contact the office to confirm your route.'],
                    ]]],
                ],
            ],
        ];
    }
}
