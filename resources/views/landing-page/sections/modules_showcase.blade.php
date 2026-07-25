@php
    $title = $section->title ?? 'Explore {50+} Powerful Modules';
    $subtitle = $section->subtitle ?? 'Every module you need to run a modern school — from admissions to alumni.';
    $content = is_array($section->content) ? $section->content : [];
    $sectionId = 'modules';

    $categories = $content['categories'] ?? [
        'Core', 'Academic', 'Finance', 'Communication', 'HR & Staff', 'Apps & Integration',
    ];

    $modules = $content['modules'] ?? [
        ['name' => 'Student Management', 'icon' => 'fas fa-user-graduate', 'category' => 'Core', 'desc' => 'Complete student records, profiles, ID cards, and transfer management.'],
        ['name' => 'Multi-School Panel', 'icon' => 'fas fa-university', 'category' => 'Core', 'desc' => 'Manage multiple schools from a single super admin dashboard.'],
        ['name' => 'Admissions & Enrollment', 'icon' => 'fas fa-clipboard-check', 'category' => 'Core', 'desc' => 'Online admission forms, document uploads, and approval workflows.'],
        ['name' => 'Role & Permission', 'icon' => 'fas fa-user-shield', 'category' => 'Core', 'desc' => 'Granular role-based access control for every module and action.'],
        ['name' => 'Data Import & Export', 'icon' => 'fas fa-file-import', 'category' => 'Core', 'desc' => 'Bulk import students, staff, and fees data via CSV/Excel with error handling.'],
        ['name' => 'Certificate Generator', 'icon' => 'fas fa-certificate', 'category' => 'Core', 'desc' => 'Design and print bulk certificates, character certificates, and leaving letters.'],
        ['name' => 'Front Office Desk', 'icon' => 'fas fa-concierge-bell', 'category' => 'Core', 'desc' => 'Manage admission inquiries, postal dispatch, call logs, and front desk.'],
        ['name' => 'Alumni Management', 'icon' => 'fas fa-user-tie', 'category' => 'Core', 'desc' => 'Maintain alumni databases, organize networking events, and track donations.'],
        ['name' => 'Promotion & Transfer', 'icon' => 'fas fa-level-up-alt', 'category' => 'Core', 'desc' => 'Automated student promotion to next academic sessions with history tracking.'],
        ['name' => 'Disciplinary Records', 'icon' => 'fas fa-gavel', 'category' => 'Core', 'desc' => 'Log student complaints, behavioral incidents, and disciplinary actions.'],

        ['name' => 'Online Exams', 'icon' => 'fas fa-laptop-code', 'category' => 'Academic', 'desc' => 'MCQ, subjective, and descriptive exams with auto-grading.'],
        ['name' => 'Attendance System', 'icon' => 'fas fa-fingerprint', 'category' => 'Academic', 'desc' => 'Manual, biometric (ZKTeco), and app-based attendance tracking.'],
        ['name' => 'Homework & Assignments', 'icon' => 'fas fa-book-open', 'category' => 'Academic', 'desc' => 'Assign, submit, and grade homework with file attachments.'],
        ['name' => 'Timetable & Scheduling', 'icon' => 'fas fa-calendar-alt', 'category' => 'Academic', 'desc' => 'Auto-generate class and teacher timetables with conflict detection.'],
        ['name' => 'Report Cards', 'icon' => 'fas fa-file-invoice', 'category' => 'Academic', 'desc' => 'Custom report card templates with marks, grades, and rankings.'],
        ['name' => 'Library Management', 'icon' => 'fas fa-book', 'category' => 'Academic', 'desc' => 'Book inventory, issue/return tracking, overdue fines, and serial numbers.'],
        ['name' => 'Virtual Library', 'icon' => 'fas fa-book-reader', 'category' => 'Academic', 'desc' => 'Provide students with access to digital ebooks, journals, and video content.'],
        ['name' => 'Lesson Planning', 'icon' => 'fas fa-chalkboard-teacher', 'category' => 'Academic', 'desc' => 'Create topic-wise daily lesson plans and track syllabus completion.'],
        ['name' => 'Live Online Classes', 'icon' => 'fas fa-video', 'category' => 'Academic', 'desc' => 'Schedule and host interactive classes natively via Zoom or Google Meet.'],
        ['name' => 'Study Materials Center', 'icon' => 'fas fa-download', 'category' => 'Academic', 'desc' => 'Upload syllabus, assignments, and study documents for student access.'],
        ['name' => 'Question Bank', 'icon' => 'fas fa-question-circle', 'category' => 'Academic', 'desc' => 'Create and store question banks categorized by subject and difficulty.'],

        ['name' => 'Fee Collection', 'icon' => 'fas fa-credit-card', 'category' => 'Finance', 'desc' => 'Online payments via Razorpay/Stripe, auto receipts, and due reminders.'],
        ['name' => 'Expense Management', 'icon' => 'fas fa-wallet', 'category' => 'Finance', 'desc' => 'Track school expenses, categories, and generate financial reports.'],
        ['name' => 'Payroll System', 'icon' => 'fas fa-money-bill-wave', 'category' => 'Finance', 'desc' => 'Staff salary management with allowances, deductions, and payslips.'],
        ['name' => 'Tally Integration', 'icon' => 'fas fa-exchange-alt', 'category' => 'Finance', 'desc' => 'Sync fees and expenses directly with Tally ERP 9 accounting software.'],
        ['name' => 'Inventory Management', 'icon' => 'fas fa-boxes', 'category' => 'Finance', 'desc' => 'Manage school assets, issue items, track stock, and manage suppliers.'],
        ['name' => 'Vendor Management', 'icon' => 'fas fa-truck-loading', 'category' => 'Finance', 'desc' => 'Maintain a registry of school vendors and manage purchase orders.'],
        ['name' => 'Scholarship & Discounts', 'icon' => 'fas fa-percent', 'category' => 'Finance', 'desc' => 'Manage fee waivers, scholarships, and sibling discounts automatically.'],
        ['name' => 'Miscellaneous Income', 'icon' => 'fas fa-hand-holding-usd', 'category' => 'Finance', 'desc' => 'Track alternate school income sources like events, uniform sales, or donations.'],

        ['name' => 'WhatsApp Notifications', 'icon' => 'fab fa-whatsapp', 'category' => 'Communication', 'desc' => 'Send fee reminders, attendance alerts, and notices via WhatsApp.'],
        ['name' => 'SMS & Email Alerts', 'icon' => 'fas fa-envelope', 'category' => 'Communication', 'desc' => 'Bulk SMS, email campaigns, and event-triggered notifications.'],
        ['name' => 'Notice Board', 'icon' => 'fas fa-bullhorn', 'category' => 'Communication', 'desc' => 'Digital notice board visible to students, parents, and staff.'],
        ['name' => 'Live Chat', 'icon' => 'fas fa-comments', 'category' => 'Communication', 'desc' => 'Real-time messaging between teachers, parents, and administrators.'],
        ['name' => 'Parent Helpdesk', 'icon' => 'fas fa-headset', 'category' => 'Communication', 'desc' => 'Dedicated ticketing portal for parents to raise queries and track resolution.'],
        ['name' => 'Event Calendar', 'icon' => 'fas fa-calendar-check', 'category' => 'Communication', 'desc' => 'Publish school events, holidays, and exam schedules directly to the mobile app.'],

        ['name' => 'Staff Management', 'icon' => 'fas fa-users', 'category' => 'HR & Staff', 'desc' => 'Staff profiles, qualifications, document storage, and leave management.'],
        ['name' => 'Leave Management', 'icon' => 'fas fa-calendar-minus', 'category' => 'HR & Staff', 'desc' => 'Apply, approve, and track leave requests with balance calculations.'],
        ['name' => 'Visitor Management', 'icon' => 'fas fa-id-badge', 'category' => 'HR & Staff', 'desc' => 'Track school visitors with check-in/out, purpose, and photo capture.'],
        ['name' => 'Teacher Evaluations', 'icon' => 'fas fa-star', 'category' => 'HR & Staff', 'desc' => 'Allow students and parents to submit anonymous teacher ratings and feedback.'],
        ['name' => 'Recruitment & Hiring', 'icon' => 'fas fa-briefcase', 'category' => 'HR & Staff', 'desc' => 'Manage job postings, applicant resumes, and interview scheduling.'],
        ['name' => 'Staff ID Cards', 'icon' => 'fas fa-id-card', 'category' => 'HR & Staff', 'desc' => 'Create and print professional staff ID cards with barcodes or QR codes.'],

        ['name' => 'Parent Mobile App', 'icon' => 'fas fa-mobile-alt', 'category' => 'Apps & Integration', 'desc' => 'Flutter app for parents — fees, attendance, homework, report cards.'],
        ['name' => 'Staff Mobile App', 'icon' => 'fas fa-tablet-alt', 'category' => 'Apps & Integration', 'desc' => 'Flutter app for teachers — attendance, marks entry, timetable.'],
        ['name' => 'Bus Tracking GPS', 'icon' => 'fas fa-bus', 'category' => 'Apps & Integration', 'desc' => 'Real-time GPS tracking of school buses with route management.'],
        ['name' => 'REST API', 'icon' => 'fas fa-plug', 'category' => 'Apps & Integration', 'desc' => 'Full REST API for custom integrations with 3rd party systems.'],
        ['name' => 'Biometric Agent', 'icon' => 'fas fa-desktop', 'category' => 'Apps & Integration', 'desc' => 'Windows desktop agent for ZKTeco biometric device synchronization.'],
        ['name' => 'Transport Management', 'icon' => 'fas fa-route', 'category' => 'Apps & Integration', 'desc' => 'Manage vehicle routes, stops, driver allocation, and transport fees.'],
        ['name' => 'Hostel / Dormitory', 'icon' => 'fas fa-bed', 'category' => 'Apps & Integration', 'desc' => 'Manage hostel blocks, room allocation, bed availability, and hostel fees.'],
        ['name' => 'Google/Microsoft SSO', 'icon' => 'fas fa-sign-in-alt', 'category' => 'Apps & Integration', 'desc' => 'Single Sign-On using Google or Microsoft accounts for secure login.'],
        ['name' => 'Automated Backups', 'icon' => 'fas fa-database', 'category' => 'Apps & Integration', 'desc' => 'Automated cloud database backups with easy one-click restoration.']
    ];

    $moduleCount = count($modules);
