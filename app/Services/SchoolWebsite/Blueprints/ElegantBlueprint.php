<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite\Blueprints;

/**
 * "Ivory" — a refined, serene school website. Graceful serif headings,
 * wine + muted gold, generous whitespace and a calm, assured voice. Suits
 * heritage convent schools and institutions that lead with character.
 */
class ElegantBlueprint extends SiteBlueprint
{
    public function key(): string
    {
        return 'elegant';
    }

    public function name(): string
    {
        return 'Ivory';
    }

    public function description(): string
    {
        return 'A refined, serene look — graceful serif headlines, wine & muted gold, calm copy and generous whitespace. Ideal for schools with a legacy of character.';
    }

    public function tagline(): string
    {
        return 'Refined · Serene · Timeless';
    }

    public function headerStyle(): string
    {
        return 'centered';
    }

    public function footerStyle(): string
    {
        return 'centered';
    }

    public function theme(): array
    {
        return [
            'colors' => [
                'primary'   => '#5b2333',
                'secondary' => '#3a1420',
                'accent'    => '#b08d57',
                'bg_mode'   => 'light',
            ],
            'typography' => ['pairing' => 'elegant'],
        ];
    }

    public function slides(): array
    {
        return [
            ['title' => 'An Education of Grace & Depth', 'subtitle' => 'At {school_name}, children grow in wisdom, warmth and quiet confidence — as they have since {established}.', 'cta_text' => 'Apply for Admission', 'cta_link' => '/admission'],
            ['title' => 'Character First, Always', 'subtitle' => 'A CBSE education grounded in values, the arts and the joy of learning done well.', 'cta_text' => 'Discover Our Ethos', 'cta_link' => '/about'],
            ['title' => 'A Community of Care', 'subtitle' => 'Small enough to know every child by name; large enough to open every door in {city}.', 'cta_text' => 'Enquire Now', 'cta_link' => '/admission'],
        ];
    }

    public function facilities(): array
    {
        return [
            ['title' => 'Classical Library', 'icon' => 'book-open', 'description' => 'A calm, light-filled library where reading is a daily ritual, not an assignment.'],
            ['title' => 'Music & Fine Arts Wing', 'icon' => 'music', 'description' => 'Dedicated studios for vocal and instrumental music, dance, painting and theatre.'],
            ['title' => 'Science Laboratories', 'icon' => 'flask', 'description' => 'Well-appointed physics, chemistry and biology labs for careful, hands-on inquiry.'],
            ['title' => 'Sports Grounds', 'icon' => 'football', 'description' => 'Green playing fields and courts where sportsmanship matters as much as the score.'],
            ['title' => 'Chapel-Quiet Study Halls', 'icon' => 'home', 'description' => 'Serene study spaces that teach focus, stillness and the discipline of deep work.'],
            ['title' => 'Safe Transport', 'icon' => 'bus', 'description' => 'Attendant-supervised, GPS-tracked buses serving families across {city}.'],
        ];
    }

    public function testimonials(): array
    {
        return [
            ['name' => 'Mrs. Leela Menon', 'role' => 'Parent, Grade III', 'content' => 'There is a gentleness to this school that is rare. My daughter is known, valued and beautifully taught.'],
            ['name' => 'Aditi Deshpande', 'role' => 'Alumna, Batch of 2015', 'content' => '{school_name} gave me more than an education — it gave me a compass. The values I learnt there guide me still.'],
            ['name' => 'Col. R. Bhatia (Retd.)', 'role' => 'Grandparent & Guardian', 'content' => 'Discipline with dignity, tradition with warmth. Watching my grandson flourish here has been a joy.'],
        ];
    }

