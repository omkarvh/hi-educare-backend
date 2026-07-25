@extends('adminlte::page')

@section('title', 'School Website Templates')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <div>
        <h1 class="fw-bold"><i class="fas fa-palette me-2 text-primary"></i>School Website Templates</h1>
        <p class="text-muted mb-0">Manage landing page templates available to schools</p>
    </div>
    <a href="{{ route('superadmin.school-templates.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Add Template
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<div class="row">
    <div class="col-12">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif

            {{-- Search, Filters & Counters Toolbelt --}}
            <div class="card shadow-sm mb-4 border-0">
                <div class="card-body p-3">
                    <div class="row align-items-center g-3">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" id="templateSearchInput" class="form-control border-start-0 ps-0 shadow-none" placeholder="Search templates by name, description, slug...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="btn-group w-100" role="group">
                                <button type="button" class="btn btn-outline-primary active filter-btn" data-filter="all">All</button>
                                <button type="button" class="btn btn-outline-primary filter-btn" data-filter="active">Active</button>
                                <button type="button" class="btn btn-outline-primary filter-btn" data-filter="inactive">Inactive</button>
                            </div>
                        </div>
                        <div class="col-md-3 text-md-end text-center">
                            <span class="badge bg-light text-dark p-2 border" id="templateCounterBadge">
                                Showing 0 of 0 templates
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4" id="templatesGrid">
                @forelse($templates as $template)
                <div class="col-md-6 col-lg-4 template-card-container"
                     data-name="{{ strtolower($template->name) }}"
                     data-description="{{ strtolower($template->description) }}"
                     data-slug="{{ strtolower($template->slug) }}"
                     data-status="{{ $template->is_active ? 'active' : 'inactive' }}">
                    <div class="card shadow-sm h-100">
                        {{-- Thumbnail --}}
                        <div class="position-relative template-preview-container" style="height: 350px; overflow: hidden; background: #f8fafc;">
                            @if($template->thumbnail)
                                <img src="{{ \App\Support\Media::url($template->thumbnail) }}" class="w-100 template-preview-image" style="transition: transform 6s ease-in-out; transform: translateY(0); object-fit: contain; object-position: top;" alt="{{ $template->name }}">
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <i class="fas fa-palette fa-4x text-white" style="opacity: 0.3;"></i>
                                </div>
                            @endif
                            <div class="position-absolute top-0 end-0 p-2" style="z-index: 10;">
                                <span class="badge {{ $template->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $template->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>

                        <div class="card-body">
                            <h5 class="fw-bold mb-1">{{ $template->name }}</h5>
                            <code class="small text-muted">{{ $template->slug }}</code>
                            <p class="text-muted small mt-2 mb-3">{{ Str::limit($template->description, 100) }}</p>

                            {{-- Color Presets Preview --}}
                            @if(!empty($template->color_presets))
                            <div class="d-flex gap-1 mb-3">
                                @foreach(array_slice($template->color_presets, 0, 4) as $preset)
                                    <div class="d-flex rounded-pill overflow-hidden border" style="width: 36px; height: 18px;" title="{{ $preset['name'] ?? '' }}">
                                        <div style="flex:1; background: {{ $preset['primary'] ?? '#ccc' }};"></div>
                                        <div style="flex:1; background: {{ $preset['secondary'] ?? '#ccc' }};"></div>
                                        <div style="flex:1; background: {{ $preset['accent'] ?? '#ccc' }};"></div>
                                    </div>
                                @endforeach
                            </div>
                            @endif

                            <div class="d-flex align-items-center justify-content-between">
                                <small class="text-muted"><i class="fas fa-school me-1"></i>{{ $template->active_schools_count ?? 0 }} schools using</small>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('superadmin.school-templates.edit', $template) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('superadmin.school-templates.destroy', $template) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this template?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12" id="noTemplatesPlaceholder">
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-palette fa-3x text-muted mb-3"></i>
                            <h5>No Templates Yet</h5>
                            <p class="text-muted">Create your first landing page template for schools.</p>
                            <a href="{{ route('superadmin.school-templates.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Template</a>
                        </div>
                    </div>
                </div>
                @endforelse
            </div>

            {{-- Client-Side Pagination Controls --}}
            <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2" id="paginationControls">
                <div>
                    <span class="text-muted small" id="paginationStats">Showing Page 1 of 1</span>
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="paginationList">
                        <!-- Dynamic page links -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
