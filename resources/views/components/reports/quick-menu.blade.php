@php
    $groupColors = [
        'Attendance'         => ['bg' => '#e8f5e9', 'border' => '#43a047', 'icon' => 'fas fa-user-check',      'badge' => '#43a047'],
        'Fee Collection'     => ['bg' => '#fff3e0', 'border' => '#ef6c00', 'icon' => 'fas fa-rupee-sign',       'badge' => '#ef6c00'],
        'Dues & Statements'  => ['bg' => '#efebe9', 'border' => '#6d4c41', 'icon' => 'fas fa-file-invoice-dollar', 'badge' => '#6d4c41'],
        'Financial Analysis' => ['bg' => '#e3f2fd', 'border' => '#1565c0', 'icon' => 'fas fa-chart-pie',        'badge' => '#1565c0'],
        'Academics'          => ['bg' => '#f3e5f5', 'border' => '#8e24aa', 'icon' => 'fas fa-graduation-cap',   'badge' => '#8e24aa'],
        'Student Info'       => ['bg' => '#e0f7fa', 'border' => '#00838f', 'icon' => 'fas fa-users',            'badge' => '#00838f'],
        'HR'                 => ['bg' => '#fce4ec', 'border' => '#c62828', 'icon' => 'fas fa-id-badge',          'badge' => '#c62828'],
        'Module Reports'     => ['bg' => '#ede7f6', 'border' => '#5e35b1', 'icon' => 'fas fa-puzzle-piece',     'badge' => '#5e35b1'],
        'System Logs'        => ['bg' => '#eceff1', 'border' => '#37474f', 'icon' => 'fas fa-terminal',          'badge' => '#37474f'],
    ];
@endphp

<style>
    /* Masonry: cards pack by column with no row-height stretching, so uneven
       card sizes (e.g. a long Fee Collection list) never leave empty gaps. */
    .rql-grid {
        column-count: 4;
        column-gap: 14px;
    }
    @media (max-width: 1200px) { .rql-grid { column-count: 3; } }
    @media (max-width: 992px)  { .rql-grid { column-count: 2; } }
    @media (max-width: 576px)  { .rql-grid { column-count: 1; } }

    .rql-group {
        border-radius: 8px;
        padding: 10px 12px;
        border-left: 4px solid;
        break-inside: avoid;
        -webkit-column-break-inside: avoid;
        page-break-inside: avoid;
        display: inline-block;
        width: 100%;
        vertical-align: top;
        margin-bottom: 14px;
    }
    .rql-group-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }
    .rql-group-header .rql-icon {
        width: 26px; height: 26px;
        border-radius: 6px;
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 11px; flex-shrink: 0;
    }
    .rql-group-header h6 {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.6px;
        margin: 0;
        color: #333;
    }
    .rql-group-header .rql-count {
        margin-left: auto;
        font-size: 10px;
        background: rgba(0,0,0,0.06);
        padding: 2px 7px;
        border-radius: 10px;
        color: #777;
        font-weight: 600;
    }
    .rql-group ul { list-style: none; padding: 0; margin: 0; }
    .rql-group li { margin-bottom: 2px; }
    .rql-group li:last-child { margin-bottom: 0; }
    .rql-group li a {
        display: flex; align-items: center; gap: 8px;
        padding: 5px 8px; border-radius: 5px;
        color: #444; text-decoration: none; font-size: 12.5px;
        transition: all 0.15s ease; font-weight: 500;
    }
    .rql-group li a:hover {
        background: rgba(0,0,0,0.06);
        color: #111;
        transform: translateX(2px);
    }
    .rql-group li a.active {
        background: #007bff; color: #fff; font-weight: 600;
        box-shadow: 0 2px 6px rgba(0,123,255,0.25);
    }
    .rql-group li a .rql-dot {
        width: 7px; height: 7px; border-radius: 50%;
        flex-shrink: 0; opacity: 0.7;
    }
    .rql-group li a.active .rql-dot { background: #fff !important; opacity: 1; }
    .rql-group li a i.fa-fw { font-size: 11px; opacity: 0.6; width: 16px; text-align: center; }
    .rql-group li a.active i.fa-fw { opacity: 1; color: #fff; }
</style>

@if(!empty($reportTabs))
<div class="card card-outline card-primary mb-4 collapsed-card shadow-sm">
    <div class="card-header py-2" style="cursor: pointer; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);" id="quick-report-toggle">
        <h3 class="card-title text-white font-weight-bold" style="font-size: 14px;">
            <i class="fas fa-th mr-2"></i> Quick Report Links
            <span class="badge badge-light ml-2" style="font-size: 10px; opacity: 0.9;">{{ array_sum(array_map('count', $reportTabs)) }} Reports</span>
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool text-white" data-card-widget="collapse">
                <i class="fas fa-plus" id="quick-report-icon"></i>
            </button>
        </div>
    </div>
    <div class="card-body py-3 px-3" id="quick-report-body" style="display: none;">
        <div class="rql-grid">
            @foreach($reportTabs as $groupName => $reports)
                @php $gc = $groupColors[$groupName] ?? ['bg' => '#f5f5f5', 'border' => '#999', 'icon' => 'fas fa-file', 'badge' => '#999']; @endphp
                <div class="rql-group" style="background: {{ $gc['bg'] }}; border-left-color: {{ $gc['border'] }};">
                    <div class="rql-group-header">
                        <span class="rql-icon" style="background: {{ $gc['badge'] }};"><i class="{{ $gc['icon'] }}"></i></span>
                        <h6>{{ $groupName }}</h6>
                        <span class="rql-count">{{ count($reports) }}</span>
                    </div>
                    <ul>
                        @foreach($reports as $report)
                            <li>
                                <a href="{{ route($report['route']) }}" class="{{ request()->routeIs($report['route']) ? 'active' : '' }}">
                                    <i class="{{ $report['icon'] }} fa-fw"></i>
                                    <span>{{ $report['text'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var card = document.querySelector('#quick-report-toggle').closest('.card');
    var stored = localStorage.getItem('quick_report_collapsed');
    if (stored === 'open') {
        card.classList.remove('collapsed-card');
        var body = card.querySelector('.card-body');
        if (body) body.style.display = '';
        var icon = card.querySelector('#quick-report-icon');
        if (icon) { icon.classList.remove('fa-plus'); icon.classList.add('fa-minus'); }
    }
    card.addEventListener('expanded.lte.cardwidget', function() { localStorage.setItem('quick_report_collapsed', 'open'); });
    card.addEventListener('collapsed.lte.cardwidget', function() { localStorage.setItem('quick_report_collapsed', 'closed'); });
});
</script>
@endif