<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite\Blueprints;

/**
 * "Heritage" — a complete, premium CBSE-school website. Serif/sans pairing,
 * deep-green + gold palette, five purpose-built pages with curated copy so the
 * site looks finished the moment it is applied.
 */
class HeritageBlueprint extends SiteBlueprint
{
    public function key(): string
    {
        return 'heritage';
    }

    public function name(): string
    {
        return 'Heritage';
    }

    public function description(): string
    {
        return 'A prestigious, academic look — serif headlines, deep green & gold, five ready pages with rich content. Ideal for established CBSE schools.';
    }

    public function tagline(): string
    {
        return 'Prestigious · Academic · CBSE-ready';
    }

    public function theme(): array
    {
        return [
            'colors' => [
                'primary'   => '#0f5132',
                'secondary' => '#0a3622',
                'accent'    => '#c9a227',
                'bg_mode'   => 'light',
            ],
            'typography' => ['pairing' => 'heritage'],
        ];
    }

    public function slides(): array
    {
        return [
            ['title' => 'Where Tradition Meets Tomorrow', 'subtitle' => '{school_name} has been nurturing confident, compassionate and capable young minds since {established}.', 'cta_text' => 'Apply for Admission', 'cta_link' => '/admission'],
            ['title' => 'Excellence in Every Endeavour', 'subtitle' => 'A CBSE curriculum enriched with sports, arts and values-based learning.', 'cta_text' => 'Explore Academics', 'cta_link' => '/academics'],
            ['title' => 'Begin the Journey With Us', 'subtitle' => 'Give your child a foundation built on knowledge, character and curiosity — right here in {city}.', 'cta_text' => 'Enquire Now', 'cta_link' => '/admission'],
        ];
    }

    public function facilities(): array
    {
        return [
            ['title' => 'Science & Robotics Labs', 'icon' => 'microscope', 'description' => 'Advanced physics, chemistry, biology and robotics labs with modern apparatus for hands-on discovery.'],
            ['title' => 'Digital Library', 'icon' => 'book-open', 'description' => 'Over 20,000 titles and a dedicated digital research wing with quiet reading zones.'],
            ['title' => 'Sports Complex', 'icon' => 'football', 'description' => 'All-weather turf, basketball and tennis courts, an athletics track and an indoor stadium.'],
            ['title' => 'Smart Classrooms', 'icon' => 'monitor', 'description' => 'Every classroom is technology-enabled with interactive panels and high-speed connectivity.'],
            ['title' => 'Performing Arts Centre', 'icon' => 'music', 'description' => 'A 500-seat auditorium with professional acoustics, music, dance and theatre studios.'],
            ['title' => 'Safe Transport', 'icon' => 'bus', 'description' => 'GPS-tracked, attendant-supervised buses covering {city} for safe, comfortable transit.'],
        ];
    }

    public function testimonials(): array
    {
        return [
            ['name' => 'Anjali Sharma', 'role' => 'Parent, Grade VI', 'content' => 'The teachers know my daughter as an individual. She has grown in confidence and genuinely loves coming to school every morning.'],
            ['name' => 'Rohan Verma', 'role' => 'Alumnus, Batch of 2019', 'content' => '{school_name} is more than a school — it is a family. The discipline, values and encouragement I received here shaped who I am today.'],
            ['name' => 'Dr. Meera Nair', 'role' => 'Parent, Grade X', 'content' => 'A rare balance of academic rigour and genuine care for well-being. The transparency and communication are exceptional.'],
        ];
    }

    public function pages(): array
    {
        return [
            $this->home(),
            $this->about(),
            $this->academics(),
            $this->facilitiesPage(),
            $this->contact(),
        ];
    }

