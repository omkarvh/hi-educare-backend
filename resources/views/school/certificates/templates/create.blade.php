@extends('adminlte::page')
@section('title', 'Create Template')

@section('content_header')
@if(!$selectedTemplate)
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Template Gallery</h3>
        <small class="text-muted">Pick a pre-built design, or start fresh</small>
    </div>
    <div class="d-flex align-items-center">
        <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch']) }}" class="btn tpl-btn-ghost mr-2">
            <i class="fas fa-file-alt mr-1"></i> Start from Scratch
        </a>
        <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch', 'editor' => 'fabric']) }}" class="btn tpl-btn-designer">
            <i class="fas fa-magic mr-2"></i> Canvas Designer
        </a>
    </div>
</div>
@else
    <h3>Customize Template</h3>
@endif
@stop

@section('content')
@include('school.partials._alerts')

@if(!$selectedTemplate)
{{-- ═══════════════════════════════════════════════════════════════════════
     GALLERY MODE — Search + Category Tabs + Visual Grid
     ═══════════════════════════════════════════════════════════════════════ --}}

{{-- Search + Category Filter Bar --}}
<form action="{{ route('school.certificate-templates.create') }}" method="GET" id="filter-form">
    <div class="tpl-toolbar mb-3">
        <div class="input-group tpl-search flex-shrink-0">
            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
            <input type="text" name="search" id="template-search" class="form-control" placeholder="Search templates..." value="{{ $searchQuery }}">
            <input type="hidden" name="category" id="category-input" value="{{ $activeCategory }}">
        </div>
        <div class="tpl-pills tpl-pills-scroll">
            <button type="button" class="tpl-pill gallery-cat-btn {{ $activeCategory === 'all' ? 'active' : '' }}" data-category="all">
                All <span class="tpl-pill-count">{{ $totalTemplates }}</span>
            </button>
            @foreach($categoryCounts as $category => $count)
            <button type="button" class="tpl-pill gallery-cat-btn {{ $activeCategory === $category ? 'active' : '' }}" data-category="{{ $category }}">
                {{ Str::title(str_replace('_', ' ', $category)) }} <span class="tpl-pill-count">{{ $count }}</span>
            </button>
            @endforeach
        </div>
    </div>
</form>

{{-- Template Grid --}}
<div class="row" id="template-grid">
    @forelse($paginatedTemplates as $template)
        <div class="col-xl-3 col-lg-4 col-md-6 mb-3 template-card-wrapper" data-category="{{ $template->category }}" data-name="{{ strtolower($template->name) }}">
            <div class="tpl-manage-card h-100 d-flex flex-column">
                <div class="tpl-preview-box">
                    @if($template->is_canvas_design)
                        <span class="tpl-designer-badge" title="Opens in Canvas Designer — fully editable"><i class="fas fa-magic"></i> Canvas</span>
                    @endif
                    @if($template->thumbnail_url)
                        {{-- Thumbnail mode: fast static image --}}
                        <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}"
                             style="width: 100%; height: 100%; object-fit: contain; cursor: zoom-in;"
                             onclick="openThumbnailPreview('{{ $template->thumbnail_url }}', '{{ e($template->name) }}', null, false)">
                        <div class="hover-zoom-icon pointer-events-none">
                            <i class="fas fa-search-plus"></i>
                        </div>
                    @else
                        {{-- Legacy iframe fallback --}}
                        @php
                        $previewHtml = str_replace(
                            ['[student_name]', '[father_name]', '[admission_no]', '[roll_no]', '[class_section]', '[dob]', '[school_name]', '[student_photo_url]'],
                            ['STUDENT NAME', 'FATHER NAME', 'ADM-XXXX', 'ROLL-XX', 'Class X (A)', 'dd-mm-yyyy', 'Your School Name', ''],
                            html_entity_decode($template->content, ENT_QUOTES, 'UTF-8')
                        );
                        $centeredHtml = '<style>body{margin:0;padding:10px;display:flex;justify-content:center;align-items:flex-start;min-height:100%;zoom:0.5;}</style>' . $previewHtml;
                        @endphp
                        <iframe class="preview-iframe lazy-iframe"
                            data-srcdoc="{!! htmlspecialchars($centeredHtml, ENT_QUOTES, 'UTF-8') !!}"
                            frameborder="0" scrolling="no"
                            style="width:100%; height:100%; pointer-events:none; border:none;">
                        </iframe>
                    @endif
                </div>
                <div class="tpl-gallery-footer mt-auto">
                    <div class="d-flex align-items-center justify-content-between mb-2" style="gap: 8px; min-width: 0;">
                        <div class="tpl-card-name text-truncate" title="{{ $template->name }}">{{ $template->name }}</div>
                        <span class="tpl-type-chip is-neutral flex-shrink-0">{{ Str::title(str_replace('_', ' ', $template->category)) }}</span>
                    </div>
                    <a href="{{ route('school.certificate-templates.create', ['template_id' => $template->id]) }}" class="tpl-use-btn">
                        Use this template
                    </a>
                </div>
            </div>
        </div>
    @empty
    <div class="col-12">
        <div class="tpl-manage-card text-center py-5 px-3">
            <i class="fas fa-folder-open fa-3x mb-3" style="color: #d1d5db;"></i>
            <h5 class="mb-2" style="color: #374151;">No templates found</h5>
            <p class="text-muted mb-4">Try a different search, design one in the Canvas Designer, or start from scratch.</p>
            <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch', 'editor' => 'fabric']) }}" class="btn tpl-btn-designer mr-2">
                <i class="fas fa-magic mr-2"></i> Canvas Designer
            </a>
            <a href="{{ route('school.certificate-templates.create', ['template_id' => 'scratch']) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-file-alt mr-1"></i> Start from Scratch
            </a>
        </div>
    </div>
    @endforelse
