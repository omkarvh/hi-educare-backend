<?php

namespace App\Listeners;

use App\Models\Student;
use App\Models\Setting;
use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use JeroenNoten\LaravelAdminLte\Events\BuildingMenu;
use App\Models\NotificationType;

class BuildMenuListener
{
    public function handle(BuildingMenu $event): void
    {
        if (app()->runningInConsole() || !Auth::check()) {
            return;
        }

        $user = Auth::user();

        // =========================================================================
        // THE FIX: Initialize ALL variables with a default value.
        // =========================================================================
        $appName = config('app.name', 'PSchool SaaS');
        // $appLogoPath is for the main text logo area, which you aren't using for the image.
        // $appLogoPath1 is for the small sidebar image (adminlte.logo_img). Let's rename for clarity.
        $sidebarLogoPath = 'vendor/adminlte/dist/img/AdminLTELogo.png'; // A sensible default.

        $logoLink = '#';

        if (($user->user_type === 'parent' || $user->user_type === 'student') && Session::has('active_student_id')) {
            $student = Student::with('school')->find(Session::get('active_student_id'));
            if ($student && $student->school) {
                $appName = $student->school->short_name ?: $student->school->name;
                // Use the school's favicon for the small sidebar logo if it exists.
                if ($student->school->favicon) {
                    $sidebarLogoPath = 'storage/' . $student->school->favicon;
                }
            }
        } elseif ($user->user_type === 'superadmin') {
            $settings = Setting::all()->keyBy('key');
            $appName = $settings->get('app_name')?->value ?? $appName;
            // Use the platform's favicon for the small sidebar logo if it exists.
            if ($settings->get('favicon')?->value) {
                $sidebarLogoPath = 'storage/' . $settings->get('favicon')->value;
            }
        } elseif ($user->school) {
            $appName = $user->school->short_name ?: $user->school->name;
            // Use the school's favicon for the small sidebar logo if it exists.
            if ($user->school->favicon) {
                $sidebarLogoPath = 'storage/' . $user->school->favicon;
            }
        }

        // Now, these lines are safe to run because $sidebarLogoPath will always have a value.
        Config::set('adminlte.logo_img', asset($sidebarLogoPath));
        Config::set('adminlte.logo', '<b>' . $appName . '</b>');

        // Share a dynamic favicon URL with all views (for the HTML <head> tag).
        // This replaces AdminLTE's static favicon system which requires files in public/favicons/.
        View::share('dynamicFaviconUrl', asset($sidebarLogoPath));

        // --- MENU BUILDING (This part is correct and does not need changes) ---
        if ($user->user_type === 'superadmin') {
            $this->buildSuperAdminMenu($event, $user);
        } elseif ($user->user_type === 'parent' || $user->user_type === 'student') {
            $this->buildParentMenu($event);
        } elseif ($user->school_id) {
            $this->buildSchoolMenu($event, $user);
        }

        // --- NEW: Universal Sidebar Logout Button (Safety Fallback) ---
        $event->menu->add(['header' => 'ACCOUNT']);
        $event->menu->add([
            'text'    => 'Logout',
            'icon'    => 'fas fa-fw fa-sign-out-alt text-danger',
            'url'     => '#',
            'classes' => 'ep-sidebar-logout-btn',
        ]);
    }

