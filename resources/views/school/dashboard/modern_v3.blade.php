@extends('adminlte::page')

@section('title', 'Action Center V3')

@push('css')
<style>
    /* Glassmorphism & iOS Modern Aesthetic */
    :root {
        --primary-glass: rgba(255, 255, 255, 0.7);
        --secondary-glass: rgba(255, 255, 255, 0.4);
        --glass-border: 1px solid rgba(255, 255, 255, 0.6);
        --blur-amount: 20px;
        --shadow-soft: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
        --radius-lg: 24px;
        --radius-md: 18px;
    }

    body {
        background: #f0f2f5 url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100%" height="100%" viewBox="0 0 800 600"><defs><radialGradient id="a" cx="400" cy="300" r="400" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="%23e0e7ff"/><stop offset="1" stop-color="%23f3f4f6"/></radialGradient></defs><rect width="800" height="600" fill="url(%23a)"/></svg>') no-repeat center center fixed;
        background-size: cover;
        font-family: 'Inter', sans-serif;
        overflow-x: hidden; /* Prevent horizontal scrollbar */
    }

    /* Top Smart Section */
    .smart-header {
        text-align: center;
        margin-bottom: 2rem;
        padding-top: 1rem;
    }
    .smart-header h1 {
        font-weight: 800;
        letter-spacing: -0.5px;
        color: #1f2937;
        margin-bottom: 0.5rem;
    }
    .smart-header p {
        color: #6b7280;
        font-size: 1.1rem;
    }

    /* Grid Layout for Smart Actions */
    .smart-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(145px, 1fr)); /* Increased min-width for fuller look */
        gap: 25px; /* Increased gap */
        margin-bottom: 3rem;
        padding: 0 15px;
    }

    /* Constrain the main container width to prevent infinite stretching on large screens */
    .action-os-container {
        max-width: 1250px;
        margin: 0 auto;
    }


    .app-icon-card {
        background: var(--primary-glass);
        backdrop-filter: blur(var(--blur-amount));
        -webkit-backdrop-filter: blur(var(--blur-amount));
        border-radius: var(--radius-lg);
        border: var(--glass-border);
        box-shadow: var(--shadow-soft);
        padding: 20px 10px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 140px;
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        cursor: pointer;
        text-decoration: none !important;
        position: relative;
        overflow: hidden;
    }

    .app-icon-card:hover {
        transform: translateY(-8px) scale(1.05);
        background: rgba(255, 255, 255, 0.9);
        box-shadow: 0 15px 40px rgba(31, 38, 135, 0.15);
        z-index: 10;
    }

    .app-icon-wrapper {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        font-size: 26px;
        color: white;
        box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        background: linear-gradient(135deg, #667eea, #764ba2); /* Default fallback */
    }

    .app-name {
        font-weight: 700;
        color: #374151;
        font-size: 0.9rem;
        line-height: 1.2;
    }

    /* Smart Badge */
    .smart-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #10b981;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        box-shadow: 0 0 10px #10b981;
    }

    /* Floating Action Button for "More" */
    .fab-container {
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 1000;
        text-align: right;
    }
    
    .fab-btn {
        width: 65px;
        height: 65px;
        border-radius: 50%;
        background: linear-gradient(135deg, #111827 0%, #374151 100%);
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: none;
        cursor: pointer;
    }

    .fab-btn:hover {
        transform: scale(1.1) rotate(90deg);
    }

    .fab-label {
        position: absolute;
        right: 80px;
        top: 18px;
        background: rgba(0,0,0,0.7);
        color: white;
        padding: 4px 12px;
        border-radius: 10px;
        font-size: 0.9rem;
        pointer-events: none;
        opacity: 0;
        transform: translateX(10px);
        transition: all 0.3s;
    }
    .fab-container:hover .fab-label {
        opacity: 1;
        transform: translateX(0);
    }

    /* App Library Modal */
    .app-library-modal .modal-content {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(30px);
        border-radius: 30px;
        border: 1px solid rgba(255,255,255,0.8);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    .app-library-modal .modal-header {
        border-bottom: 1px solid rgba(0,0,0,0.05);
        padding: 1.5rem 2rem;
    }
    .app-library-modal .modal-body {
        padding: 2rem;
        max-height: 70vh;
        overflow-y: auto;
    }
    
    .library-section-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #9ca3af;
        margin-bottom: 1rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 1.5rem;
    }
    .library-section-title:first-child { margin-top: 0; }

    /* Category Grids inside Library */
    .library-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 15px;
    }

    .library-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        color: #4b5563;
        text-decoration: none !important;
        transition: all 0.2s;
        padding: 10px;
        border-radius: 12px;
    }
    .library-item:hover {
        background: rgba(0,0,0,0.03);
        color: #111827;
        transform: scale(1.05);
    }
    .library-item-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-bottom: 8px;
        color: white;
    }
    .library-item-name {
        font-size: 0.85rem;
        font-weight: 600;
        line-height: 1.3;
    }

    /* MOBILE OPTIMIZATION */
    @media (max-width: 768px) {
        /* Force 2 columns on mobile */
        .smart-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 15px !important;
        }

        /* Smaller cards */
        .app-icon-card {
            height: 110px;
            padding: 15px 5px;
        }
        
        .app-icon-wrapper {
            width: 48px;
            height: 48px;
            font-size: 20px;
            margin-bottom: 8px;
        }
        
        .app-name {
            font-size: 0.8rem;
        }

        /* Header Fixes */
        .smart-header h1 {
            font-size: 1.5rem !important; 
        }
        
        /* content header background adjustment */
        .content-header-bg {
            margin: -0.5rem -0.5rem 1rem -0.5rem !important;
            padding-bottom: 2rem !important;
             border-radius: 0 0 20px 20px !important;
        }
        
        /* Search bar compact */
        .input-group-lg > .form-control {
            height: 50px !important;
            font-size: 1rem !important;
        }
        .input-group-text { /* match height */ }
    }