</div>

{{-- Pagination --}}
<div class="d-flex justify-content-center mt-4">
    {{ $paginatedTemplates->links() }}
</div>

@include('partials._thumbnail_preview_modal')

@else
{{-- ═══════════════════════════════════════════════════════════════════════
     EDITOR MODE — User customizes the selected template
     ═══════════════════════════════════════════════════════════════════════ --}}
<div class="mb-3">
    <a href="{{ route('school.certificate-templates.create') }}" class="btn btn-default btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back to Template Gallery
    </a>
</div>

<div class="row">
    {{-- Main Editor Column --}}
    <div class="col-lg-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit mr-1"></i> Design Your Template</h3>
            </div>
            <form action="{{ route('school.certificate-templates.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                {{-- Pass ready_template_id if selected from gallery --}}
                @if($selectedTemplate !== 'scratch' && $selectedTemplate)
                    <input type="hidden" name="ready_template_id" value="{{ $selectedTemplate->id }}">
                @endif
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label>Template Type</label>
                            @php $galleryCategory = ($selectedTemplate !== 'scratch' && $selectedTemplate) ? $selectedTemplate->category : null; @endphp
                            <select name="type" id="template_type" class="form-control" required>
                                <option value="student">Student Certificate / ID Card</option>
                                <option value="staff_id_card" {{ $galleryCategory === 'staff_id_card' ? 'selected' : '' }}>Staff ID Card</option>
                                <option value="marksheet" {{ strcasecmp((string) $galleryCategory, 'marksheet') === 0 ? 'selected' : '' }}>Report Card / Marksheet</option>
                                <option value="admit_card" {{ strcasecmp((string) $galleryCategory, 'admit_card') === 0 ? 'selected' : '' }}>Admit Card / Hall Ticket</option>
                                <option value="fee_receipt" {{ strcasecmp((string) $galleryCategory, 'fee_receipt') === 0 ? 'selected' : '' }}>Fee Receipt</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Used For</label>
                            <select name="category" id="template_category" class="form-control">
                                <option value="">Auto-detect from size</option>
                                <option value="id_card" {{ $galleryCategory === 'id_card' ? 'selected' : '' }}>ID Card</option>
                                <option value="certificate" {{ $galleryCategory === 'certificate' ? 'selected' : '' }}>Certificate / Document</option>
                                <option value="marksheet" {{ strcasecmp((string) $galleryCategory, 'marksheet') === 0 ? 'selected' : '' }}>Report Card / Marksheet</option>
                                <option value="admit_card" {{ strcasecmp((string) $galleryCategory, 'admit_card') === 0 ? 'selected' : '' }}>Admit Card / Hall Ticket</option>
                                <option value="fee_receipt" {{ strcasecmp((string) $galleryCategory, 'fee_receipt') === 0 ? 'selected' : '' }}>Fee Receipt</option>
                            </select>
                            <small class="text-muted">Decides whether this design appears under ID Cards or under Certificates.</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Template Name</label>
                            <input type="text" name="name" id="template_name" class="form-control"
                                   value="{{ $selectedTemplate !== 'scratch' && $selectedTemplate ? $selectedTemplate->name : '' }}"
                                   placeholder="e.g., Official ID Card 2025-26" required>
                        </div>
                    </div>

                    @include('school.certificates.templates._card_size_fields')

                    @include('school.certificates.templates._exit_document_flag')

                    {{-- Thumbnail Upload --}}
                    <div class="form-group">
                        <label>Thumbnail Preview Image <span class="text-muted">(Optional)</span></label>
                        <div class="d-flex align-items-start">
                            <div class="thumbnail-upload-box mr-3" id="thumbnail-upload-box" style="width: 140px; min-height: 100px; border: 2px dashed {{ ($selectedTemplate !== 'scratch' && $selectedTemplate && $selectedTemplate->thumbnail_url) ? '#17a2b8' : '#ced4da' }}; border-radius: .5rem; display: flex; align-items: center; justify-content: center; cursor: pointer; background: #f8f9fa; overflow: hidden;" onclick="document.getElementById('thumbnail-input').click()">
                                @if($selectedTemplate !== 'scratch' && $selectedTemplate && $selectedTemplate->thumbnail_url)
                                    <div id="thumbnail-placeholder" class="text-center p-2" style="display: none;">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                        <p class="small text-muted mb-0 mt-1">Upload own</p>
                                    </div>
                                    <img id="thumbnail-preview" src="{{ $selectedTemplate->thumbnail_url }}" alt="" style="width: 100%; height: 100%; object-fit: contain;">
                                @else
                                    <div id="thumbnail-placeholder" class="text-center p-2">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                        <p class="small text-muted mb-0 mt-1">Upload</p>
                                    </div>
                                    <img id="thumbnail-preview" src="" alt="" style="width: 100%; height: 100%; object-fit: contain; display: none;">
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" name="thumbnail" id="thumbnail-input" class="d-none" accept="image/jpeg,image/png,image/webp">
                                @if($selectedTemplate !== 'scratch' && $selectedTemplate && $selectedTemplate->thumbnail_url)
                                    <div class="callout callout-info py-2 px-3 mb-2" style="font-size: 0.82rem;">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        The preview shown is from the original template. It will be used as fallback until you upload your own.
                                    </div>
                                @endif
                                <small class="text-muted d-block">Accepted: JPG, PNG, WebP — Max 2MB</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Template Content</label>
                        <input type="hidden" name="content" id="content_hidden">
                        <textarea id="template_editor" class="form-control">@if($selectedTemplate !== 'scratch' && $selectedTemplate){!! $selectedTemplate->content !!}@endif</textarea>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Template</button>
                </div>
            </form>
        </div>

        {{-- Placeholders (collapsed, below editor) --}}
        @include('school.certificates.templates._placeholders')
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        <div class="card card-outline card-info" style="position: sticky; top: 70px; max-height: calc(100vh - 100px); overflow-y: auto;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-lightbulb mr-1"></i> Quick Guide</h3>
            </div>
            <div class="card-body" style="font-size: 0.88rem;">
                <div class="mb-3">
                    <span class="badge badge-success badge-pill mr-1">✓</span>
                    <strong>Template Selected</strong>
                    <p class="text-muted small pl-4 mb-1">You're editing: <strong>{{ $selectedTemplate !== 'scratch' && $selectedTemplate ? $selectedTemplate->name : 'Blank Template' }}</strong></p>
                </div>
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">1</span>
                    <strong>Customize Content</strong>
                    <p class="text-muted small pl-4 mb-1">Use the editor to modify text, layout, images, and HTML structure.</p>
                </div>
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">2</span>
                    <strong>Insert Placeholders</strong>
                    <p class="text-muted small pl-4 mb-1">Expand the "Available Placeholders" panel below. Click any <kbd>[tag]</kbd> to insert at cursor.</p>
                </div>
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">3</span>
                    <strong>Save & Generate</strong>
                    <p class="text-muted small pl-4 mb-0">Save your template, then generate certificates from Certificates → Generate.</p>
                </div>
                <hr>
                <p class="small text-muted mb-2"><i class="fas fa-magic mr-1 text-info"></i><strong>Pro Tips:</strong></p>
                <ul class="small text-muted pl-3" style="list-style: disc;">
                    <li>Use <kbd>[student_photo_url]</kbd> inside an <code>&lt;img&gt;</code> tag</li>
                    <li>Use <kbd>[qr_code_url]</kbd> for verification QR codes</li>
                    <li><kbd>[consolidated_marks_table]</kbd> auto-generates the full marksheet</li>
                    <li>For ID Cards, set fixed width/height (e.g. 85mm × 54mm)</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endif
