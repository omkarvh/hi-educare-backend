@extends('adminlte::page')

@section('title', 'Help Center')

@section('plugins.Datatables', true)

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-life-ring mr-2"></i>Help Center</h3>
        <small class="text-muted">Platform guides plus any articles your school writes</small>
    </div>
    <a href="{{ route('school.knowledge-base.articles.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add Your Article
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Search + filters --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-body">
        <div class="form-row align-items-end">
            <div class="col-md-5 form-group mb-2">
                <label for="global-search">Search</label>
                <div class="input-group">
                    <input type="text" id="global-search" class="form-control" placeholder="Search articles, guides, FAQs…">
                    <div class="input-group-append">
                        <button class="btn tpl-btn-primary" type="button" id="btn-search"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </div>
            <div class="col-md-4 form-group mb-2">
                <label for="filter-category">Category</label>
                <select id="filter-category" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->isGlobal() ? 'Platform' : 'Own' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-2">
                <label for="filter-status">Status</label>
                <select id="filter-status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="published" selected>Published</option>
                    <option value="draft">Draft</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
        </div>

        {{-- Category pill strip --}}
        @if($categories->count())
        <div class="category-strip">
            <button type="button" class="tpl-pill category-pill active" data-category-id="">
                <i class="fas fa-th-list mr-1"></i> All
            </button>
            @foreach($categories as $cat)
                <button type="button" class="tpl-pill category-pill" data-category-id="{{ $cat->id }}">
                    @if($cat->icon)<i class="{{ $cat->icon }} mr-1"></i>@endif
                    {{ $cat->name }}
                    <span class="tpl-pill-count">{{ $cat->articles_count }}</span>
                </button>
            @endforeach
        </div>
        @endif
    </div>
</div>

{{-- Articles --}}
<table id="kb-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th>Article Title</th>
            <th>Category</th>
            <th class="text-center">Status</th>
            <th class="text-center">Source</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('css')
<style>
    .category-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
        padding-top: 12px;
        border-top: 1px solid var(--tpl-divider);
    }

    /* Rendered by ArticleController's DataTables columns. */
    .kb-title { font-weight: 600; color: var(--tpl-text); }
    .kb-title:hover { color: var(--tpl-primary); }
    .kb-pin { color: var(--tpl-amber); }
    .kb-tags { margin-top: 4px; display: flex; flex-wrap: wrap; gap: 4px; }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    var table = tplDataTable('#kb-table', {
        tplTitle: '<i class="fas fa-book-open"></i> Articles',
        tplView: { key: 'school-kb-articles' },
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('school.knowledge-base.articles.data') }}",
            data: function(d) {
                d.category_id = $('#filter-category').val();
                d.status = $('#filter-status').val();
            }
        },
        columns: [
            { data: 'title_link', name: 'title' },
            { data: 'category_name', name: 'category.name' },
            { data: 'status', name: 'status', className: 'text-center' },
            { data: 'source', name: 'source', className: 'text-center', orderable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        order: [[0, 'desc']],
        language: { searchPlaceholder: 'Search articles…' }
    });

    // Category pill → filter
    $('.category-pill').on('click', function() {
        $('.category-pill').removeClass('active');
        $(this).addClass('active');
        $('#filter-category').val($(this).data('category-id'));
        table.draw();
    });

    // Global search bar
    $('#btn-search').on('click', function() {
        table.search($('#global-search').val()).draw();
    });
    $('#global-search').on('keypress', function(e) {
        if (e.which === 13) table.search($(this).val()).draw();
    });

    // Filter dropdowns — keep the pill strip in sync with the category select.
    $('#filter-category, #filter-status').on('change', function() {
        var catId = $('#filter-category').val() || '';
        $('.category-pill').removeClass('active');
        $('.category-pill[data-category-id="' + catId + '"]').addClass('active');
        table.draw();
    });
});
</script>
@stop
