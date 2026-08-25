@extends('adminlte::page')

@section('title', 'Manage Templates')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Templates</h3>
        <small class="text-muted">Certificates, ID cards & documents</small>
    </div>
    <div class="d-flex align-items-center">
        <a href="{{ route('school.certificate-templates.create') }}" class="btn tpl-btn-ghost mr-2">
            <i class="fas fa-th mr-1"></i> Template Gallery
        </a>
        <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch', 'editor' => 'fabric']) }}" class="btn tpl-btn-designer">
            <i class="fas fa-magic mr-2"></i> Canvas Designer
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Toolbar: search + type filters (with counts) --}}
<div class="tpl-toolbar mb-3">
    <div class="input-group tpl-search">
        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
        <input type="text" id="template-search" class="form-control" placeholder="Search templates...">
    </div>
    <div class="tpl-pills">
        <button type="button" class="tpl-pill active idx-filter-btn" data-type="all">
            All <span class="tpl-pill-count">{{ $templates->count() }}</span>
        </button>
        <button type="button" class="tpl-pill idx-filter-btn" data-type="student">
            <i class="fas fa-user-graduate mr-1"></i>Student <span class="tpl-pill-count">{{ $templates->where('type', 'student')->count() }}</span>
        </button>
        <button type="button" class="tpl-pill idx-filter-btn" data-type="staff_id_card">
            <i class="fas fa-id-badge mr-1"></i>Staff <span class="tpl-pill-count">{{ $templates->where('type', 'staff_id_card')->count() }}</span>
        </button>
        {{-- Document-type pills. Without these, a marksheet or admit card design was
             only findable by scrolling "All", which is why schools believed those
             layouts were fixed. --}}
        @foreach([
            'admit_card'  => ['Admit Card', 'fa-id-card-alt'],
            'marksheet'   => ['Report Card', 'fa-file-alt'],
            'fee_receipt' => ['Fee Receipt', 'fa-receipt'],
        ] as $docType => [$label, $icon])
            @php $count = $templates->where('type', $docType)->count(); @endphp
            @if($count)
                <button type="button" class="tpl-pill idx-filter-btn" data-type="{{ $docType }}">
                    <i class="fas {{ $icon }} mr-1"></i>{{ $label }} <span class="tpl-pill-count">{{ $count }}</span>
                </button>
            @endif
        @endforeach
    </div>
</div>

