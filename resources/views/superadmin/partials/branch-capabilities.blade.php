{{-- "What you can do here" band for the Group Admin dashboard (.pw-cw skin).
     Every tile links to a route a Group Admin can actually reach — anything
     behind 'root_admin' middleware is deliberately absent, so this never
     advertises a dead end. --}}
@php
    $__caps = [
        [
            'icon'  => 'fas fa-chart-line',
            'grad'  => 'grad-sky',
            'title' => 'Branch Analytics',
            'desc'  => 'Enrolment, fees and activity trends for any one branch.',
            'route' => 'superadmin.schools.index',
        ],
        [
            'icon'  => 'fas fa-sign-in-alt',
            'grad'  => 'grad-violet',
            'title' => 'Work Inside a Branch',
            'desc'  => 'Sign in to a branch and run it exactly as its admin would.',
            'route' => 'superadmin.schools.index',
        ],
        [
            'icon'  => 'fas fa-hand-holding-usd',
            'grad'  => 'grad-emerald',
            'title' => 'Fee Collections',
            'desc'  => 'Every receipt across your branches, by mode and date.',
            'route' => 'superadmin.reports.fees',
        ],
        [
            'icon'  => 'fas fa-calendar-check',
            'grad'  => 'grad-amber',
            'title' => 'Attendance Trends',
            'desc'  => 'Daily student and staff presence, branch by branch.',
            'route' => 'superadmin.reports.attendance',
        ],
        [
            'icon'  => 'fas fa-medal',
            'grad'  => 'grad-rose',
            'title' => 'Engagement Audit',
            'desc'  => 'Which branches actually use exams, homework and notices.',
            'route' => 'superadmin.reports.engagement',
        ],
        [
            'icon'  => 'fas fa-envelope-open-text',
            'grad'  => 'grad-teal',
            'title' => 'Communications',
            'desc'  => 'SMS, WhatsApp and email volume sent from your branches.',
            'route' => 'superadmin.reports.communications',
        ],
        [
            'icon'  => 'fas fa-file-contract',
            'grad'  => 'grad-pink',
            'title' => 'Certificates & ID Cards',
            'desc'  => 'Design and print templates your branches can reuse.',
            'route' => 'superadmin.templates.index',
        ],
        [
            'icon'  => 'fas fa-credit-card',
            'grad'  => 'grad-copper',
            'title' => 'Subscriptions',
            'desc'  => 'Plan, renewal dates and invoice history per branch.',
            'route' => 'superadmin.orders.index',
        ],
    ];

    // Defensive: never render a tile whose route was removed or renamed.
    $__caps = array_filter($__caps, fn ($c) => \Illuminate\Support\Facades\Route::has($c['route']));
@endphp

@if(!empty($__caps))
<div class="pwcw-card anim d7">
    <div class="card-hd">
        <div>
            <div class="card-sub" style="text-transform:uppercase;letter-spacing:0.8px;font-weight:700;">Your toolkit</div>
            <div class="pwcw-card-title" style="margin-top:2px;">Everything you can run across your {{ $totalBranches > 1 ? 'branches' : 'branch' }}</div>
            <div class="card-sub">
                @if($totalBranches > 1)
                    One login covers all {{ $totalBranches }} branches — compare them here, then drop into any one of them to do the work.
                @else
                    Review your branch here, then drop into it to do the work.
                @endif
            </div>
        </div>
        <i class="fas fa-sitemap" style="font-size:26px;color:var(--text-muted);"></i>
    </div>
    <div class="card-bd">
        <div class="pwsa-cap-grid">
            @foreach($__caps as $cap)
                <a href="{{ route($cap['route']) }}" class="pwsa-cap-tile">
                    <span class="pwsa-cap-icon" style="background:var(--{{ $cap['grad'] }});"><i class="{{ $cap['icon'] }}"></i></span>
                    <span>
                        <span class="pwsa-cap-title" style="display:block;">{{ $cap['title'] }}</span>
                        <span class="pwsa-cap-desc" style="display:block;">{{ $cap['desc'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endif