.template-preview-container {
    height: 350px;
    overflow: hidden;
    position: relative;
    background: #f8fafc;
}
.template-preview-image {
    width: 100%;
    height: auto !important;
    display: block;
    transition: transform 6s ease-in-out !important;
    transform: translateY(0);
    transform-origin: top;
}
.card:hover .template-preview-image {
    transform: translateY(calc(-100% + 350px));
}
</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('templateSearchInput');
    const filterButtons = document.querySelectorAll('.filter-btn');
    const cards = Array.from(document.querySelectorAll('.template-card-container'));
    const counterBadge = document.getElementById('templateCounterBadge');
    const paginationList = document.getElementById('paginationList');
    const paginationStats = document.getElementById('paginationStats');
    
    let itemsPerPage = 12;
    let currentPage = 1;
    let filteredCards = [...cards];
    let currentFilter = 'all';
    let searchQuery = '';

    function updateList() {
        filteredCards = cards.filter(card => {
            const matchesSearch = card.dataset.name.includes(searchQuery) || 
                                  card.dataset.description.includes(searchQuery) || 
                                  card.dataset.slug.includes(searchQuery);
            
            const matchesFilter = currentFilter === 'all' || card.dataset.status === currentFilter;
            
            return matchesSearch && matchesFilter;
        });

        const totalItems = filteredCards.length;
        const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
        
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;

        cards.forEach(card => card.style.display = 'none');
        
        filteredCards.slice(startIndex, endIndex).forEach(card => {
            card.style.display = 'block';
            card.style.opacity = '0';
            setTimeout(() => {
                card.style.transition = 'opacity 0.2s ease-in-out';
                card.style.opacity = '1';
            }, 10);
        });

        counterBadge.textContent = `Showing ${filteredCards.length} of ${cards.length} templates`;
        renderPagination(totalPages);
    }

    function renderPagination(totalPages) {
        paginationList.innerHTML = '';
        
        if (totalPages <= 1) {
            document.getElementById('paginationControls').style.setProperty('display', 'none', 'important');
            return;
        }
        
        document.getElementById('paginationControls').style.setProperty('display', 'flex', 'important');
        paginationStats.textContent = `Showing Page ${currentPage} of ${totalPages}`;

        // Previous
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#" aria-label="Previous"><span aria-hidden="true">&laquo;</span></a>`;
        prevLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1) {
                currentPage--;
                updateList();
            }
        });
        paginationList.appendChild(prevLi);

        // Page Numbers
        for (let i = 1; i <= totalPages; i++) {
            const pageLi = document.createElement('li');
            pageLi.className = `page-item ${currentPage === i ? 'active' : ''}`;
            pageLi.innerHTML = `<a class="page-link" href="#">${i}</a>`;
            pageLi.addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = i;
                updateList();
            });
            paginationList.appendChild(pageLi);
        }

        // Next
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#" aria-label="Next"><span aria-hidden="true">&raquo;</span></a>`;
        nextLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages) {
                currentPage++;
                updateList();
            }
        });
        paginationList.appendChild(nextLi);
    }

    searchInput.addEventListener('input', function () {
        searchQuery = this.value.toLowerCase().trim();
        currentPage = 1;
        updateList();
    });

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            filterButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.dataset.filter;
            currentPage = 1;
            updateList();
        });
    });

    updateList();
});
</script>
@stop