{{-- Template Cards Grid --}}
<div class="row" id="template-cards-grid">
    @forelse($templates as $template)
    @php $thumb = $template->effective_thumbnail; @endphp
    <div class="col-xl-3 col-lg-4 col-md-6 mb-3 tpl-card-item" data-type="{{ $template->type }}" data-name="{{ strtolower($template->name) }}">
        <div class="tpl-manage-card h-100 d-flex flex-column">
            {{-- Preview --}}
            <div class="tpl-preview-box">
                @if($template->editor_type === 'fabric')
                    <span class="tpl-designer-badge" title="Made with Canvas Designer"><i class="fas fa-magic"></i></span>
                @endif
                @if($thumb)
                    <img src="{{ $thumb['url'] }}" alt="{{ $template->name }}"
                         style="width: 100%; height: 100%; object-fit: contain; cursor: zoom-in;"
                         onclick="openThumbnailPreview('{{ $thumb['url'] }}', '{{ e($template->name) }}', '{{ route('school.certificate-templates.edit', $template->id) }}', {{ $thumb['inherited'] ? 'true' : 'false' }})">
                    <div class="hover-zoom-icon pointer-events-none"><i class="fas fa-search-plus"></i></div>
                    @if($thumb['inherited'])
                        <span class="badge thumbnail-inherited-badge" title="Preview from original template">
                            <i class="fas fa-camera mr-1"></i> Original preview
                        </span>
                    @endif
                @else
                    {{-- Legacy iframe fallback --}}
                    @php
                    $previewHtml = str_replace(
                        [
                            '[student_name]', '[father_name]', '[admission_no]', '[roll_no]', '[class_section]', '[dob]', '[school_name]', '[staff_name]', '[designation]',
                            '[school_logo_url]', '[logo]',
                            '[staff_photo_url]', '[student_photo_url]', '[father_photo_url]', '[mother_photo_url]', '[photo]', '[avatar]', '[principal_signature_url]', '[signature_url]',
                            '[qr_code_url]', '[barcode_url]', '[qr_code]', '[barcode]'
                        ],
                        [
                            'STUDENT NAME', 'FATHER NAME', 'ADM-XXXX', 'ROLL-XX', 'Class X (A)', 'dd-mm-yyyy', 'School Name', 'STAFF NAME', 'DESIGNATION',
                            '/local-cdn-cache/images/placeholder-logo.svg', '/local-cdn-cache/images/placeholder-logo.svg',
                            '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg',
                            '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg'
                        ],
                        html_entity_decode($template->content, ENT_QUOTES, 'UTF-8')
                    );
                    $centeredHtml = '<style>body{margin:0;padding:8px;display:flex;justify-content:center;align-items:flex-start;min-height:100%;zoom:0.45;}</style>' . $previewHtml;
                    @endphp
                    <iframe class="lazy-iframe"
                        data-srcdoc="{!! htmlspecialchars($centeredHtml, ENT_QUOTES, 'UTF-8') !!}"
                        frameborder="0" scrolling="no"
                        style="width:100%; height:100%; pointer-events:none; border:none;">
                    </iframe>
                @endif
            </div>
            {{-- Footer --}}
            <div class="tpl-card-footer mt-auto">
                <div style="min-width: 0;">
                    <div class="tpl-card-name text-truncate" title="{{ $template->name }}">{{ $template->name }}</div>
                    <span class="tpl-type-chip {{ $template->type === 'student' ? 'is-student' : 'is-staff' }}">
                        {{ $template->type === 'student' ? 'Student' : ($template->type === 'staff_id_card' ? 'Staff' : Str::title($template->type)) }}
                    </span>
                </div>
                <div class="tpl-card-actions">
                    <a href="{{ route('school.certificate-templates.edit', $template->id) }}" class="tpl-icon-btn" title="{{ $template->editor_type === 'fabric' ? 'Open in Canvas Designer' : 'Edit' }}">
                        <i class="fas fa-pen"></i>
                    </a>
                    <form action="{{ route('school.certificate-templates.destroy', $template->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this template permanently?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="tpl-manage-card">
            <div class="text-center py-5 px-3">
                <i class="fas fa-file-alt fa-3x mb-3" style="color: #d1d5db;"></i>
                <h5 class="mb-2" style="color: #374151;">No templates yet</h5>
                <p class="text-muted mb-4">Design one visually in the Canvas Designer, or start from a pre-built template.</p>
                <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch', 'editor' => 'fabric']) }}" class="btn tpl-btn-designer mr-2">
                    <i class="fas fa-magic mr-2"></i> Canvas Designer
                </a>
                <a href="{{ route('school.certificate-templates.create') }}" class="btn tpl-btn-ghost">
                    <i class="fas fa-th mr-1"></i> Template Gallery
                </a>
            </div>
        </div>
    </div>
    @endforelse
</div>

{{-- No results --}}
<div class="text-center py-4 d-none" id="no-results-msg">
    <i class="fas fa-search fa-2x text-muted mb-2"></i>
    <p class="text-muted">No templates match your search.</p>
</div>

@include('partials._thumbnail_preview_modal')

@stop