    private function home(): array
    {
        return [
            'title' => 'Home', 'slug' => 'home', 'type' => 'home', 'nav_label' => 'Home', 'show_in_nav' => true,
            'sections' => [
                ['type' => 'hero_slider', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions Open {session}']],
                ['type' => 'highlights', 'style' => 'style-1', 'content' => ['items' => [
                    ['icon' => 'presentation', 'title' => 'Passionate Educators', 'text' => 'Dedicated, well-qualified teachers who mentor every child to reach their potential.'],
                    ['icon' => 'book-open', 'title' => 'Holistic Curriculum', 'text' => 'A CBSE framework enriched with life skills, sports, arts and critical thinking.'],
                    ['icon' => 'landmark', 'title' => 'Inspiring Campus', 'text' => 'Safe, green, technology-enabled infrastructure designed for modern learning.'],
                ]]],
                ['type' => 'about', 'style' => 'style-1', 'content' => [
                    'eyebrow' => 'About {school_name}', 'title' => 'A Legacy of Learning & Character', 'badge' => 'CBSE Affiliated',
                    'body' => "{school_name} is a premier CBSE-affiliated institution in {city}, committed to academic excellence, holistic development and strong values. With experienced faculty, modern facilities and a nurturing environment, we empower every student to become a confident, responsible and lifelong learner.",
                    'cta_text' => 'Discover Our Story', 'cta_link' => '/about',
                ]],
                ['type' => 'stats', 'style' => 'style-1', 'content' => ['eyebrow' => 'By the Numbers', 'title' => '{school_name} at a Glance']],
                ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'Our Facilities', 'title' => 'World-Class Infrastructure']],
                ['type' => 'announcements', 'style' => 'style-1', 'content' => ['eyebrow' => 'Stay Informed', 'title' => 'News & Announcements']],
                ['type' => 'results', 'style' => 'style-2', 'content' => []],
                ['type' => 'gallery', 'style' => 'style-1', 'content' => ['eyebrow' => 'Campus Life', 'title' => 'Moments Worth Remembering']],
                ['type' => 'fee_pay', 'style' => 'style-1', 'content' => []],
                ['type' => 'testimonials', 'style' => 'style-1', 'content' => ['eyebrow' => 'In Their Words', 'title' => 'A Community That Trusts Us']],
                ['type' => 'cta', 'style' => 'style-1', 'content' => ['eyebrow' => 'Limited Seats', 'title' => "Your Child's Future Begins Here", 'cta_text' => 'Explore Admissions', 'cta_link' => '/admission']],
                ['type' => 'contact', 'style' => 'style-1', 'content' => ['eyebrow' => 'Get in Touch', 'title' => 'Visit or Contact Us']],
            ],
        ];
    }

    private function about(): array
    {
        return [
            'title' => 'About Us', 'slug' => 'about', 'type' => 'about', 'nav_label' => 'About', 'show_in_nav' => true,
            'sections' => [
                ['type' => 'about', 'style' => 'style-3', 'content' => [
                    'eyebrow' => 'Our Story', 'title' => 'Rooted in Values, Reaching for Excellence',
                    'body' => "Since {established}, {school_name} has been a cornerstone of quality education in {city}. What began with a simple belief — that every child deserves the finest start — has grown into a thriving community of curious learners, dedicated teachers and proud families. We blend timeless values with modern pedagogy to prepare students not just for examinations, but for life.",
                ]],
                ['type' => 'stats', 'style' => 'style-2', 'content' => ['eyebrow' => 'Our Impact', 'title' => 'Growing, Every Year']],
                ['type' => 'highlights', 'style' => 'style-2', 'content' => ['items' => [
                    ['icon' => 'target', 'title' => 'Our Mission', 'text' => 'To nurture confident, ethical and capable individuals ready to shape a better world.'],
                    ['icon' => 'leaf', 'title' => 'Our Vision', 'text' => 'To be a centre of excellence where character and academics grow hand in hand.'],
                    ['icon' => 'heart', 'title' => 'Our Values', 'text' => 'Integrity, respect, curiosity and compassion guide everything we do.'],
                ]]],
                ['type' => 'testimonials', 'style' => 'style-2', 'content' => ['eyebrow' => 'Testimonials', 'title' => 'Voices of Our Community']],
            ],
        ];
    }

    private function academics(): array
    {
        return [
            'title' => 'Academics', 'slug' => 'academics', 'type' => 'academics', 'nav_label' => 'Academics', 'show_in_nav' => true,
            'sections' => [
                ['type' => 'features', 'style' => 'style-2', 'content' => ['eyebrow' => 'Curriculum', 'title' => 'A Well-Rounded Academic Journey', 'items' => [
                    ['icon' => 'calculator', 'title' => 'Primary Wing (I–V)', 'text' => 'Activity-based, joyful learning that builds strong foundations in literacy and numeracy.'],
                    ['icon' => 'compass', 'title' => 'Middle Wing (VI–VIII)', 'text' => 'Concept clarity, projects and exploration across sciences, humanities and languages.'],
                    ['icon' => 'pencil', 'title' => 'Secondary (IX–X)', 'text' => 'Rigorous CBSE preparation with mentoring, practicals and regular assessments.'],
                    ['icon' => 'graduation-cap', 'title' => 'Senior Secondary (XI–XII)', 'text' => 'Science, Commerce and Humanities streams with career and competitive-exam guidance.'],
                ]]],
                ['type' => 'stats', 'style' => 'style-3', 'content' => ['eyebrow' => 'Results', 'title' => 'A Track Record of Success']],
                ['type' => 'results', 'style' => 'style-1', 'content' => ['eyebrow' => 'Results Announced', 'title' => 'Check Your Result Online']],
                ['type' => 'toppers', 'style' => 'style-1', 'content' => ['eyebrow' => 'Proud Moments']],
                ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Questions', 'title' => 'Academics — FAQs', 'items' => [
                    ['q' => 'Which board is the school affiliated to?', 'a' => 'We are affiliated to the Central Board of Secondary Education (CBSE), New Delhi.'],
                    ['q' => 'What streams are offered in senior secondary?', 'a' => 'Science, Commerce and Humanities, with a range of elective subjects.'],
                    ['q' => 'How is student progress assessed?', 'a' => 'Through continuous and comprehensive evaluation — periodic tests, projects and term examinations.'],
                    ['q' => 'Is remedial and enrichment support available?', 'a' => 'Yes. We provide remedial classes for support and enrichment programmes for advanced learners.'],
                ]]],
                ['type' => 'cta', 'style' => 'style-2', 'content' => ['eyebrow' => 'Join Us', 'title' => 'Ready to Begin the Journey?', 'cta_text' => 'Enquire About Admission', 'cta_link' => '/admission']],
            ],
        ];
    }

    private function facilitiesPage(): array
    {
        return [
            'title' => 'Facilities', 'slug' => 'facilities', 'type' => 'facilities', 'nav_label' => 'Facilities', 'show_in_nav' => true,
            'sections' => [
                ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'World-Class Infrastructure', 'title' => 'Our Facilities & Resources']],
                ['type' => 'gallery', 'style' => 'style-2', 'content' => ['eyebrow' => 'Visual Glimpse', 'title' => 'Tour Our Campus']],
                ['type' => 'cta', 'style' => 'style-1', 'content' => ['eyebrow' => 'Come See For Yourself', 'title' => 'Schedule a Campus Visit', 'cta_text' => 'Book a Visit', 'cta_link' => '/contact']],
            ],
        ];
    }

    private function contact(): array
    {
        return [
            'title' => 'Contact', 'slug' => 'contact', 'type' => 'contact', 'nav_label' => 'Contact', 'show_in_nav' => true,
            'sections' => [
                ['type' => 'contact', 'style' => 'style-2', 'content' => ['eyebrow' => 'Reach Us', 'title' => "We'd Love to Hear From You"]],
                ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions', 'title' => 'Common Questions', 'items' => [
                    ['q' => 'What are the school timings?', 'a' => 'School runs Monday to Saturday. Detailed timings are shared at the time of admission.'],
                    ['q' => 'How do I apply for admission?', 'a' => 'Submit the enquiry form above and our admissions team will contact you within 1–2 working days.'],
                    ['q' => 'Is transport available in my area?', 'a' => 'Our GPS-tracked buses cover most localities. Please contact the office to confirm your route.'],
                ]]],
            ],
        ];
    }
}