    private function buildSuperAdminMenu($event, $user): void
    {
        $event->menu->add([
            'type' => 'sidebar-menu-search',
            'text' => 'Search Menu...',
        ]);

       // $event->menu->add([
       //     'type'         => 'fullscreen-widget',
       //     'topnav_right' => true,
       // ]);

        // Settings Command Center — plain gear icon in the top navbar. Root only:
        // every route behind the drawer is root-gated, and the drawer shell (which
        // also supplies the .pw-hub-navicon styling) isn't rendered for Group
        // Admins — leaving this entry in would show an unstyled "Settings Center"
        // link that goes nowhere.
        if (! $user->is_restricted_admin) {
            $event->menu->add([
                'text'         => 'Settings Center',
                'url'          => '#settings',
                'topnav_right' => true,
                'icon'         => 'fas fa-cog',
                'classes'      => 'pw-hub-navicon',
            ]);
        }

        // "Get the Apps" drawer — download icon in the top navbar (desktop
        // only via CSS). Shown only when at least one app is downloadable.
        if (\App\Support\AppDistribution::anyAppFor('superadmin')) {
            $event->menu->add([
                'text'         => 'Get the Apps',
                'url'          => '#get-apps',
                'topnav_right' => true,
                'icon'         => 'fas fa-arrow-alt-circle-down',
                'classes'      => 'pw-apps-navicon',
            ]);
        }

        // =====================================================================
        // PLATFORM
        // =====================================================================
        $event->menu->add('PLATFORM');

        // A Group/Branch admin lands on the Branch Overview instead of the
        // platform dashboard, so the menu names the screen they actually get.
        $event->menu->add([
            'text'  => $user->is_restricted_admin ? 'Branch Overview' : 'Dashboard',
            'route' => 'superadmin.dashboard',
            'icon'  => 'fas fa-fw fa-tachometer-alt',
        ]);

        $event->menu->add([
            'text'  => 'My Profile',
            'route' => 'superadmin.profile.edit',
            'icon'  => 'fas fa-fw fa-user-shield',
        ]);

        $event->menu->add([
            'text'  => $user->is_restricted_admin ? 'My Branches' : 'Schools',
            'route' => 'superadmin.schools.index',
            'icon'  => 'fas fa-fw fa-university',
        ]);

        if (!$user->is_restricted_admin) {
            $event->menu->add([
                'text'  => 'Plans',
                'route' => 'superadmin.plans.index',
                'icon'  => 'fas fa-fw fa-box',
            ]);

            $event->menu->add([
                'text'  => 'Team',
                'route' => 'superadmin.team.index',
                'icon'  => 'fas fa-fw fa-users-cog',
            ]);


        }

        $event->menu->add([
            'text'  => 'Payments',
            'route' => 'superadmin.orders.index',
            'icon'  => 'fas fa-fw fa-credit-card',
        ]);

        $event->menu->add([
            'text'  => 'Templates',
            'route' => 'superadmin.templates.index',
            'icon'  => 'fas fa-fw fa-file-contract',
        ]);

        // =====================================================================
        // REPORTS
        // =====================================================================
        $event->menu->add([
            'text'    => 'Reports',
            'icon'    => 'fas fa-fw fa-chart-bar',
            'submenu' => [
                ['text' => 'Login Logs', 'route' => 'superadmin.reports.logins', 'icon' => 'fas fa-fw fa-history'],
                ['text' => 'Schools Usage', 'route' => 'superadmin.reports.schools', 'icon' => 'fas fa-fw fa-school'],
                ['text' => 'Fee Collections', 'route' => 'superadmin.reports.fees', 'icon' => 'fas fa-fw fa-hand-holding-usd'],
                ['text' => 'Attendance Trends', 'route' => 'superadmin.reports.attendance', 'icon' => 'fas fa-fw fa-calendar-check'],
                ['text' => 'Engagement Audit', 'route' => 'superadmin.reports.engagement', 'icon' => 'fas fa-fw fa-medal'],
                ['text' => 'Communications', 'route' => 'superadmin.reports.communications', 'icon' => 'fas fa-fw fa-envelope-open-text'],
            ],
        ]);

        // Settings — grouped submenu (Root Only)
        if (!$user->is_restricted_admin) {
            $settingsSubmenu = [
                    ['text' => 'Settings Center', 'url' => '#settings',                             'icon' => 'fas fa-fw fa-rocket text-warning'],
                    ['text' => 'General',       'route' => 'superadmin.settings.index',             'icon' => 'fas fa-fw fa-sliders-h'],
                    ['text' => 'Menu Builder',  'route' => 'superadmin.master-menu.index',          'icon' => 'fas fa-fw fa-sitemap'],
                    ['text' => 'Payments',      'route' => 'superadmin.gateways.index',             'icon' => 'fas fa-fw fa-credit-card'],
                    ['text' => 'SMS',           'route' => 'superadmin.sms-gateways.index',         'icon' => 'fas fa-fw fa-sms'],
                    ['text' => 'Notifications', 'route' => 'superadmin.notification-types.index',   'icon' => 'fas fa-fw fa-bell'],
                    ['text' => 'Appearance',    'route' => 'superadmin.theme.index',                'icon' => 'fas fa-fw fa-paint-brush'],
                ];

            // Conditionally add Face Vectors if face login is enabled
            if (Setting::where('key', 'face_login_enabled')->value('value') === '1') {
                $settingsSubmenu[] = ['text' => 'Face Vectors', 'route' => 'superadmin.face-vectors.index', 'icon' => 'fas fa-fw fa-camera text-info'];
            }

            $event->menu->add([
                'text'    => 'Settings',
                'icon'    => 'fas fa-fw fa-cogs',
                'submenu' => $settingsSubmenu,
            ]);

            // Communication Wallet — platform-owned WhatsApp/SMS resale.
            $event->menu->add([
                'text'    => 'Comms Wallet',
                'icon'    => 'fas fa-fw fa-wallet',
                'submenu' => [
                    ['text' => 'Wallet Oversight', 'route' => 'superadmin.comms.wallets.index', 'icon' => 'fas fa-fw fa-balance-scale'],
                    ['text' => 'Rate Cards',       'route' => 'superadmin.comms.rates.index',   'icon' => 'fas fa-fw fa-tags'],
                    ['text' => 'Meta / DLT Config', 'url'  => route('superadmin.settings.index') . '#content-comms', 'icon' => 'fas fa-fw fa-cog'],
                ],
            ]);

            // API Documentation Center — live catalog of every API endpoint.
            $event->menu->add([
                'text'  => 'API Docs',
                'route' => 'superadmin.api-docs.index',
                'icon'  => 'fas fa-fw fa-plug',
            ]);

            // Support Desk — school-raised tickets. Badge counts messages the
            // platform hasn't read yet (SchoolScope keeps a restricted admin's
            // count to their own schools).
            $supportUnread = (int) \App\Models\SupportTicket::sum('admin_unread');
            $event->menu->add([
                'text'        => 'Support Tickets',
                'route'       => 'superadmin.support.index',
                'icon'        => 'fas fa-fw fa-headset',
                'label'       => $supportUnread > 0 ? $supportUnread : null,
                'label_color' => 'danger',
                'active'      => ['superadmin/support*'],
            ]);

            // Server Management — promoted to top-level for importance
            $event->menu->add([
                'text'    => 'Server & Health',
                'icon'    => 'fas fa-fw fa-server',
                'submenu' => [
                    ['text' => 'Server Health',    'route' => 'superadmin.health.index',           'icon' => 'fas fa-fw fa-heartbeat'],
                    ['text' => 'Storage',          'route' => 'superadmin.storage.index',          'icon' => 'fas fa-fw fa-chart-pie'],
                    ['text' => 'Backups',          'route' => 'superadmin.backup-center.index',    'icon' => 'fas fa-fw fa-database'],
                    ['text' => 'Software Updates', 'route' => 'superadmin.software-updates.index', 'icon' => 'fas fa-fw fa-cloud-download-alt'],
                    ['text' => 'Server Settings',  'route' => 'superadmin.infra.index',            'icon' => 'fas fa-fw fa-hdd'],
                ],
            ]);
        }

        if (!$user->is_restricted_admin) {
            // =====================================================================
            // WEBSITE & AI
            // =====================================================================
            $event->menu->add('WEBSITE');

            // Landing Page — the whole public marketing site in ONE group
            // (per user QA: pages/nav/sitemap belong with the landing page,
            // and School Site Templates doesn't deserve a top-level slot).
            $event->menu->add([
                'text'    => 'Landing Page',
                'icon'    => 'fas fa-fw fa-bullhorn',
                'submenu' => [
                    ['text' => 'Visual Builder',      'route' => 'superadmin.landingpage.index',           'icon' => 'fas fa-fw fa-magic'],
                    ['text' => 'Full Templates',      'route' => 'superadmin.landingpage.templates.index', 'icon' => 'fas fa-fw fa-code'],
                    ['text' => 'Pages',               'route' => 'superadmin.pages.index',                 'icon' => 'fas fa-fw fa-file-alt'],
                    ['text' => 'Navigation & Footer', 'route' => 'superadmin.menu.index',                  'icon' => 'fas fa-fw fa-bars'],
                    ['text' => 'Sitemap',             'route' => 'superadmin.sitemap.index',               'icon' => 'fas fa-fw fa-globe-americas'],
                    ['text' => 'School Site Templates', 'route' => 'superadmin.school-templates.index',    'icon' => 'fas fa-fw fa-palette'],
                    ['text' => 'Preview Site',        'url' => '/', 'target' => '_blank',                  'icon' => 'fas fa-fw fa-external-link-alt'],
                ],
            ]);

            $event->menu->add('AI & CONTENT');

            // Blog — grouped submenu
            $event->menu->add([
                'text'    => 'Blog',
                'icon'    => 'fas fa-fw fa-blog',
                'submenu' => [
                    ['text' => 'Posts',      'route' => 'superadmin.blog-posts.index',       'icon' => 'fas fa-fw fa-edit'],
                    ['text' => 'Categories', 'route' => 'superadmin.blog-categories.index',  'icon' => 'fas fa-fw fa-tags'],
                ],
            ]);

            // Knowledge Base — grouped submenu
            $event->menu->add([
                'text'    => 'Knowledge Base',
                'icon'    => 'fas fa-fw fa-book-reader',
                'submenu' => [
                    ['text' => 'Categories', 'route' => 'superadmin.knowledge-base.categories.index', 'icon' => 'fas fa-fw fa-layer-group'],
                    ['text' => 'Articles',   'route' => 'superadmin.knowledge-base.articles.index',   'icon' => 'fas fa-fw fa-file-alt'],
                ],
            ]);

            // AI Management — grouped submenu
            $event->menu->add([
                'text'    => 'AI Management',
                'icon'    => 'fas fa-fw fa-robot',
                'submenu' => [
                    ['text' => 'AI Settings',    'route' => 'superadmin.knowledge-base.ai-settings.index', 'icon' => 'fas fa-fw fa-cog'],
                    ['text' => 'AI Analytics',   'route' => 'superadmin.ai-analytics.index',               'icon' => 'fas fa-fw fa-chart-line'],
                    ['text' => 'Content Safety', 'route' => 'superadmin.nsfw.index',                       'icon' => 'fas fa-fw fa-shield-alt'],
                ],
            ]);

            $event->menu->add([
                'text'  => 'Onboarding Templates',
                'route' => 'superadmin.onboarding-templates.index',
                'icon'  => 'fas fa-fw fa-clipboard-list',
            ]);


        }
    }

