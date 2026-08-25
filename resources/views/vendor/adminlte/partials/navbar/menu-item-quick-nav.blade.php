{{-- ================================================================
     QUICK NAV MEGA MENU — Dense Multi-Column Module List
     (Self-contained with inline styles to bypass browser cache)
     ================================================================ --}}
@php
    $__sidebarItems = $adminlte->menu('sidebar') ?? [];
    $__sections = [];
    $__currentHeader = 'General';

    foreach ($__sidebarItems as $item) {
        // Skip non-nav items
        if (isset($item['type']) && in_array($item['type'], ['sidebar-menu-search', 'fullscreen-widget', 'darkmode-widget'])) continue;
        if (!empty($item['topnav']) || !empty($item['topnav_right'])) continue;
        
        // Handle String Headers (e.g. "MAIN NAVIGATION", "ACADEMICS")
        if (is_string($item)) {
            $__currentHeader = $item;
            continue;
        }
        if (isset($item['header'])) {
            $__currentHeader = $item['header'];
            continue;
        }
        
        // Handle Items with Submenus (Treat them as their own distinct module block)
        if (!empty($item['submenu'])) {
            $moduleName = $item['text'];
            if (!isset($__sections[$moduleName])) {
                $__sections[$moduleName] = [
                    'icon' => $item['icon'] ?? 'fas fa-folder',
                    'items' => []
                ];
            }
            foreach ($item['submenu'] as $child) {
                if (is_array($child) && !empty($child['text'])) {
                    $__sections[$moduleName]['items'][] = $child;
                }
            }
        } else {
            // Handle standalone links (Group them under the current string header)
            if (!empty($item['text'])) {
                if (!isset($__sections[$__currentHeader])) {
                    $__sections[$__currentHeader] = [
                        'icon' => 'fas fa-layer-group',
                        'items' => []
                    ];
                }
                $__sections[$__currentHeader]['items'][] = $item;
            }
        }
    }
    
    // Remove any sections that ended up with no items
    $__sections = array_filter($__sections, function($section) {
        return !empty($section['items']);
    });
@endphp

@if(!empty($__sections))
<style>
/* Inline critical styles to bypass browser CSS cache issues */
.navbar-light .pw-quicknav-trigger { color: rgba(0,0,0,0.5) !important; }
.navbar-light .pw-quicknav-trigger:hover { color: rgba(0,0,0,0.7) !important; }
.navbar-dark .pw-quicknav-trigger { color: rgba(255,255,255,0.8) !important; }
.navbar-dark .pw-quicknav-trigger:hover { color: rgba(255,255,255,1) !important; }

.pw-quicknav-dropdown {
    width: 900px !important;
    max-width: 95vw;
    max-height: 80vh;
    overflow-y: auto;
    border: none;
    border-radius: 0.5rem;
    box-shadow: 0 12px 40px rgba(0,0,0,0.2);
    padding: 0;
}
.pw-quicknav-search-wrap {
    position: sticky;
    top: 0;
    z-index: 10;
    background: #ffffff;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #e5e7eb;
}
.pw-quicknav-body {
    padding: 1.25rem 1.25rem 2rem;
}
.pw-mega-wrapper {
    column-count: 4;
    column-gap: 2rem;
}
.pw-mega-module {
    break-inside: avoid;
    margin-bottom: 1.5rem;
    page-break-inside: avoid;
}
.pw-mega-module-title {
    font-size: 0.85rem;
    font-weight: 700;
    color: #111827;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    border-bottom: 1px solid #f3f4f6;
    padding-bottom: 0.35rem;
}
.pw-mega-module-title i {
    width: 18px;
    text-align: center;
    color: #4b5563;
}
.pw-mega-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.pw-mega-list li {
    margin-bottom: 0.25rem;
    display: block; /* Ensure it stays block level */
}
.pw-mega-link {
    display: block;
    font-size: 0.8rem;
    color: #4b5563 !important;
    padding: 0.15rem 0;
    text-decoration: none !important;
    transition: color 0.1s;
    line-height: 1.3;
}
.pw-mega-link:hover {
    color: #f37021 !important;
}
.pw-quicknav-empty {
    text-align: center;
    padding: 2rem 1rem;
    color: #94a3b8;
}
/* Footer link out to the full ERP Navigator (school.explore). This dropdown is
   a flat list of links; the Navigator is the same catalog grouped by module
   with descriptions and search, so it is the natural "more" destination. */