@section('css')
<style>
    /* Header actions */
    .tpl-btn-designer {
        background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary));
        color: #fff !important;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 18px;
        box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .tpl-btn-designer:hover { filter: brightness(1.06); box-shadow: 0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent); }
    .tpl-btn-ghost {
        background: #fff;
        color: #4b5563 !important;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .tpl-btn-ghost:hover { background: #f9fafb; border-color: #9ca3af; }

    /* Toolbar */
    .tpl-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 10px 12px;
    }
    .tpl-search { max-width: 300px; }
    .tpl-search .input-group-text { background: #fff; border-right: none; color: #9ca3af; border-radius: 8px 0 0 8px; }
    .tpl-search .form-control { border-left: none; border-radius: 0 8px 8px 0; }
    .tpl-search .form-control:focus { box-shadow: none; border-color: #ced4da; }
    .tpl-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .tpl-pill {
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: #4b5563;
        border-radius: 999px;
        padding: 5px 14px;
        font-size: 13px;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .tpl-pill:hover { background: #f3f4f6; }
    .tpl-pill.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }
    .tpl-pill-count {
        display: inline-block;
        background: rgba(0,0,0,.08);
        border-radius: 999px;
        padding: 0 7px;
        font-size: 11px;
        margin-left: 4px;
    }
    .tpl-pill.active .tpl-pill-count { background: rgba(255,255,255,.22); }

    /* Cards — calm hover: shadow + border only, no jumpy transforms */
    .tpl-manage-card {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .tpl-manage-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }

    .tpl-preview-box {
        height: 280px;
        overflow: hidden;
        background: #f9fafb;
        position: relative;
    }

    .tpl-designer-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        z-index: 2;
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 3px rgba(0,0,0,.12);
    }

    .hover-zoom-icon {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity .18s ease;
        pointer-events: none;
        z-index: 3;
        background: rgba(17, 24, 39, .18);
    }
    .hover-zoom-icon i { font-size: 2rem; color: #fff; filter: drop-shadow(0 2px 4px rgba(0,0,0,.5)); }
    .tpl-manage-card:hover .hover-zoom-icon { opacity: 1; }

    .thumbnail-inherited-badge {
        position: absolute;
        bottom: 8px;
        left: 8px;
        font-size: 0.65rem;
        background: rgba(17, 24, 39, .65);
        color: #fff;
        z-index: 1;
    }

    .tpl-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 10px 12px;
        border-top: 1px solid #f3f4f6;
        background: #fff;
    }
    .tpl-card-name { font-size: .87rem; font-weight: 600; color: #111827; }
    .tpl-type-chip {
        display: inline-block;
        font-size: .68rem;
        border-radius: 999px;
        padding: 1px 8px;
        margin-top: 2px;
    }
    .tpl-type-chip.is-student { background: #ecfdf5; color: #047857; }
    .tpl-type-chip.is-staff { background: #eff6ff; color: #1d4ed8; }

    .tpl-card-actions { display: flex; gap: 2px; flex-shrink: 0; }
    .tpl-icon-btn {
        width: 30px;
        height: 30px;
        border: none;
        background: transparent;
        border-radius: 6px;
        color: #9ca3af;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .tpl-icon-btn:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .tpl-icon-btn.is-danger:hover { background: #fef2f2; color: #dc2626; }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Lazy Load Iframes (only for cards without thumbnails)
    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    var iframe = entry.target;
                    var srcdoc = iframe.getAttribute('data-srcdoc');
                    if (srcdoc) {
                        iframe.setAttribute('srcdoc', srcdoc);
                        iframe.removeAttribute('data-srcdoc');
                        observer.unobserve(iframe);
                    }
                }
            });
        });
        document.querySelectorAll('.lazy-iframe').forEach(function(iframe) { obs.observe(iframe); });
    } else {
        $('.lazy-iframe').each(function() { $(this).attr('srcdoc', $(this).data('srcdoc')); });
    }

    // Type Filter
    var activeType = 'all';
    $('.idx-filter-btn').on('click', function() {
        $('.idx-filter-btn').removeClass('active');
        $(this).addClass('active');
        activeType = $(this).data('type');
        applyFilter();
    });

    // Search
    $('#template-search').on('input', function() { applyFilter(); });

    function applyFilter() {
        var query = $('#template-search').val().toLowerCase().trim();
        var count = 0;
        $('.tpl-card-item').each(function() {
            var matchType = (activeType === 'all') || $(this).data('type') === activeType;
            var matchSearch = !query || $(this).data('name').indexOf(query) !== -1;
            var show = matchType && matchSearch;
            $(this).toggle(show);
            if (show) count++;
        });
        $('#no-results-msg').toggleClass('d-none', count > 0);
    }
});
</script>
@stop
