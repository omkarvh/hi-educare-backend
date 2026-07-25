@extends('adminlte::page')

@section('title', 'Action Center')

@section('content_header')
<div class="pt-3 pb-2 text-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: -15px -15px 15px -15px; padding-bottom: 3rem !important; border-radius: 0 0 30px 30px;">
    <h1 class="font-weight-bold text-white mb-2" style="font-size: 2.5rem; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">What would you like to do?</h1>
    <div class="row justify-content-center mt-4">
        <div class="col-md-8 col-lg-6">
            <div class="input-group input-group-lg shadow-lg" style="border-radius: 50px; overflow: hidden; border: 4px solid rgba(255,255,255,0.2);">
                <div class="input-group-prepend">
                    <span class="input-group-text border-0 bg-white pl-4"><i class="fas fa-search text-primary"></i></span>
                </div>
                <input type="text" id="actionSearch" class="form-control border-0 pl-2" placeholder="Search... (e.g. 'Fees')" style="height: 60px; font-size: 1.1rem; color: #495057;">
            </div>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    /* Global Cleanliness */
    body { overflow-x: hidden; }
    .content-wrapper { background-color: #f0f2f5; }
    
    /* Module Cards */
    .module-card { 
        border: none; 
        border-radius: 20px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
        transition: transform 0.2s; 
        height: 100%;
        background: #fff;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.02);
    }
    .module-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }
    
    .module-card .card-header { 
        background: transparent; 
        border-bottom: none; 
        padding: 1.25rem 1.5rem; 
        position: relative;
    }
    /* Add a subtle decorative circle to header */
    .module-card .card-header::before {
        content: ''; position: absolute; top: -10px; right: -10px; width: 60px; height: 60px; 
        background: currentColor; opacity: 0.05; border-radius: 50%;
    }

    .module-card .card-title { 
        font-weight: 800; 
        font-size: 1.2rem; 
        display: flex; 
        align-items: center; 
    }
    .module-card .card-body { padding: 0.5rem 1rem 1.5rem 1rem; }
    
    /* Grid Action Items - COLORFUL VERSION */
    .action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 12px;
    }

    .action-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 15px 10px;
        background: var(--bg-soft);
        border-radius: 16px;
        color: var(--color-dark);
        text-decoration: none !important;
        transition: all 0.2s;
        height: 110px;
        position: relative;
        overflow: hidden;
    }
    
    /* Specific Color Themes per Item (applied via style attribute) */
    .action-item:hover {
        background: var(--bg-solid);
        color: #fff !important;
        box-shadow: 0 8px 15px var(--shadow-color);
        transform: translateY(-3px) scale(1.02);
    }
    .action-item i {
        font-size: 28px;
        margin-bottom: 10px;
        color: var(--color-main);
        transition: color 0.2s;
    }
    .action-item:hover i { color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.2); }
    
    .action-item span {
        font-size: 0.8rem;
        font-weight: 700;
        line-height: 1.3;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    /* Module Header Colors */
    .icon-box { 
        width: 42px; height: 42px; 
        border-radius: 12px; 
        display: flex; align-items: center; justify-content: center; 
        margin-right: 15px; font-size: 18px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        color: #fff;
    }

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

    /* CSS Variable Definitions for Themes */
    .theme-blue { --bg-soft: #e3f2fd; --bg-solid: linear-gradient(135deg, #2196f3, #1976d2); --color-main: #1976d2; --color-dark: #0d47a1; --shadow-color: rgba(33, 150, 243, 0.4); }
    .theme-green { --bg-soft: #e8f5e9; --bg-solid: linear-gradient(135deg, #4caf50, #388e3c); --color-main: #388e3c; --color-dark: #1b5e20; --shadow-color: rgba(76, 175, 80, 0.4); }
    .theme-orange { --bg-soft: #fff3e0; --bg-solid: linear-gradient(135deg, #ff9800, #f57c00); --color-main: #f57c00; --color-dark: #e65100; --shadow-color: rgba(255, 152, 0, 0.4); }
    .theme-purple { --bg-soft: #f3e5f5; --bg-solid: linear-gradient(135deg, #9c27b0, #7b1fa2); --color-main: #7b1fa2; --color-dark: #4a148c; --shadow-color: rgba(156, 39, 176, 0.4); }
    .theme-red { --bg-soft: #ffebee; --bg-solid: linear-gradient(135deg, #f44336, #d32f2f); --color-main: #d32f2f; --color-dark: #b71c1c; --shadow-color: rgba(244, 67, 54, 0.4); }
    .theme-teal { --bg-soft: #e0f2f1; --bg-solid: linear-gradient(135deg, #009688, #00796b); --color-main: #00796b; --color-dark: #004d40; --shadow-color: rgba(0, 150, 136, 0.4); }

</style>
@endpush

@include('school.dashboard._theme_switcher')

@section('content')
    
    <div class="masonry-modules pt-2 px-2" id="modulesContainer">
        @foreach($actionTabs as $moduleName => $actions)
            @php
                // Cycle themes
                $themes = ['theme-blue', 'theme-green', 'theme-orange', 'theme-purple', 'theme-red', 'theme-teal'];
                $themeClass = $themes[$loop->index % count($themes)];
                
                // Color Mapping for creating the header icon background
                $headerGradient = match($loop->index % 6) {
                    0 => 'linear-gradient(135deg, #2196f3, #1976d2)',
                    1 => 'linear-gradient(135deg, #4caf50, #388e3c)',
                    2 => 'linear-gradient(135deg, #ff9800, #f57c00)',
                    3 => 'linear-gradient(135deg, #9c27b0, #7b1fa2)',
                    4 => 'linear-gradient(135deg, #f44336, #d32f2f)',
                    5 => 'linear-gradient(135deg, #009688, #00796b)',
                };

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
                <div class="card module-card {{ $themeClass }}">
                    <div class="card-header">
                        <h3 class="card-title">
                            <div class="icon-box" style="background: {{ $headerGradient }};"><i class="{{ $icon }}"></i></div>
                            <span style="color: var(--color-dark);">{{ $moduleName }}</span>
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
                <div class="modal-header bg-gradient-primary text-white border-0" style="border-radius: 20px 20px 0 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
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
