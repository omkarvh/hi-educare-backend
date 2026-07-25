<div class="card card-secondary">
    <div class="card-header p-0">
        <ul class="nav nav-tabs" id="template-library-tabs" role="tablist">
            @forelse($prebuiltTemplatesByCategory as $category => $templates)
            <li class="nav-item">
                <a class="nav-link @if($loop->first) active @endif"
                    id="tab-{{ Str::slug($category) }}"
                    data-toggle="pill"
                    href="#content-{{ Str::slug($category) }}"
                    role="tab">
                    {{-- Make the category name look nice, e.g., 'id_card' -> 'Id Card' --}}
                    {{ Str::title(str_replace('_', ' ', $category)) }}
                </a>
            </li>
            @empty
            <li class="nav-item"><a class="nav-link disabled">Library Empty</a></li>
            @endforelse
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="template-library-tabs-content">
            @forelse($prebuiltTemplatesByCategory as $category => $templates)
            <div class="tab-pane fade @if($loop->first) show active @endif"
                id="content-{{ Str::slug($category) }}"
                role="tabpanel">
                <div class="row">
                    @foreach($templates as $template)
                    <div class="col-md-4">
                        <div class="template-choice-card"
                            data-name="{{ $template->name }}"
                            data-template="{{ $template->content }}">
                            <div class="preview-container">
                                @if($template->thumbnail_url)
                                    {{-- Thumbnail mode --}}
                                    <img src="{{ $template->thumbnail_url }}" alt="{{ $template->name }}"
                                         style="width: 100%; height: 100%; object-fit: contain; cursor: zoom-in; background: #f8f9fa;"
                                         onclick="openThumbnailPreview('{{ $template->thumbnail_url }}', '{{ e($template->name) }}', null, false)">
                                    <div class="hover-zoom-icon pointer-events-none">
                                        <i class="fas fa-search-plus"></i>
                                    </div>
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
                                            'STUDENT NAME', 'FATHER NAME', 'ADM-XXXX', 'ROLL-XX', 'Class X (A)', 'dd-mm-yyyy', 'Your School Name', 'STAFF NAME', 'DESIGNATION',
                                            '/local-cdn-cache/images/placeholder-logo.svg', '/local-cdn-cache/images/placeholder-logo.svg',
                                            '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg',
                                            '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg'
                                        ],
                                        html_entity_decode($template->content, ENT_QUOTES, 'UTF-8')
                                    );
                                    $centeredHtml = '<style>
                                        body {
                                            margin: 0;
                                            padding: 10px;
                                            display: flex;
                                            justify-content: center;
                                            align-items: flex-start;
                                            min-height: 100%;
                                            zoom: 0.6;
                                        }
                                    </style>' . $previewHtml;
                                    @endphp
                                    <iframe class="preview-iframe lazy-iframe"
                                        data-srcdoc="{!! htmlspecialchars($centeredHtml, ENT_QUOTES, 'UTF-8') !!}"
                                        frameborder="0"
                                        scrolling="no"
                                        style="width:100%; height:100%; pointer-events:none; border:none;">
                                    </iframe>
                                @endif
                            </div>
                            <div class="card-footer text-center bg-light">
                                <strong class="text-muted">{{ $template->name }}</strong>
                                <button type="button" class="btn btn-sm btn-primary btn-select-template btn-block mt-2" data-template-id="{{ $template->id }}">
                                    <i class="fas fa-check mr-1"></i> Use This Template
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <p class="col-12 text-center">No pre-built templates found in the library.</p>
            @endforelse
        </div>
    </div>
</div>