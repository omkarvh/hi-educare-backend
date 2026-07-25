<?php

namespace App\Http\Controllers\School\Dashboard;

use App\Http\Controllers\School\DashboardController;
use App\Services\Dashboard\ExecutiveCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Dedicated controller for the extended "Executive Pro X" dashboard theme.
 *
 * Reuses the base DashboardController's role prep / quick actions (via
 * assembleDashboardData) for an instant first paint, then layers on a grid of
 * rich per-module "Module Intelligence" cards grouped into labeled sections.
 * Each card's heavy stats are NOT computed here — the view lazy-loads a
 * server-rendered rich partial through moduleStats(), so the shell stays fast.
 */
class ExecutiveDashboardController extends DashboardController
{
    /** Section order + labels for the Module Intelligence grid. */
    private const SECTIONS = [
        'core'        => 'Core Modules',
        'operations'  => 'Operations & Support',
        'engagement'  => 'Engagement & Academics',
    ];

    /**
     * Render the Executive Pro X dashboard shell.
     */
    public function index()
    {
        $user = Auth::user();
        $school = $user->school;

        if (!$school) {
            return redirect()->route('login')->with('error', 'No school associated with your account.');
        }

        // Reuse the shared role-based payload (KPI strip, quick actions, widgets).
        $viewData = $this->assembleDashboardData($user, $school);

        // Filter the registry by module-enabled + permission.
        $cards = [];
        foreach ($this->moduleRegistry() as $key => $card) {
            if (!$school->isModuleEnabled($card['module_key'])) {
                continue;
            }
            if (!empty($card['permission']) && !$user->can($card['permission'])) {
                continue;
            }
            $cards[$key] = $card;
        }

        // Apply the user's saved personalization (hidden + order).
        $layout = is_array($user->dashboard_layout) ? $user->dashboard_layout : [];
        $hidden = array_values(array_filter(
            is_array($layout['hidden'] ?? null) ? $layout['hidden'] : [],
            fn($k) => isset($cards[$k])
        ));
        // ---------------------------------------------------------
        // UNIVERSAL GRID: Merge modules and widgets
        // ---------------------------------------------------------
        if (isset($layout['unified_order'])) {
            $unifiedOrder = $layout['unified_order'];
            $unifiedHidden = $layout['unified_hidden'] ?? [];
        } else {
            $unifiedOrder = array_merge(
                is_array($layout['order'] ?? null) ? $layout['order'] : [],
                is_array($layout['widget_order'] ?? null) ? $layout['widget_order'] : []
            );
            $unifiedHidden = array_merge(
                is_array($layout['hidden'] ?? null) ? $layout['hidden'] : [],
                is_array($layout['widget_hidden'] ?? null) ? $layout['widget_hidden'] : []
            );

            // Apply role-based defaults if no layout is configured
            if (empty($unifiedOrder)) {
                if ($user->hasRole('school_admin')) {
                    $unifiedOrder = ["fees", "student_info", "attendance", "hr", "financial_trend", "ai_insights", "attendance_chart", "live_feed", "birthdays", "notices", "events", "snapshot", "quick_actions", "academics", "exams", "front_office", "asset_management", "accounts", "fee_summary", "inventory", "ptm", "lesson_plan", "digital_evaluation", "study_center", "hostel", "cbc"];
                    $unifiedHidden = [];
                } elseif ($user->hasRole('teacher')) {
                    $unifiedOrder = ["attendance", "academics", "exams", "ptm", "digital_evaluation", "lesson_plan", "study_center", "notice_board", "live_feed", "quick_actions", "staff_profile", "events", "notices", "timetable"];
                    $unifiedHidden = [];
                } elseif ($user->hasRole('accountant')) {
                    $unifiedOrder = ["financial_trend", "ai_insights", "accounts", "notices", "fees", "snapshot", "quick_actions", "live_feed", "attendance_chart", "events", "fee_summary", "staff_profile"];
                    $unifiedHidden = ["events", "fee_summary", "staff_profile"];
                }
            }
        }

        $viewData['unifiedOrder'] = $unifiedOrder;
        $viewData['unifiedHidden'] = $unifiedHidden;
        $viewData['cards'] = $cards;

        return view('school.dashboard.executive_pro_x', $viewData);
    }