@stop

@section('css')
<style>
    /* Shared calm design language (matches templates index) */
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

    .tpl-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 10px 12px;
    }
    .tpl-search { max-width: 280px; }
    .tpl-search .input-group-text { background: #fff; border-right: none; color: #9ca3af; border-radius: 8px 0 0 8px; }
    .tpl-search .form-control { border-left: none; border-radius: 0 8px 8px 0; }
    .tpl-search .form-control:focus { box-shadow: none; border-color: #ced4da; }
    .tpl-pills { display: flex; gap: 6px; }
    .tpl-pills-scroll {
        flex: 1;
        min-width: 0;
        overflow-x: auto;
        flex-wrap: nowrap;
        padding-bottom: 4px;
        scrollbar-width: thin;
        scrollbar-color: #d1d5db transparent;
    }
    .tpl-pills-scroll::-webkit-scrollbar { height: 5px; }
    .tpl-pills-scroll::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }
    .tpl-pill {
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: #4b5563;
        border-radius: 999px;
        padding: 5px 14px;
        font-size: 13px;
        cursor: pointer;
        white-space: nowrap;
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

    .tpl-manage-card {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .tpl-manage-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }

    .tpl-designer-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        z-index: 2;
        border-radius: 999px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        box-shadow: 0 1px 3px rgba(0,0,0,.12);
    }

    .tpl-preview-box {
        height: 340px;
        overflow: hidden;
        background: #f9fafb;
        position: relative;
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

    .tpl-gallery-footer {
        padding: 10px 12px 12px;
        border-top: 1px solid #f3f4f6;
        background: #fff;
    }
    .tpl-card-name { font-size: .87rem; font-weight: 600; color: #111827; }
    .tpl-type-chip {
        display: inline-block;
        font-size: .68rem;
        border-radius: 999px;
        padding: 1px 8px;
    }
    .tpl-type-chip.is-neutral { background: #f3f4f6; color: #4b5563; }

    .tpl-use-btn {
        display: block;
        text-align: center;
        width: 100%;
        border-radius: 8px;
        padding: 7px 0;
        font-size: 13px;
        font-weight: 600;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary) !important;
        text-decoration: none;
        transition: background-color .15s ease, color .15s ease;
    }
    .tpl-use-btn:hover { background: var(--tpl-primary); color: #fff !important; }

    .thumbnail-upload-box:hover {
        border-color: #007bff !important;
    }
</style>
@append

@if($selectedTemplate)
    @section('js')
    <script>
    $(document).ready(function() {
        // Thumbnail preview for editor mode
        $('#thumbnail-input').on('change', function() {
            var file = this.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#thumbnail-preview').attr('src', e.target.result).show();
                    $('#thumbnail-placeholder').hide();
                    $('#thumbnail-upload-box').css('border-color', '#28a745');
                };
                reader.readAsDataURL(file);
            }
        });
    });
    </script>
    @append
    @include('school.certificates.templates._styles_and_scripts')
@else
    {{-- Gallery mode: only lazy-load iframes --}}
    @section('js')
    <script>
    $(document).ready(function() {
        // Lazy Load Iframes (only for cards without thumbnails)
        if ('IntersectionObserver' in window) {
            var iframeObserver = new IntersectionObserver(function(entries, observer) {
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
            document.querySelectorAll('.lazy-iframe').forEach(function(iframe) {
                iframeObserver.observe(iframe);
            });
        } else {
            $('.lazy-iframe').each(function() {
                $(this).attr('srcdoc', $(this).data('srcdoc'));
            });
        }

        // Category Tab Filter (Backend)
        $('.gallery-cat-btn').on('click', function() {
            var category = $(this).data('category');
            $('#category-input').val(category);
            $('#filter-form').submit();
        });

        // Search Filter (Backend)
        var searchTimeout;
        $('#template-search').on('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                $('#filter-form').submit();
            }, 800); // 800ms debounce
        });
        
        // Handle enter key in search
        $('#template-search').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#filter-form').submit();
            }
        });
    });
    </script>
    @stop
@endif