.pw-quicknav-foot {
    position: sticky;
    bottom: 0;
    background: #ffffff;
    border-top: 1px solid #e5e7eb;
    padding: 0.6rem 1rem;
    text-align: center;
}
.pw-quicknav-foot a {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--tpl-primary, #4f46e5) !important;
    text-decoration: none !important;
}
.pw-quicknav-foot a:hover { text-decoration: underline !important; }

@media (max-width: 992px) { .pw-mega-wrapper { column-count: 3; } }
@media (max-width: 768px) {
    .pw-quicknav-dropdown { width: 95vw !important; left: 2.5vw !important; position: fixed !important; top: 50px !important; }
    .pw-mega-wrapper { column-count: 2; column-gap: 1.5rem; }
}
@media (max-width: 480px) { .pw-mega-wrapper { column-count: 1; } }
</style>

<li class="nav-item dropdown pw-quicknav d-none d-sm-block" id="topbar-quick-nav">
    <a href="#" class="nav-link pw-quicknav-trigger" data-toggle="dropdown" aria-expanded="false" title="Quick Navigation">
        <i class="fas fa-th fa-lg"></i>
    </a>

    <div class="dropdown-menu dropdown-menu-right pw-quicknav-dropdown">
        {{-- Search --}}
        <div class="pw-quicknav-search-wrap">
            <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                </div>
                <input type="text"
                       class="form-control pw-quicknav-search"
                       id="quickNavSearchInput"
                       placeholder="Search modules and pages..."
                       autocomplete="off">
            </div>
        </div>

        {{-- Grid --}}
        <div class="pw-quicknav-body" id="quickNavBody">
            <div class="pw-mega-wrapper">
                @foreach($__sections as $header => $sectionData)
                    <div class="pw-mega-module pw-searchable-section">
                        <div class="pw-mega-module-title">
                            <i class="{{ $sectionData['icon'] }}"></i> {{ $header }}
                        </div>
                        <ul class="pw-mega-list">
                            @foreach($sectionData['items'] as $item)
                                @php
                                    $url = $item['url'] ?? (isset($item['route']) ? (is_array($item['route']) ? route($item['route'][0], $item['route'][1] ?? []) : route($item['route'])) : '#');
                                @endphp
                                <li>
                                    <a href="{{ $url }}" class="pw-mega-link" data-search="{{ strtolower($item['text']) }}">
                                        {{ $item['text'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            {{-- Empty state for search --}}
            <div class="pw-quicknav-empty" id="quickNavEmpty" style="display:none;">
                <i class="fas fa-search"></i>
                <p>No matching items found</p>
            </div>
        </div>

        @can('system.navigator.view')
            <div class="pw-quicknav-foot">
                <a href="{{ route('school.explore') }}">
                    <i class="fas fa-compass"></i> Explore the full ERP map
                </a>
            </div>
        @endcan
    </div>
</li>

{{-- Quick Nav Search JS --}}
@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('quickNavSearchInput');
    var navBody = document.getElementById('quickNavBody');
    var emptyState = document.getElementById('quickNavEmpty');

    if (!searchInput || !navBody) return;

    searchInput.addEventListener('input', function() {
        var query = this.value.toLowerCase().trim();
        var sections = navBody.querySelectorAll('.pw-searchable-section');
        var totalVisible = 0;

        sections.forEach(function(section) {
            var links = section.querySelectorAll('.pw-mega-link');
            var sectionVisible = 0;

            links.forEach(function(link) {
                var text = link.getAttribute('data-search') || '';
                if (!query || text.indexOf(query) !== -1) {
                    link.parentElement.style.display = 'block';
                    sectionVisible++;
                    totalVisible++;
                } else {
                    link.parentElement.style.display = 'none';
                }
            });

            section.style.display = sectionVisible > 0 ? 'block' : 'none';
        });

        if (emptyState) {
            emptyState.style.display = (totalVisible === 0 && query) ? 'block' : 'none';
        }
    });

    var dropdown = document.getElementById('topbar-quick-nav');
    if (dropdown) {
        $(dropdown).on('shown.bs.dropdown', function() {
            searchInput.focus();
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        });
    }
});
</script>
@endpush
@endif