    /**
     * AJAX endpoint: return the rendered rich HTML for a single module card.
     *
     * Re-validates the module key against the registry and re-checks the
     * permission + module-enabled status server-side so this never leaks data
     * a user could not otherwise see. The computed payload is cached briefly.
     */
    public function moduleStats(Request $request)
    {
        $user = Auth::user();
        $school = $user->school;
        $registry = $this->moduleRegistry();

        $request->validate(['module' => ['required', 'string']]);
        $key = $request->input('module');

        if (!$school || !isset($registry[$key])) {
            return response()->json(['error' => 'Unknown module.'], 404);
        }

        $card = $registry[$key];

        if (!$school->isModuleEnabled($card['module_key'])
            || (!empty($card['permission']) && !$user->can($card['permission']))) {
            return response()->json(['error' => 'Forbidden.'], 403);
        }

        try {
            // The card payload depends on the effective academic session, so the
            // session must be part of the key — otherwise pinning 2025-26 serves
            // the live year's cached card for the next five minutes (and back).
            $sessionKey = \App\Support\AcademicContext::effectiveId() ?? 'none';

            $payload = Cache::remember(
                "epx_card_{$school->id}_user_{$user->id}_s{$sessionKey}_{$key}",
                now()->addMinutes(5),
                fn() => app(ExecutiveCardService::class)->build($key)
            );

            $partial = ($card['render'] ?? 'generic') === 'bespoke'
                ? "school.dashboard._partials.cards.{$card['partial']}"
                : 'school.dashboard._partials.cards._generic';

            $html = view($partial, ['d' => $payload])->render();

            return response()->json(['module' => $key, 'html' => $html]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Dashboard Module Render Error [{$key}]: " . $e->getMessage());
            return response()->json(['error' => 'Failed to load module data. Please try again later.'], 500);
        }
    }

    /**
     * Persist the current user's dashboard personalization (hidden + order).
     */
    public function savePreferences(Request $request)
    {
        $request->validate([
            'unified_hidden'   => ['nullable', 'array'],
            'unified_hidden.*' => ['string', 'max:50'],
            'unified_order'    => ['nullable', 'array'],
            'unified_order.*'  => ['string', 'max:50'],
        ]);

        $validKeys = array_keys($this->moduleRegistry());
        $validWidgets = ['snapshot', 'fee_summary', 'live_feed', 'financial_trend', 'attendance_chart', 'quick_actions', 'staff_profile', 'timetable', 'events', 'birthdays', 'notices', 'notice_board', 'ai_insights'];
        $allValid = array_merge($validKeys, $validWidgets);

        $unifiedHidden = array_values(array_intersect($request->input('unified_hidden', []), $allValid));
        $unifiedOrder  = array_values(array_intersect($request->input('unified_order', []), $allValid));

        try {
            $user = Auth::user();
            $user->dashboard_layout = [
                'unified_hidden' => $unifiedHidden,
                'unified_order'  => $unifiedOrder,
            ];
            $user->save();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Dashboard Layout Save Error: " . $e->getMessage());
            return response()->json(['error' => 'Could not save dashboard layout.'], 500);
        }
    }

    /**
     * The module-card registry. One row per module that has a dedicated
     * analytics dashboard.
     *  - module_key   : config/modules.php key for the enabled check
     *  - permission   : gates visibility (and the lazy endpoint server-side)
     *  - section      : which grouped row the card belongs to
     *  - render       : 'bespoke' (own partial) or 'generic' (uniform partial)
     *  - partial      : bespoke partial name under _partials/cards/
     *  - actions_group: optional buildQuickActions() group for the footer links
     *
     * @return array<string, array>
     */
    protected function moduleRegistry(): array
    {
        return [
            // --- CORE -----------------------------------------------------
            'student_info' => [
                'module_key' => 'student_info', 'label' => 'Student Information', 'icon' => 'fas fa-user-graduate',
                'accent' => 'navy', 'route' => 'school.student-dashboard.index', 'permission' => 'student.dashboard.view',
                'section' => 'core', 'render' => 'bespoke', 'partial' => 'student', 'actions_group' => 'Student',
            ],
            'attendance' => [
                'module_key' => 'student_info', 'label' => 'Attendance', 'icon' => 'fas fa-clipboard-check',
                'accent' => 'cyan', 'route' => 'school.student-attendance.index', 'permission' => 'student.attendance.manage',
                'section' => 'core', 'render' => 'bespoke', 'partial' => 'attendance',
            ],
            'fees' => [
                'module_key' => 'fees', 'label' => 'Fees & Finance', 'icon' => 'fas fa-hand-holding-usd',
                'accent' => 'rose', 'route' => 'school.fees-dashboard.index', 'permission' => 'fees.dashboard.view',
                'section' => 'core', 'render' => 'bespoke', 'partial' => 'fees', 'actions_group' => 'Fees',
            ],
            'hr' => [
                'module_key' => 'hr', 'label' => 'Human Resource', 'icon' => 'fas fa-users-cog',
                'accent' => 'teal', 'route' => 'school.hr-dashboard.index', 'permission' => 'hr.dashboard.view',
                'section' => 'core', 'render' => 'bespoke', 'partial' => 'hr', 'actions_group' => 'HR',
            ],

            // --- OPERATIONS & SUPPORT ------------------------------------
            'academics' => [
                'module_key' => 'academics', 'label' => 'Academics', 'icon' => 'fas fa-book',
                'accent' => 'purple', 'route' => 'school.academics.dashboard', 'permission' => 'academics.dashboard.view',
                'section' => 'operations', 'render' => 'bespoke', 'partial' => 'academics', 'actions_group' => 'Academics',
            ],
            'exams' => [
                'module_key' => 'exams', 'label' => 'Examinations', 'icon' => 'fas fa-graduation-cap',
                'accent' => 'maroon', 'route' => 'school.exams-dashboard.index', 'permission' => 'exam.dashboard.view',
                'section' => 'operations', 'render' => 'bespoke', 'partial' => 'examinations', 'actions_group' => 'Exams',
            ],
            'front_office' => [
                'module_key' => 'front_office', 'label' => 'Admissions', 'icon' => 'fas fa-building',
                'accent' => 'navy', 'route' => 'school.front-office.dashboard', 'permission' => 'frontoffice.dashboard.view',
                'section' => 'operations', 'render' => 'bespoke', 'partial' => 'admissions', 'actions_group' => 'Front Office',
            ],
            'asset_management' => [
                'module_key' => 'asset_management', 'label' => 'Asset Management', 'icon' => 'fas fa-cubes',
                'accent' => 'tan', 'route' => 'school.assets.dashboard', 'permission' => 'asset.dashboard.view',
                'section' => 'operations', 'render' => 'bespoke', 'partial' => 'assets',
            ],
            'accounts' => [
                'module_key' => 'accounts', 'label' => 'Accounts', 'icon' => 'fas fa-file-invoice-dollar',
                'accent' => 'cyan', 'route' => 'school.accounting.dashboard', 'permission' => 'accounting.dashboard.view',
                'section' => 'operations', 'render' => 'generic', 'actions_group' => 'Accounts',
            ],
            'inventory' => [
                'module_key' => 'inventory', 'label' => 'Inventory', 'icon' => 'fas fa-boxes',
                'accent' => 'amber', 'route' => 'school.inventory.dashboard', 'permission' => 'inventory.dashboard.view',
                'section' => 'operations', 'render' => 'generic',
            ],

            // --- ENGAGEMENT & ACADEMICS ----------------------------------
            'ptm' => [
                'module_key' => 'ptm', 'label' => 'Parent Meetings', 'icon' => 'fas fa-handshake',
                'accent' => 'teal', 'route' => 'school.ptm.dashboard', 'permission' => 'ptm.dashboard.view',
                'section' => 'engagement', 'render' => 'generic',
            ],
            'digital_evaluation' => [
                'module_key' => 'digital_evaluation', 'label' => 'Digital Evaluation', 'icon' => 'fas fa-pen-nib',
                'accent' => 'purple', 'route' => 'school.osm.dashboard', 'permission' => 'osm.dashboard.view',
                'section' => 'engagement', 'render' => 'generic',
            ],
            'lesson_plan' => [
                'module_key' => 'lesson_plan', 'label' => 'Lesson Planner', 'icon' => 'fas fa-clipboard-list',
                'accent' => 'rose', 'route' => 'school.lesson-plans.dashboard', 'permission' => 'lesson_plan.dashboard.view',
                'section' => 'engagement', 'render' => 'generic',
            ],
            'study_center' => [
                'module_key' => 'study_center', 'label' => 'Study Center', 'icon' => 'fas fa-laptop-code',
                'accent' => 'cyan', 'route' => 'school.study-center.dashboard', 'permission' => 'study.syllabus.manage',
                'section' => 'engagement', 'render' => 'generic', 'actions_group' => 'Study Center',
            ],
            'hostel' => [
                'module_key' => 'hostel', 'label' => 'Hostel', 'icon' => 'fas fa-hotel',
                'accent' => 'maroon', 'route' => 'school.hostel.dashboard', 'permission' => 'hostel.manage',
                'section' => 'engagement', 'render' => 'generic',
            ],
            'cbc' => [
                'module_key' => 'cbc', 'label' => 'CBC Academics', 'icon' => 'fas fa-cubes',
                'accent' => 'amber', 'route' => 'school.cbc.dashboard', 'permission' => 'cbc.strand.manage',
                'section' => 'engagement', 'render' => 'generic',
            ],
        ];
    }
}