@endphp

@once('lp-modules_showcase-css')
<style>
    .modules-tech-section {
        position: relative;
        padding: var(--sect-pad) 0;
        background: var(--dark);
        overflow: hidden;
    }

    .modules-tech-section::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(var(--bs-primary-rgb), 0.3), transparent);
    }

    .mt-grid-bg {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.015) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.015) 1px, transparent 1px);
        background-size: 60px 60px;
        pointer-events: none;
    }

    .modules-tech-section .container { position: relative; z-index: 1; }

    .mt-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(var(--bs-primary-rgb), 0.12);
        border: 1px solid rgba(var(--bs-primary-rgb), 0.25);
        color: var(--primary-color);
        padding: 0.4rem 1.2rem;
        border-radius: 50px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-bottom: 1.5rem;
    }

    .mt-badge .mt-count {
        background: rgba(var(--bs-primary-rgb), 0.3);
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
    }

    .mt-title {
        color: rgba(255,255,255,.95);
        font-size: 2.6rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
        letter-spacing: -0.5px;
    }

    .mt-title .mt-gradient {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .mt-subtitle {
        color: rgba(255,255,255,.6);
        font-size: 1.1rem;
        max-width: 600px;
        margin: 0 auto 2.5rem;
    }

    /* Category Filter Tabs */
    .mt-filter-tabs {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 3rem;
    }

    .mt-filter-btn {
        padding: 0.5rem 1.2rem;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.06);
        color: rgba(255,255,255,.6);
        border-radius: 50px;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .mt-filter-btn:hover {
        background: rgba(255, 255, 255, 0.08);
        color: rgba(255,255,255,.75);
    }

    .mt-filter-btn.active {
        background: rgba(var(--bs-primary-rgb), 0.15);
        border-color: rgba(var(--bs-primary-rgb), 0.3);
        color: var(--primary-color);
    }

    /* Module Card */
    .mt-module-card {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 1rem;
        padding: 1.5rem;
        height: 100%;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .mt-module-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2px;
        background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        opacity: 0;
        transition: opacity 0.3s;
    }

    .mt-module-card:hover {
        border-color: rgba(var(--bs-primary-rgb), 0.2);
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25);
        background: rgba(255, 255, 255, 0.05);
    }

    .mt-module-card:hover::before { opacity: 1; }

    .mt-mod-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(var(--bs-primary-rgb), 0.1);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 1rem;
        transition: all 0.3s;
    }

    .mt-module-card:hover .mt-mod-icon {
        background: rgba(var(--bs-primary-rgb), 0.2);
        transform: scale(1.1);
    }

    .mt-mod-name {
        color: rgba(255,255,255,.95);
        font-weight: 700;
        font-size: 0.92rem;
        margin-bottom: 0.3rem;
    }

    .mt-mod-desc {
        color: rgba(255,255,255,.5);
        font-size: 0.8rem;
        line-height: 1.5;
        margin: 0;
    }

    .mt-mod-category-tag {
        position: absolute;
        top: 10px;
        right: 10px;
        font-size: 0.65rem;
        color: rgba(255,255,255,.35);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Animation for filter */
    .mt-module-col {
        transition: opacity 0.4s ease, transform 0.4s ease;
    }

    .mt-module-col.hidden {
        opacity: 0;
        transform: scale(0.8);
        position: absolute;
        visibility: hidden;
        pointer-events: none;
    }

    /* CTA at bottom */
    .mt-bottom-cta {
        margin-top: 3rem;
        padding: 2rem;
        background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.08), rgba(var(--bs-secondary-rgb), 0.08));
        border: 1px solid rgba(var(--bs-primary-rgb), 0.15);
        border-radius: 1.2rem;
        text-align: center;
    }

    .mt-bottom-cta p {
        color: rgba(255,255,255,.6);
        font-size: 1rem;
        margin-bottom: 1rem;
    }

    .mt-bottom-cta p strong {
        color: rgba(255,255,255,.95);
    }

    .mt-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.8rem;
        background: var(--primary-color);
        color: #fff;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(var(--bs-primary-rgb), 0.3);
    }

    .mt-cta-btn:hover {
        background: var(--primary-color);
        filter: brightness(0.9);
        transform: translateY(-2px);
        color: #fff;
    }

    @media (max-width: 768px) {
        .mt-title { font-size: 2rem; }
        .modules-tech-section { padding: var(--sect-pad) 0; }
    }

    @media (max-width: 576px) {
        .mt-module-card { padding: 1rem; }
        .mt-mod-icon { width: 36px; height: 36px; font-size: 0.95rem; margin-bottom: 0.8rem; }
        .mt-mod-name { font-size: 0.85rem; }
        .mt-mod-desc { font-size: 0.75rem; }
        .mt-mod-category-tag { font-size: 0.55rem; top: 8px; right: 8px; }
        .mt-filter-btn { padding: 0.4rem 0.9rem; font-size: 0.75rem; }
    }