    /**
     * True if the active child has at least one OSM paper the school has published
     * to parents and that is final (finalized, or evaluated when no moderation).
     * Used to keep the "Evaluated Papers" parent menu hidden until enabled.
     */
    private function parentHasEvaluatedPapers(int $studentId): bool
    {
        try {
            return \App\Models\OsmAnswerSheet::where('student_id', $studentId)
                ->whereHas('session', fn ($q) => $q->where('publish_to_parent', true))
                ->where(function ($q) {
                    $q->where('status', 'finalized')
                        ->orWhere(fn ($q2) => $q2->where('status', 'evaluated')
                            ->whereHas('session', fn ($s) => $s->where('moderation_level', 0)));
                })
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function buildParentMenu($event): void
    {
        if (!Session::has('active_student_id')) return;
        $childrenIds = Session::get('children_ids', []);
        $children = Student::whereIn('id', $childrenIds)->get();
        $activeChild = $children->firstWhere('id', Session::get('active_student_id'));

       // $event->menu->add([
        //    'type'         => 'fullscreen-widget',
        //    'topnav_right' => true,
       // ]);

        $event->menu->add([
            'type' => 'sidebar-menu-search',
            'text' => 'Search Menu...',
        ]);

        // "Get the App" — download icon in the top navbar. Unlike the admin
        // panels this stays visible on mobile (pw-apps-navicon-mobile): a
        // parent browsing on their phone installs the app directly.
        if (\App\Support\AppDistribution::anyAppFor('parent')) {
            $event->menu->add([
                'text'         => 'Get the App',
                'url'          => '#get-apps',
                'topnav_right' => true,
                'icon'         => 'fas fa-arrow-alt-circle-down',
                'classes'      => 'pw-apps-navicon pw-apps-navicon-mobile',
            ]);
        }

        $event->menu->add(['header' => 'PORTAL NAVIGATION']);
        $event->menu->add(['text' => 'Dashboard', 'route'  => 'parent.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt']);

        if ($children->count() > 1 && $activeChild) {
            $submenu = $children->map(fn($child) => [
                'text'  => $child->full_name,
                'route' => ['parent.switch-child', ['studentId' => $child->id]],
                'icon'  => $child->id == $activeChild->id ? 'fas fa-fw fa-check-circle text-success' : 'far fa-fw fa-circle',
            ])->toArray();
            $event->menu->add(['text' => 'Viewing: ' . $activeChild->first_name, 'icon' => 'fas fa-fw fa-users', 'submenu' => $submenu]);
        }

        // =========================================================================
        // MODULE VISIBILITY CHECKER
        // =========================================================================
        $parentSchool = $activeChild?->school;
        $parentPlanFeatures = is_array($parentSchool?->plan?->features) ? $parentSchool->plan->features : [];
        $parentDisabledModules = is_array($parentSchool?->disabled_modules) ? $parentSchool->disabled_modules : [];
        $parentRestrictedModules = is_array($parentSchool?->restricted_modules) ? $parentSchool->restricted_modules : [];
        $parentModuleConfig = config('modules', []);

        $isModuleVisible = function (string $key) use ($parentPlanFeatures, $parentDisabledModules, $parentRestrictedModules, $parentModuleConfig): bool {
            $isCore = $parentModuleConfig[$key]['is_core'] ?? false;
            if ($isCore) return true;
            if (!in_array($key, $parentPlanFeatures)) return false;
            if (in_array($key, $parentRestrictedModules)) return false;
            if (in_array($key, $parentDisabledModules)) return false;
            return true;
        };


        // =========================================================================
        // ADD THE NEW "MY PROFILE" LINK HERE
        // =========================================================================
        $event->menu->add([
            'text' => 'My Profile',
            'route'  => 'parent.profile.edit',
            'icon' => 'fas fa-fw fa-user-cog'
        ]);

        $event->menu->add(['header' => 'ACADEMICS']);
        $event->menu->add(['text' => 'Calendar', 'route' => 'parent.calendar.index', 'icon' => 'fas fa-fw fa-calendar-alt']);
        $event->menu->add(['text' => 'Timetable', 'route'  => 'parent.timetable.index', 'icon' => 'fas fa-fw fa-table']);
        $event->menu->add(['text' => 'Attendance', 'route'  => 'parent.attendance.index', 'icon' => 'fas fa-fw fa-calendar-check']);
        $event->menu->add(['text' => 'Exams & Reports', 'route'  => 'parent.exams.index', 'icon' => 'fas fa-fw fa-graduation-cap']);
        
        if ($isModuleVisible('ptm')) {
            $event->menu->add(['text' => 'Meetings', 'route'  => 'parent.ptm.index', 'icon' => 'fas fa-fw fa-handshake']);
        }

        // Only show once an admin has published a session AND the active child has a
        // final paper in it — keeps the menu hidden until the feature is actually enabled.
        if ($isModuleVisible('digital_evaluation') && $activeChild && $this->parentHasEvaluatedPapers($activeChild->id)) {
            $event->menu->add(['text' => 'Evaluated Papers', 'route'  => 'parent.osm.index', 'icon' => 'fas fa-fw fa-pen-nib']);
        }
        
        if ($isModuleVisible('online_exam')) {
            $event->menu->add(['text' => 'Online Exams', 'route'  => 'parent.online-exam.index', 'icon' => 'fas fa-fw fa-laptop']);
        }
        
        if ($isModuleVisible('homework')) {
            $event->menu->add(['text' => 'Homework', 'route'  => 'parent.homework.index', 'icon' => 'fas fa-fw fa-edit']);
        }
        
        if ($isModuleVisible('study_center')) {
            $event->menu->add([
                'text' => 'Study Center',
                'icon' => 'fas fa-fw fa-book-reader',
                'submenu' => [
                    ['text' => 'Classwork & Logbook', 'route' => 'parent.study-center.classwork', 'icon' => 'fas fa-fw fa-book-open'],
                    ['text' => 'Syllabus & Materials', 'route'  => 'parent.study-center.index', 'icon' => 'fas fa-fw fa-sitemap'],
                    ['text' => 'Live Classes', 'route'  => 'parent.study-center.live-classes', 'icon' => 'fas fa-fw fa-video'],
                ],
            ]);
        }

        $event->menu->add(['header' => 'FINANCIALS']);
        $event->menu->add(['text' => 'Fee Payments', 'route'  => 'parent.fees.index', 'icon' => 'fas fa-fw fa-money-bill-wave']);
        $event->menu->add(['text' => 'Transactions', 'route'  => 'parent.fees.history', 'icon' => 'fas fa-fw fa-history']);

        $event->menu->add(['header' => 'COMMUNICATIONS']);
        $event->menu->add(['text' => 'Notice Board', 'route'  => 'parent.notices.index', 'icon' => 'fas fa-fw fa-bullhorn']);
        $event->menu->add(['text' => 'SMS', 'route' => 'parent.communication.sms', 'icon' => 'fas fa-fw fa-sms']);
        $event->menu->add(['text' => 'WhatsApp', 'route' => 'parent.communication.whatsapp', 'icon' => 'fab fa-fw fa-whatsapp']);
        $event->menu->add(['text' => 'Email', 'route' => 'parent.communication.email', 'icon' => 'fas fa-fw fa-envelope']);

        $event->menu->add(['header' => 'SERVICES & RESOURCES']);
        
        if ($isModuleVisible('transport')) {
            $event->menu->add(['text' => 'Transport', 'route'  => 'parent.transport.index', 'icon' => 'fas fa-fw fa-bus-alt']);
        }
        
        if ($isModuleVisible('library')) {
            $event->menu->add(['text' => 'Library', 'route'  => 'parent.library.index', 'icon' => 'fas fa-fw fa-book-open']);
        }
        
        if ($isModuleVisible('hostel')) {
            $event->menu->add(['text' => 'Hostel', 'route'  => 'parent.hostel.index', 'icon' => 'fas fa-fw fa-hotel']);
        }
        
        // Health Records
        if ($isModuleVisible('health_records')) {
            $event->menu->add(['text' => 'Health Records', 'route'  => 'parent.health.index', 'icon' => 'fas fa-fw fa-heartbeat']);
        }
        
        $event->menu->add(['text' => 'Documents', 'route'  => 'parent.documents.index', 'icon' => 'fas fa-fw fa-folder']);
        $event->menu->add(['text' => 'Gallery', 'route'  => 'parent.gallery.index', 'icon' => 'fas fa-fw fa-images']);
        $event->menu->add(['text' => 'School Visit', 'route'  => 'parent.visits.index', 'icon' => 'fas fa-fw fa-calendar-check']);

        $event->menu->add(['header' => 'HELP & SUPPORT']);
        
        if ($isModuleVisible('knowledge_base')) {
            // Uncomment if you want to restore it, currently commented out in original
            // $event->menu->add(['text' => 'Knowledge Base', 'route'  => 'parent.knowledge-base.index', 'icon' => 'fas fa-fw fa-book']);
        }
        
        if ($isModuleVisible('ai_assistant')) {
            $event->menu->add(['text' => 'AI Assistant', 'route'  => 'parent.chatbot.index', 'icon' => 'fas fa-fw fa-robot']);
        }
    }

    private function buildSchoolMenu($event, $user): void
    {
        // --- TOPNAV ITEMS ---
        $unreadNotifications = $user->unreadNotifications()->latest()->take(5)->get();
        $notificationCount = $user->unreadNotifications()->count();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->where('school_id', $user->school_id)->count();

        $event->menu->add(['text' => $user->school->name, 'topnav' => true, 'url' => '#;', 'classes' => 'font-weight-bold d-none d-sm-inline-block']);
        $event->menu->add(['search' => true, 'text' => 'Search Students...', 'topnav_right' => true, 'url' => route('school.students.index'), 'method' => 'GET', 'input_name' => 'search', 'can' => 'student.list.view']);

        // "Get the Apps" drawer — download icon in the top navbar (desktop
        // only via CSS). Audience: school_admin sees its own set, every other
        // school user counts as staff (mirrors AppDistribution mapping).
        $appsAudience = $user->user_type === 'school_admin' ? 'school_admin' : 'staff';
        if (\App\Support\AppDistribution::anyAppFor($appsAudience)) {
            $event->menu->add([
                'text'         => 'Get the Apps',
                'url'          => '#get-apps',
                'topnav_right' => true,
                'icon'         => 'fas fa-arrow-alt-circle-down',
                'classes'      => 'pw-apps-navicon',
            ]);
        }

        // Quick Add Dropdown (Topnav)
        $event->menu->add([
            'text'         => '',
            'icon'         => 'fas fa-plus-circle fa-lg',
            'topnav_right' => true,
            'title'        => 'Quick Add Shortcuts',
            'submenu'      => [
                [
                    'text' => 'Add Student',
                    'url'  => route('school.students.create'),
                    'icon' => 'fas fa-fw fa-user-graduate text-success',
                    'can'  => 'student.admission.create',
                ],
                [
                    'text' => 'Add Staff',
                    'url'  => route('school.staff.create'),
                    'icon' => 'fas fa-fw fa-user-tie text-info',
                    'can'  => 'hr.staff.manage',
                ],
                [
                    'text' => 'Add Class',
                    'url'  => route('school.classes.create'),
                    'icon' => 'fas fa-fw fa-chalkboard text-purple',
                    'can'  => 'academics.class.manage',
                ],
                [
                    'text' => 'Add Subject',
                    'url'  => route('school.subjects.create'),
                    'icon' => 'fas fa-fw fa-book-reader text-indigo',
                    'can'  => 'academics.subject.manage',
                ],
                [
                    'text' => 'Create Exam',
                    'url'  => route('school.exams.create'),
                    'icon' => 'fas fa-fw fa-edit text-orange',
                    'can'  => 'exam.setup.manage',
                ],
                [
                    'text' => 'Add Notice',
                    'url'  => route('school.notices.create'),
                    'icon' => 'fas fa-fw fa-bullhorn text-maroon',
                    'can'  => 'communicate.notice.manage',
                ],
                [
                    'text' => 'Add Event',
                    'url'  => route('school.events.create'),
                    'icon' => 'fas fa-fw fa-calendar-day text-teal',
                    'can'  => 'communicate.event.manage',
                ],
                [
                    'text' => 'Add Library Book',
                    'url'  => route('school.library.books.create'),
                    'icon' => 'fas fa-fw fa-book text-warning',
                    'can'  => 'library.manage',
                ],
                [
                    'text' => 'Add Academic Session',
                    'url'  => route('school.academic-sessions.create'),
                    'icon' => 'fas fa-fw fa-calendar-alt text-primary',
                    'can'  => 'academics.session.manage',
                ],
                [
                    'text' => 'Create Template',
                    'url'  => route('school.certificate-templates.create'),
                    'icon' => 'fas fa-fw fa-certificate text-danger',
                    'can'  => 'certificates.template.manage',
                ],
            ],
        ]);

      //  $event->menu->add([
       //     'type'         => 'fullscreen-widget',
      //      'topnav_right' => true,
     //   ]);

        // Unified notification bell — one dropdown that surfaces BOTH actionable
        // leave approvals and system notifications (previously two separate
        // topbar icons, which confused users). Pending-leave visibility is gated
        // by hr.leave.approve; everyone still sees their system notifications.
        $canApproveLeave = $user->can('hr.leave.approve');
        $leaveCount = $canApproveLeave ? $pendingLeaves : 0;

        $notificationSubmenu = [];

        // Actionable items first: pending staff leave requests.
        if ($canApproveLeave && $pendingLeaves > 0) {
            $notificationSubmenu[] = [
                'text'   => 'Pending Leave Requests (' . $pendingLeaves . ')',
                'url'    => route('school.approve-leave.index'),
                'icon'   => 'fas fa-user-clock text-danger',
                'active' => ['school/approve-leave*'],
            ];
        }

        // System notifications (lesson-plan approvals, etc.).
        foreach ($unreadNotifications as $notification) {
            $type = $notification->data['type'] ?? 'default';
            $notificationSubmenu[] = [
                'text' => $notification->data['title'] ?? 'Notification',
                'url'  => $notification->data['download_url'] ?? route('school.notifications.index'),
                'icon' => NotificationType::getIcon($type),
            ];
        }

        if (empty($notificationSubmenu)) {
            $notificationSubmenu[] = [
                'text' => 'No new alerts',
                'url'  => '#',
                'icon' => 'fas fa-info-circle',
            ];
        }

        // Always add "View All" link at the bottom.
        $notificationSubmenu[] = [
            'text'   => 'View All Notifications',
            'url'    => route('school.notifications.index'),
            'icon'   => 'fas fa-list',
            'active' => ['school/notifications*'],
        ];

        $totalBadge = $notificationCount + $leaveCount;

        $event->menu->add([
            'text'         => '',
            'icon'         => 'fas fa-bell',
            'topnav_right' => true,
            // Red when there are actionable leave approvals waiting, else neutral.
            'label'        => $totalBadge > 0 ? $totalBadge : null,
            'label_color'  => $leaveCount > 0 ? 'danger' : 'warning',
            'submenu'      => $notificationSubmenu,
            'title'        => 'Notifications',
        ]);

        // Settings Command Center — plain gear icon, placed AFTER the bell so the
        // topbar reads: Search · Quick Add · Bell · Settings · Apps · Avatar.
        $event->menu->add([
            'text'         => 'Settings Center',
            'url'          => '#settings',
            'topnav_right' => true,
            'icon'         => 'fas fa-cog',
            'classes'      => 'sch-hub-navicon',
            'can'          => 'settings.school.manage',
        ]);

        // Support desk — a direct channel to the platform team. School-admin only;
        // the life-ring icon carries a red badge when the platform has replied.
     //   if ($user->user_type === 'school_admin') {
       //     $supportUnread = (int) \App\Models\SupportTicket::sum('school_unread');
       //     $event->menu->add([
        //        'text'         => 'Support',
        //        'url'          => route('school.support.index'),
        //        'topnav_right' => true,
        //        'icon'         => 'fas fa-life-ring',
        //        'label'        => $supportUnread > 0 ? $supportUnread : null,
       //         'label_color'  => 'danger',
       //         'title'        => 'Contact platform support',
       //         'active'       => ['school/support*'],
      //      ]);
     //   }

        // --- STATIC SIDEBAR ITEMS ---
        $event->menu->add([
            'type' => 'sidebar-menu-search',
            'text' => 'Search Menu...',
        ]);
        
        $event->menu->add('MAIN NAVIGATION');
        $event->menu->add(['text' => 'Dashboard', 'route'  => 'school.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt']);

        // ERP Navigator — the map of every module/screen the selected role can
        // reach. Added statically, next to Dashboard, rather than as a
        // master_menu_items row, so it needs no per-role structure rows and
        // reaches roles that have no curated layout at all.
        //
        // The `can` keeps the entry off the sidebar for anyone without the
        // permission, matching the route's own gate — school_admin only until a
        // school grants it in Roles & Permissions.
        $event->menu->add([
            'text'  => 'ERP Navigator',
            'route' => 'school.explore',
            'icon'  => 'fas fa-fw fa-compass',
            'can'   => 'system.navigator.view',
        ]);

        // Platform Support — sidebar entry mirroring the topbar life-ring, so the
        // channel to the superadmin is reachable even when the topbar is dense.
        if ($user->user_type === 'school_admin') {
            $event->menu->add([
                'text'   => 'Contact Support',
                'route'  => 'school.support.index',
                'icon'   => 'fas fa-fw fa-life-ring',
                'active' => ['school/support*'],
            ]);
        }

        // Staff self-service profile. Keyed on HAVING a staff record rather than
        // on a hardcoded role list — a custom role created from School > Roles
        // is still a staff member and was previously left without this link.
        if ($user->staff || $user->hasAnyRole(['teacher', 'accountant', 'librarian', 'receptionist'])) {
            $event->menu->add(['text' => 'My Profile', 'route'  => 'school.my-profile', 'icon' => 'fas fa-fw fa-user-circle']);
        }

        // Staff Loans & Advances Menu Items
        if ($user->staff) {
            $event->menu->add([
                'text' => 'My Loans & Advances',
                'route' => 'school.loans.index',
                'icon' => 'fas fa-fw fa-hand-holding-usd',
                'active' => ['school/loans', 'school/loans/apply*']
            ]);
        }

        // --- DYNAMIC MENU RENDERED FROM DATABASE ---
        $this->renderRoleMenu($event, $user);



        // --- NEW: Deliverability Report (Quick Access) ---
       // if ($user->hasRole('school_admin')) {
         //   $event->menu->add('COMMUNICATION LOGS');
         //   $event->menu->add([
         //       'text' => 'Deliverability Report',
         //       'route' => 'school.reports.communication.deliverability',
         //       'icon' => 'fas fa-fw fa-envelope-open-text',
         //   ]);
      //  }
    }


    /**
     * Renders the menu by fetching the specific structure for the user's role.
     *
     * The role-driven section is the single heaviest part of the listener
     * (RoleMenuStructure eager-load + grouping + recursion). It depends only on
     * the role's menu structure and the school's module visibility — never on
     * per-request state — so the payload builder (now shared with the dashboard
     * action catalog via RoleMenuPayload) caches the flat "add payload" and we
     * just replay it.
     */
    private function renderRoleMenu($event, $user): void
    {
        foreach (app(\App\Services\RoleMenuPayload::class)->forUser($user) as $entry) {
            $event->menu->add($entry);
        }
    }

}
