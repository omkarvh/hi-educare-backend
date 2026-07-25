@extends('adminlte::page')

@section('title', 'Action Center')

@section('content_header')
<div class="pt-3 pb-2 text-center">
    <h1 class="font-weight-bold text-dark mb-2" style="font-size: 2.5rem;">What would you like to do?</h1>
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="input-group input-group-lg shadow-sm" style="border-radius: 50px; overflow: hidden;">
                <div class="input-group-prepend">
                    <span class="input-group-text border-0 bg-white pl-4"><i class="fas fa-search text-muted"></i></span>
                </div>
                <input type="text" id="actionSearch" class="form-control border-0 pl-2" placeholder="Search for actions like 'Collect Fees', 'Add Student'..." style="height: 60px; font-size: 1.1rem;">
            </div>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    /* Global Cleanliness */
    body { overflow-x: hidden; }
    .content-wrapper { background-color: #f4f6f9; }
    
    /* Module Cards */
    .module-card { 
        border: none; 
        border-radius: 16px; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.03); 
        transition: transform 0.2s; 
        height: 100%;
        background: #fff;
    }
    .module-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.06); }
    .module-card .card-header { 
        background: transparent; 
        border-bottom: 1px solid rgba(0,0,0,0.03); 
        padding: 1.25rem 1.5rem; 
    }
    .module-card .card-title { 
        font-weight: 700; 
        font-size: 1.1rem; 
        color: #444; 
        display: flex; 
        align-items: center; 
    }
    .module-card .card-body { padding: 1.5rem; }
    
    /* Grid Action Items */
    .action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 15px;
    }

    .action-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 15px 10px;
        background: #f8f9fa;
        border-radius: 12px;
        color: #555;
        text-decoration: none !important;
        transition: all 0.2s;
        height: 110px;
        border: 1px solid transparent;
    }
    .action-item:hover {
        background: #fff;
        color: #4e73df;
        box-shadow: 0 5px 15px rgba(78, 115, 223, 0.15);
        transform: translateY(-3px);
        border-color: #e3e6f0;
    }
    .action-item i {
        font-size: 28px;
        margin-bottom: 10px;
        color: #6c757d;
        transition: color 0.2s;
    }
    .action-item:hover i { color: #4e73df; }
    .action-item span {
        font-size: 0.85rem;
        font-weight: 600;
        line-height: 1.3;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }
    
    /* Highlight for search */
    .action-item.dimmed { opacity: 0.2; pointer-events: none; }
    .module-card.hidden { display: none; }

    /* Masonry layout: module cards have very different item counts (the catalog
       mirrors the full role menu), so pack them column-wise instead of leaving
       equal-height rows with big empty holes. */
    .masonry-modules { column-count: 3; column-gap: 1.5rem; }
    @media (max-width: 1199.98px) { .masonry-modules { column-count: 2; } }
    @media (max-width: 767.98px) { .masonry-modules { column-count: 1; } }
    .masonry-modules .module-item {
        display: inline-block;
        width: 100%;
        break-inside: avoid;
        -webkit-column-break-inside: avoid;
        page-break-inside: avoid;
    }

    /* Module Header Colors */
    .icon-box { 
        width: 36px; height: 36px; 
        border-radius: 8px; 
        display: flex; align-items: center; justify-content: center; 
        margin-right: 12px; font-size: 16px;
    }
    .bg-soft-blue { background: #e3f2fd; color: #1e88e5; }
    .bg-soft-green { background: #e8f5e9; color: #43a047; }
    .bg-soft-orange { background: #fff3e0; color: #fb8c00; }
    .bg-soft-red { background: #ffebee; color: #e53935; }
    .bg-soft-purple { background: #f3e5f5; color: #8e24aa; }
    .bg-soft-teal { background: #e0f2f1; color: #00897b; }

</style>
@endpush

@include('school.dashboard._theme_switcher')

@section('content')
    
    <div class="masonry-modules pt-4" id="modulesContainer">
        @foreach($actionTabs as $moduleName => $actions)
            @php
                // Cycle colors
                $colors = ['bg-soft-blue', 'bg-soft-green', 'bg-soft-orange', 'bg-soft-red', 'bg-soft-purple', 'bg-soft-teal'];
                $colorClass = $colors[$loop->index % count($colors)];
                
                $moduleIcons = [
                    'Fees' => 'fas fa-wallet',
                    'Student' => 'fas fa-user-graduate',
                    'Academics' => 'fas fa-university',
                    'Exams' => 'fas fa-file-signature',
                    'Online Exams' => 'fas fa-laptop-code',
                    'Accounts' => 'fas fa-file-invoice',
                    'HR' => 'fas fa-users-cog',
                    'Study Center' => 'fas fa-book-reader',
                    'Other Modules' => 'fas fa-cubes',
                    'System' => 'fas fa-cogs',
                    'Reports' => 'fas fa-chart-pie',
                    'Front Office' => 'fas fa-concierge-bell',
                ];
                $icon = $moduleIcons[$moduleName] ?? 'fas fa-layer-group';
            @endphp
            
            <div class="mb-4 module-item">
                <div class="card module-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <div class="icon-box {{ $colorClass }}"><i class="{{ $icon }}"></i></div>
                            {{ $moduleName }}
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="action-grid">
                            @foreach($actions as $action)
                                <a href="{{ route($action['route']) }}" class="action-item" data-name="{{ strtolower($action['text']) }}">
                                    <i class="{{ $action['icon'] }}"></i>
                                    <span>{{ $action['text'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Setup Wizard Modal (for School Admin incomplete setup) --}}
    @if(Auth::user()->hasRole('school_admin') && !$isSetupComplete)
    <div class="modal fade" id="setup-wizard-modal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg border-0" style="border-radius: 20px;">
                <div class="modal-header bg-primary text-white border-0" style="border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title"><i class="fas fa-rocket mr-2"></i> Setup Checklist</h5>
                </div>
                <div class="modal-body p-4">
                     <p class="text-muted mb-4">Complete these steps to activate your school dashboard fully.</p>
                     <div class="list-group">
                        @foreach($setupStatus as $step => $isComplete)
                            <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $isComplete ? 'bg-light' : '' }}">
                                <span class="{{ $isComplete ? 'text-muted' : 'font-weight-bold text-dark' }}">{{ $loop->iteration }}. {{ $step }}</span>
                                @if($isComplete)
                                    <i class="fas fa-check-circle text-success"></i>
                                @else
                                    <i class="far fa-circle text-danger"></i>
                                @endif
                            </a>
                        @endforeach
                     </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Close</button>
                    <a href="{{ route('school.academic-sessions.index') }}" class="btn btn-primary rounded-pill px-4">Start Setup</a>
                </div>
            </div>
        </div>
    </div>
    @endif

@stop

@section('footer')
    <div class="text-center text-muted text-sm py-4">
        {!! $footerSettings['front_footer_copyright'] ?? 'ProjectWorlds Action OS &copy; ' . date('Y') !!}
    </div>
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // Setup Modal Logic
        @if(Auth::user()->hasRole('school_admin') && !$isSetupComplete)
            $('#setup-wizard-modal').modal('show');
        @endif
        
        // --- SEARCH FUNCTIONALITY ---
        const searchInput = document.getElementById('actionSearch');
        const modules = document.querySelectorAll('.module-item');
        const actionItems = document.querySelectorAll('.action-item');

        searchInput.addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();

            modules.forEach(module => {
                let hasVisibleActions = false;
                const actions = module.querySelectorAll('.action-item');
                
                actions.forEach(action => {
                    const name = action.getAttribute('data-name');
                    if (name.includes(term)) {
                        action.style.display = 'flex';
                        hasVisibleActions = true;
                    } else {
                        action.style.display = 'none';
                    }
                });

                // Restore to the stylesheet display (inline-block for masonry).
                if (hasVisibleActions) {
                    module.style.display = '';
                } else {
                    module.style.display = 'none';
                }
            });
        });
    });
</script>
@endpush