</style>
@endpush

@section('content_header')
<div class="pt-3 pb-2 text-center content-header-bg" style="background: white; margin: -15px -15px 15px -15px; padding-bottom: 3rem !important; border-radius: 0 0 30px 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
    <h1 class="font-weight-bold text-dark mb-2" style="font-size: 2rem;">Welcome, {{ Auth::user()->name }}</h1>
    <div class="row justify-content-center mt-4">
        <div class="col-md-8 col-lg-6">
            <div class="input-group input-group-lg" style="border-radius: 50px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.08); border: 1px solid #eee;">
                <div class="input-group-prepend">
                    <span class="input-group-text border-0 bg-white pl-4"><i class="fas fa-search text-muted"></i></span>
                </div>
                <input type="text" id="globalSearch" class="form-control border-0 pl-2" placeholder="What are you looking for? (e.g. 'Fees')" style="height: 60px; font-size: 1.1rem;">
            </div>
        </div>
    </div>
</div>
@stop

@include('school.dashboard._theme_switcher')

@section('content')

<div class="container-fluid pt-2 action-os-container">

    <!-- Search Results Container (Hidden by default) -->
    <div id="searchResultsContainer" style="display: none;">
        <h5 class="text-muted mb-3 font-weight-bold">Search Results <span id="resultCount" class="badge badge-light ml-2">0</span></h5>
        <div class="smart-grid" id="searchResultsGrid">
            <!-- Results injected here -->
        </div>
        <hr class="my-5">
    </div>

    <!-- Smart Suggestions Grid -->
    <div id="smartSection">
        <h5 class="text-muted mb-3 pl-2 font-weight-bold"><i class="fas fa-history mr-2 text-primary"></i>Frequent Actions</h5>
        <div class="smart-grid" id="smartGrid">
            @if(isset($smartActions) && count($smartActions) > 0)
                @foreach($smartActions as $action)
                    <a href="{{ route($action['route']) }}" class="app-icon-card track-usage" data-route="{{ $action['route'] }}">
                        {{-- Smart Badge for top 3 --}}
                        @if($loop->index < 3) <div class="smart-badge" title="Frequently Used"></div> @endif
                        
                        {{-- Dynamic Color/Icon logic similar to controller --}}
                        @php
                            $colors = [
                                'bg-success' => 'linear-gradient(135deg, #10b981, #059669)',
                                'bg-primary' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
                                'bg-warning' => 'linear-gradient(135deg, #f59e0b, #d97706)',
                                'bg-info'    => 'linear-gradient(135deg, #06b6d4, #0891b2)',
                                'bg-danger'  => 'linear-gradient(135deg, #ef4444, #dc2626)',
                                'bg-purple'  => 'linear-gradient(135deg, #8b5cf6, #7c3aed)',
                                'bg-orange'  => 'linear-gradient(135deg, #f97316, #ea580c)',
                                'bg-secondary' => 'linear-gradient(135deg, #6b7280, #4b5563)',
                                'bg-navy'    => 'linear-gradient(135deg, #1f2937, #111827)',
                                'bg-teal'    => 'linear-gradient(135deg, #14b8a6, #0d9488)',
                                'bg-maroon'  => 'linear-gradient(135deg, #be123c, #9f1239)',
                                'bg-indigo'  => 'linear-gradient(135deg, #6366f1, #4f46e5)',
                                'bg-olive'   => 'linear-gradient(135deg, #84cc16, #65a30d)',
                            ];
                            $bg = $colors[$action['color'] ?? 'bg-primary'] ?? $colors['bg-primary'];
                        @endphp

                        <div class="app-icon-wrapper" style="background: {{ $bg }}">
                            <i class="{{ $action['icon'] }}"></i>
                        </div>
                        <span class="app-name">{{ $action['text'] }}</span>
                    </a>
                @endforeach
            @else
               <div class="col-12 text-center text-muted py-3">
                    <p class="mb-0">Start using apps to populate this section!</p>
                </div>
            @endif
        </div>
    </div>

    <hr class="my-5" style="border-top: 2px dashed #e2e8f0; opacity: 0.5;">

    <!-- ALL APPS SECTION (Continuous Scroll) -->
    <div id="allAppsSection">
        <h5 class="text-muted mb-4 pl-2 font-weight-bold"><i class="fas fa-th mr-2 text-dark"></i>All Applications</h5>
        
        @foreach($actionTabs as $moduleName => $actions)
            @php
                 // Dynamic color for section icons
                 $colors = [
                    'bg-success' => 'linear-gradient(135deg, #10b981, #059669)',
                    'bg-primary' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
                    'bg-warning' => 'linear-gradient(135deg, #f59e0b, #d97706)',
                    'bg-info'    => 'linear-gradient(135deg, #06b6d4, #0891b2)',
                    'bg-danger'  => 'linear-gradient(135deg, #ef4444, #dc2626)',
                    'bg-purple'  => 'linear-gradient(135deg, #8b5cf6, #7c3aed)',
                    'bg-orange'  => 'linear-gradient(135deg, #f97316, #ea580c)',
                    'bg-secondary' => 'linear-gradient(135deg, #6b7280, #4b5563)',
                    'bg-navy'    => 'linear-gradient(135deg, #1f2937, #111827)',
                    'bg-teal'    => 'linear-gradient(135deg, #14b8a6, #0d9488)',
                    'bg-maroon'  => 'linear-gradient(135deg, #be123c, #9f1239)',
                    'bg-indigo'  => 'linear-gradient(135deg, #6366f1, #4f46e5)',
                    'bg-olive'   => 'linear-gradient(135deg, #84cc16, #65a30d)',
                ];
            @endphp
            <div class="mb-5 library-section" data-module="{{ strtolower($moduleName) }}">
                <h6 class="text-uppercase text-secondary font-weight-bold mb-3 ml-2 lib-section-toggle" style="font-size: 0.85rem; letter-spacing: 1px; cursor: pointer; user-select: none;">
                    <i class="fas fa-chevron-down lib-section-chevron mr-1" style="transition: transform .15s ease;"></i>
                    {{ $moduleName }}
                    <span class="badge badge-light ml-1" style="font-size: 0.7rem;">{{ count($actions) }}</span>
                </h6>
                <div class="smart-grid lib-section-grid">
                    @foreach($actions as $action)
                        @php
                             $bg = $colors[$action['color'] ?? 'bg-primary'] ?? $colors['bg-primary'];
                        @endphp
                        {{-- Use same class 'library-item' for search selector hook --}}
                        <a href="{{ route($action['route']) }}" class="app-icon-card library-item track-usage" data-route="{{ $action['route'] }}" data-name="{{ strtolower($action['text']) }}">
                            <div class="app-icon-wrapper library-item-icon" style="background: {{ $bg }}">
                                <i class="{{ $action['icon'] }}"></i>
                            </div>
                            <span class="app-name library-item-name">{{ $action['text'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

</div>

<!-- No Modal, No FAB -->


@stop

@section('footer')
    <div class="text-center text-muted text-sm py-4">
        {!! $footerSettings['front_footer_copyright'] ?? 'ProjectWorlds Action OS &copy; ' . date('Y') !!}
    </div>
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // 1. Feature: Usage Tracking
        // 1. Feature: Usage Tracking
        const trackLinks = document.querySelectorAll('.track-usage');
        trackLinks.forEach(link => {
            link.addEventListener('click', trackUsageFn);
        });

        // 2. Feature: Global Dashboard Search
        const globalSearch = document.getElementById('globalSearch');
        const smartSection = document.getElementById('smartSection');
        const allAppsSection = document.getElementById('allAppsSection');
        const searchResultsContainer = document.getElementById('searchResultsContainer');
        const searchResultsGrid = document.getElementById('searchResultsGrid');
        const resultCountSpan = document.getElementById('resultCount');

        // Helper: Collect available actions logic not strictly needed if we just filter the page, 
        // BUT current search renders into a separate results container.
        // Let's stick to the current "Search Results" view for clarity when typing.
        
        let allActionsDB = [];
        // Scan the now-visible library sections
        document.querySelectorAll('.library-section .library-item').forEach(item => {
            allActionsDB.push({
                name: item.getAttribute('data-name'),
                text: item.querySelector('.library-item-name').innerText,
                route: item.getAttribute('data-route'),
                href: item.href,
                icon: item.querySelector('i').className,
                bg: item.querySelector('.library-item-icon').style.background
            });
        });

        if(globalSearch) {
            globalSearch.addEventListener('keyup', function(e) {
                const term = e.target.value.toLowerCase().trim();
                
                if (term.length > 0) {
                    // Hide main sections
                    smartSection.style.display = 'none';
                    allAppsSection.style.display = 'none';
                    
                    searchResultsContainer.style.display = 'block';
                    
                    // Filter
                    const results = allActionsDB.filter(action => action.name.includes(term));
                    resultCountSpan.innerText = results.length;
                    
                    // Render Results
                    searchResultsGrid.innerHTML = '';
                    if (results.length > 0) {
                        results.forEach(action => {
                            const card = document.createElement('a');
                            card.href = action.href;
                            card.className = 'app-icon-card track-usage';
                            card.setAttribute('data-route', action.route);
                            card.addEventListener('click', trackUsageFn);
                            
                            card.innerHTML = `
                                <div class="app-icon-wrapper" style="background: ${action.bg}">
                                    <i class="${action.icon}"></i>
                                </div>
                                <span class="app-name">${action.text}</span>
                            `;
                            searchResultsGrid.appendChild(card);
                        });
                    } else {
                        searchResultsGrid.innerHTML = '<div class="col-12 text-center text-muted">No apps found matching "' + term + '"</div>';
                    }

                } else {
                    // Show main sections again
                    smartSection.style.display = 'block';
                    allAppsSection.style.display = 'block';
                    searchResultsContainer.style.display = 'none';
                    searchResultsGrid.innerHTML = '';
                }
            });
        }

        // Reusable tracking function
        function trackUsageFn(e) {
            const route = this.getAttribute('data-route');
            fetch('{{ route("school.dashboard.log-action") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ route_name: route })
            }).catch(err => {});
        }

        // 2b. Feature: App Library Search (Modal)
        const librarySearch = document.getElementById('librarySearch');
        if (librarySearch) {
             const sections = document.querySelectorAll('.library-section');
             librarySearch.addEventListener('keyup', function(e) {
                const term = e.target.value.toLowerCase();
                sections.forEach(section => {
                    let hasVisibleItems = false;
                    const items = section.querySelectorAll('.library-item');
                    items.forEach(item => {
                        const name = item.getAttribute('data-name');
                        if(name.includes(term)) { item.style.display = 'flex'; hasVisibleItems = true; } 
                        else { item.style.display = 'none'; }
                    });
                    section.style.display = hasVisibleItems ? 'block' : 'none';
                });
            });
        }

        // 3. Feature: Collapsible library sections — the catalog now mirrors the
        // full role menu, so sections are collapsible (state kept per browser).
        const collapsedKey = 'pwV3CollapsedSections';
        let collapsedSections = [];
        try { collapsedSections = JSON.parse(localStorage.getItem(collapsedKey)) || []; } catch (err) {}

        document.querySelectorAll('.library-section').forEach(section => {
            const toggle = section.querySelector('.lib-section-toggle');
            const grid = section.querySelector('.lib-section-grid');
            const chevron = section.querySelector('.lib-section-chevron');
            if (!toggle || !grid) return;
            const key = section.getAttribute('data-module');

            const applyCollapsed = (isCollapsed) => {
                grid.style.display = isCollapsed ? 'none' : '';
                if (chevron) chevron.style.transform = isCollapsed ? 'rotate(-90deg)' : '';
            };
            applyCollapsed(collapsedSections.includes(key));

            toggle.addEventListener('click', () => {
                const idx = collapsedSections.indexOf(key);
                const nowCollapsed = idx === -1;
                if (nowCollapsed) collapsedSections.push(key); else collapsedSections.splice(idx, 1);
                try { localStorage.setItem(collapsedKey, JSON.stringify(collapsedSections)); } catch (err) {}
                applyCollapsed(nowCollapsed);
            });
        });

    });
</script>
@endpush