    public function pages(): array
    {
        return [
            [
                'title' => 'Home', 'slug' => 'home', 'type' => 'home', 'nav_label' => 'Home', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'hero_slider', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions Open {session}']],
                    ['type' => 'highlights', 'style' => 'style-1', 'content' => ['items' => [
                        ['icon' => 'heart', 'title' => 'Nurturing Care', 'text' => 'Every child known by name, guided with patience and genuine warmth.'],
                        ['icon' => 'book-open', 'title' => 'Depth of Learning', 'text' => 'A CBSE curriculum taught slowly enough to be understood deeply.'],
                        ['icon' => 'sparkle', 'title' => 'Grace & Character', 'text' => 'Values, arts and manners woven into every ordinary school day.'],
                    ]]],
                    ['type' => 'about', 'style' => 'style-1', 'content' => [
                        'eyebrow' => 'Welcome to {school_name}', 'title' => 'Where Childhood Is Honoured', 'badge' => 'Since {established}',
                        'body' => "In a hurried world, {school_name} chooses depth over noise. Our classrooms in {city} are places of quiet industry and genuine delight — where able teachers form young minds with rigour, patience and love.",
                        'cta_text' => 'Read Our Story', 'cta_link' => '/about',
                    ]],
                    ['type' => 'stats', 'style' => 'style-1', 'content' => ['eyebrow' => 'A Glance', 'title' => 'The School in Numbers']],
                    ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'Our Spaces', 'title' => 'A Campus Made for Growing Minds']],
                    ['type' => 'testimonials', 'style' => 'style-1', 'content' => ['eyebrow' => 'In Their Words', 'title' => 'A Community That Trusts Us']],
                    ['type' => 'announcements', 'style' => 'style-1', 'content' => ['eyebrow' => 'From the Office', 'title' => 'News & Announcements']],
                    ['type' => 'gallery', 'style' => 'style-1', 'content' => ['eyebrow' => 'School Life', 'title' => 'Small Moments, Great Days']],
                    ['type' => 'fee_pay', 'style' => 'style-1', 'content' => []],
                    ['type' => 'cta', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions {session}', 'title' => 'Give Your Child a Gentle, Excellent Start', 'cta_text' => 'Explore Admissions', 'cta_link' => '/admission']],
                    ['type' => 'contact', 'style' => 'style-1', 'content' => ['eyebrow' => 'Call on Us', 'title' => 'Visit or Write to Us']],
                ],
            ],
            [
                'title' => 'About Us', 'slug' => 'about', 'type' => 'about', 'nav_label' => 'About', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'about', 'style' => 'style-3', 'content' => [
                        'eyebrow' => 'Our Story', 'title' => 'A Quiet Legacy of Excellence',
                        'body' => "Founded in {established}, {school_name} has served the families of {city} for generations. Much has changed around us; our conviction has not — that a fine education forms the whole person: intellect, character and heart.",
                    ]],
                    ['type' => 'highlights', 'style' => 'style-2', 'content' => ['items' => [
                        ['icon' => 'target', 'title' => 'Our Mission', 'text' => 'To form thoughtful, capable and kind young people, one child at a time.'],
                        ['icon' => 'leaf', 'title' => 'Our Vision', 'text' => 'A school where excellence is pursued calmly and character is the true curriculum.'],
                        ['icon' => 'shield-check', 'title' => 'Our Promise', 'text' => 'Safety, honesty and an unhurried, rigorous education for every child.'],
                    ]]],
                    ['type' => 'stats', 'style' => 'style-2', 'content' => ['eyebrow' => 'Our Journey', 'title' => 'Steadily Growing']],
                    ['type' => 'testimonials', 'style' => 'style-2', 'content' => ['eyebrow' => 'Testimonials', 'title' => 'Voices of Our Families']],
                ],
            ],
            [
                'title' => 'Academics', 'slug' => 'academics', 'type' => 'academics', 'nav_label' => 'Academics', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'features', 'style' => 'style-2', 'content' => ['eyebrow' => 'The Curriculum', 'title' => 'Learning, Stage by Stage', 'items' => [
                        ['icon' => 'sun', 'title' => 'Primary Wing (I–V)', 'text' => 'Gentle, joyful foundations — reading, numbers, wonder and good habits.'],
                        ['icon' => 'compass', 'title' => 'Middle Wing (VI–VIII)', 'text' => 'Widening horizons through projects, languages and the sciences.'],
                        ['icon' => 'pencil', 'title' => 'Secondary (IX–X)', 'text' => 'Careful CBSE board preparation with close mentoring.'],
                        ['icon' => 'graduation-cap', 'title' => 'Senior Secondary (XI–XII)', 'text' => 'Science, Commerce and Humanities streams with personal guidance.'],
                    ]]],
                    ['type' => 'stats', 'style' => 'style-3', 'content' => ['eyebrow' => 'Results', 'title' => 'Quiet, Consistent Excellence']],
                    ['type' => 'results', 'style' => 'style-1', 'content' => ['eyebrow' => 'Results Announced', 'title' => 'Find Your Result']],
                    ['type' => 'toppers', 'style' => 'style-1', 'content' => ['eyebrow' => 'With Gratitude', 'title' => 'Our Students\' Achievements']],
                    ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Questions', 'title' => 'Academics — FAQs', 'items' => [
                        ['q' => 'Which board is the school affiliated to?', 'a' => 'We are affiliated to the Central Board of Secondary Education (CBSE), New Delhi.'],
                        ['q' => 'How large are the classes?', 'a' => 'We keep sections deliberately modest so teachers truly know every child.'],
                        ['q' => 'How are the arts taught?', 'a' => 'Music, art and theatre are timetabled subjects with dedicated studios — not occasional activities.'],
                        ['q' => 'Is remedial support available?', 'a' => 'Yes. Learning-support teachers work quietly alongside classrooms wherever a child needs more time.'],
                    ]]],
                    ['type' => 'cta', 'style' => 'style-2', 'content' => ['eyebrow' => 'Come and See', 'title' => 'The Best Introduction Is a Visit', 'cta_text' => 'Arrange a Visit', 'cta_link' => '/contact']],
                ],
            ],
            [
                'title' => 'Facilities', 'slug' => 'facilities', 'type' => 'facilities', 'nav_label' => 'Facilities', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'features', 'style' => 'style-1', 'content' => ['eyebrow' => 'Our Campus', 'title' => 'Rooms That Teach, Grounds That Play']],
                    ['type' => 'gallery', 'style' => 'style-2', 'content' => ['eyebrow' => 'A Glimpse', 'title' => 'Around {school_name}']],
                    ['type' => 'cta', 'style' => 'style-1', 'content' => ['eyebrow' => 'Welcome Anytime', 'title' => 'Walk the Corridors Yourself', 'cta_text' => 'Book a Visit', 'cta_link' => '/contact']],
                ],
            ],
            [
                'title' => 'Contact', 'slug' => 'contact', 'type' => 'contact', 'nav_label' => 'Contact', 'show_in_nav' => true,
                'sections' => [
                    ['type' => 'contact', 'style' => 'style-2', 'content' => ['eyebrow' => 'Reach Us', 'title' => 'We Would Be Glad to Hear From You']],
                    ['type' => 'faq', 'style' => 'style-1', 'content' => ['eyebrow' => 'Admissions', 'title' => 'Before You Call', 'items' => [
                        ['q' => 'How do I apply for admission?', 'a' => 'Send the enquiry form and our admissions office will reach you within 1–2 working days.'],
                        ['q' => 'When may we visit the school?', 'a' => 'Campus visits are welcomed on working days by appointment — we will happily show you around.'],
                        ['q' => 'Is transport available in my area?', 'a' => 'Our supervised buses serve most of {city}. The office can confirm your route.'],
                    ]]],
                ],
            ],
        ];
    }
}