</style>
@endonce

<section id="{{ $sectionId }}" class="modules-tech-section">
    <div class="mt-grid-bg"></div>
    <div class="container">
        <div class="text-center">
            <div class="mt-badge">
                <i class="fas fa-cubes"></i>
                All-in-One Platform
                <span class="mt-count">{{ $moduleCount }} Modules</span>
            </div>
            <h2 class="mt-title">
                {!! preg_replace('/\{(.+?)\}/', '<span class="mt-gradient">$1</span>', e($title)) !!}
            </h2>
            @if($subtitle)
                <p class="mt-subtitle">{{ $subtitle }}</p>
            @endif
        </div>

        {{-- Category Filter --}}
        @if(!empty($categories))
            <div class="mt-filter-tabs" id="mt-filters-{{ $sectionId }}">
                <button class="mt-filter-btn active" data-category="all">All</button>
                @foreach($categories as $cat)
                    <button class="mt-filter-btn" data-category="{{ \Illuminate\Support\Str::slug($cat) }}">{{ $cat }}</button>
                @endforeach
            </div>
        @endif

        {{-- Modules Grid --}}
        <div class="row g-3" id="mt-grid-{{ $sectionId }}">
            @foreach($modules as $mIdx => $mod)
                <div class="col-lg-3 col-md-4 col-6 mt-module-col" data-category="{{ \Illuminate\Support\Str::slug($mod['category'] ?? 'other') }}">
                    <div class="mt-module-card">
                        <span class="mt-mod-category-tag">{{ $mod['category'] ?? '' }}</span>
                        <div class="mt-mod-icon">
                            <i class="{{ $mod['icon'] ?? 'fas fa-cube' }}"></i>
                        </div>
                        <div class="mt-mod-name">{{ $mod['name'] ?? 'Module' }}</div>
                        <p class="mt-mod-desc">{{ $mod['desc'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Bottom CTA --}}
        <div class="mt-bottom-cta">
            <p><strong>{{ $moduleCount }}+ modules</strong> included in every plan — no hidden charges, no per-module pricing.</p>
            <a href="{{ route('register') }}" class="mt-cta-btn">
                Get Started Free <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var filters = document.querySelectorAll('#mt-filters-{{ $sectionId }} .mt-filter-btn');
    var cards = document.querySelectorAll('#mt-grid-{{ $sectionId }} .mt-module-col');

    filters.forEach(function(btn) {
        btn.addEventListener('click', function() {
            filters.forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');

            var cat = this.dataset.category;

            cards.forEach(function(card) {
                if (cat === 'all' || card.dataset.category === cat) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        });
    });

    // Scroll-reveal
    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.05 });

    cards.forEach(function(card, idx) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.4s ease ' + (idx * 0.03) + 's, transform 0.4s ease ' + (idx * 0.03) + 's';
        observer.observe(card);
    });
});
</script>
