@extends('adminlte::page')
@section('title', $album->title . ' — Gallery')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0 d-flex align-items-center" style="gap:10px;">
            <a href="{{ route('school.gallery.index') }}" class="gal-back" title="Back to albums"><i class="fas fa-arrow-left"></i></a>
            {{ $album->title }}
            <span class="tpl-chip {{ $album->is_published ? 'is-green' : 'is-muted' }}">
                {{ $album->is_published ? 'Published' : 'Draft' }}
            </span>
        </h3>
        @if($album->description)
            <small class="text-muted">{{ $album->description }}</small>
        @endif
    </div>
    <div class="d-flex align-items-center mt-2 mt-md-0" style="gap:8px;">
        <span class="tpl-chip is-indigo" id="image-count-chip">
            <i class="fas fa-image mr-1"></i> {{ $imageCount }} {{ Str::plural('image', $imageCount) }}
        </span>
        <a href="{{ route('school.gallery.edit', $album) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-pen mr-1"></i> Edit Album
        </a>
    </div>
</div>
@stop

@section('content')
{{-- ============================================================ --}}
{{-- UPLOAD AREA (Dropzone)                                        --}}
{{-- ============================================================ --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-cloud-upload-alt"></i> Upload Images</h5>
        {{-- Own toggle: AdminLTE's data-card-widget="collapse" only works inside .card. --}}
        <button type="button" class="tpl-icon-btn" id="upload-toggle" title="Hide/show uploader">
            <i class="fas fa-minus"></i>
        </button>
    </div>
    <div class="tpl-card-body" id="upload-body">
        <div id="gallery-dropzone" class="dropzone gal-dropzone">
            <div class="dz-message" data-dz-message>
                <span class="d-block">
                    <i class="fas fa-cloud-upload-alt gal-dz-ico"></i><br>
                    <strong class="gal-dz-title">Drop images here or click to upload</strong><br>
                    <small class="text-muted">JPEG, PNG, WebP, GIF &mdash; Max 5 MB each &mdash; Up to 20 at a time</small>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- IMAGE GRID                                                     --}}
{{-- ============================================================ --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-photo-video"></i> Images</h5>
        <small class="text-muted"><i class="fas fa-arrows-alt mr-1"></i>Drag a photo to reorder</small>
    </div>
    <div class="tpl-card-body" id="gallery-images-container">
        @if($album->images->isEmpty())
            <div id="empty-state" class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-photo-video"></i></div>
                <div class="tpl-empty-title">No images yet</div>
                <div class="tpl-empty-sub">Use the upload area above to add images to this album.</div>
            </div>
        @endif

        <div class="tpl-grid-cards" id="image-grid">
            @foreach($album->images as $image)
            <div class="gallery-item" data-id="{{ $image->id }}">
                <div class="tpl-card gallery-image-card">
                    {{-- Image with lightbox --}}
                    <a href="{{ $image->url }}" data-toggle="lightbox" data-gallery="album-gallery"
                       data-title="{{ $image->caption ?? $album->title }}" class="gallery-image-link">
                        <img src="{{ $image->url }}" alt="{{ $image->caption ?? 'Gallery Image' }}" loading="lazy">
                    </a>

                    <div class="tpl-card-body gal-img-body">
                        {{-- Editable caption --}}
                        <div class="caption-display" data-image-id="{{ $image->id }}">
                            <span class="caption-text" title="Click to edit">{{ $image->caption ?? 'Click to add caption...' }}</span>
                            <i class="fas fa-pencil-alt caption-pencil"></i>
                        </div>
                        <div class="caption-edit d-none" data-image-id="{{ $image->id }}">
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control caption-input"
                                       value="{{ $image->caption ?? '' }}" placeholder="Add caption...">
                                <div class="input-group-append">
                                    <button class="btn btn-primary btn-save-caption" type="button"><i class="fas fa-check"></i></button>
                                    <button class="btn btn-default btn-cancel-caption" type="button"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tpl-card-foot justify-content-between gal-img-foot">
                        <small class="text-muted">{{ $image->created_at->format('d M, Y') }}</small>
                        <button class="tpl-icon-btn is-danger btn-delete-image" data-image-id="{{ $image->id }}" title="Delete image">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@stop

@section('css')
{{-- Dropzone CSS --}}
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-dropzone.min.css') }}">
<style>
    .gal-back { color: var(--tpl-text-muted); font-size: .8em; }
    .gal-back:hover { color: var(--tpl-primary); }

    /* ── Dropzone ── */
    .gal-dropzone {
        border: 2px dashed var(--tpl-primary-border);
        background: var(--tpl-bg-soft);
        border-radius: var(--tpl-radius);
        min-height: 170px;
        transition: border-color .15s ease, background-color .15s ease;
    }
    .gal-dropzone:hover, .gal-dropzone.dz-drag-hover {
        border-color: var(--tpl-primary);
        background: var(--tpl-primary-soft);
    }
    .gal-dz-ico { font-size: 34px; color: var(--tpl-primary); margin-bottom: 10px; }
    .gal-dz-title { color: var(--tpl-text); font-size: .95rem; }
    .dropzone .dz-preview .dz-image { border-radius: 6px; }
    .dropzone .dz-message { margin: 2em 0; pointer-events: none; }

    /* ── Image cards ── */
    .gallery-item { cursor: grab; }
    .gallery-item.sortable-ghost { opacity: .4; }
    .gallery-image-card { display: flex; flex-direction: column; height: 100%; }

    .gallery-image-link {
        display: block;
        height: 190px;
        overflow: hidden;
        background: var(--tpl-bg-soft);
    }
    .gallery-image-link img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .3s ease;
    }
    .gallery-image-card:hover .gallery-image-link img { transform: scale(1.08); }

    .gal-img-body { padding: 10px 12px; flex: 1 1 auto; }
    .gal-img-foot { padding: 6px 12px; }

    .caption-display { cursor: pointer; min-height: 24px; font-size: 12.5px; color: var(--tpl-text-3); }
    .caption-display:hover .caption-text { color: var(--tpl-primary); }
    .caption-pencil { font-size: .65em; margin-left: 4px; color: var(--tpl-text-muted); }

    /* Lightbox overlay */
    .ekko-lightbox .modal-dialog { max-width: 90vw; }
</style>
@stop

@section('js')
{{-- Dropzone JS --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-dropzone.min.js') }}"></script>
{{-- Ekko Lightbox --}}
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-ekko-lightbox.css') }}">
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-ekko-lightbox.min.js') }}"></script>
{{-- SortableJS --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-Sortable.min.js') }}"></script>

<script>
// Prevent Dropzone from auto-discovering elements with the .dropzone class before we manually initialize it
Dropzone.autoDiscover = false;

$(function () {
    // =====================================================================
    // 0. UPLOADER COLLAPSE
    // =====================================================================
    $('#upload-toggle').on('click', function () {
        $('#upload-body').slideToggle(150);
        $(this).find('i').toggleClass('fa-minus fa-plus');
    });

    // =====================================================================
    // 1. DROPZONE SETUP
    // =====================================================================

    var galleryDropzone = new Dropzone('#gallery-dropzone', {
        url: "{{ route('school.gallery.upload', $album) }}",
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        paramName: 'file',
        maxFilesize: 5, // MB
        maxFiles: 20,
        acceptedFiles: 'image/jpeg,image/png,image/jpg,image/webp,image/gif',
        addRemoveLinks: true,
        parallelUploads: 3,
        clickable: true,
        dictDefaultMessage: '',
        init: function () {
            this.on('success', function (file, response) {
                if (response.status === 'success') {
                    // Hide empty state
                    $('#empty-state').hide();
                    // Append new image card
                    appendImageCard(response.image);
                    refreshImageCount();
                }
            });
            this.on('error', function (file, message) {
                var errorMsg = (typeof message === 'object' && message.message) ? message.message : message;
                $(file.previewElement).find('.dz-error-message span').text(errorMsg);
            });
            this.on('queuecomplete', function () {
                // Optionally auto-clear completed previews after a short delay
                var self = this;
                setTimeout(function () {
                    self.removeAllFiles(true);
                }, 2000);
            });
        }
    });

    // Keep the header count in step with uploads/deletes — read it off the grid,
    // which is already the source of truth for both paths.
    function refreshImageCount() {
        var n = $('#image-grid .gallery-item').length;
        $('#image-count-chip').html('<i class="fas fa-image mr-1"></i> ' + n + ' ' + (n === 1 ? 'image' : 'images'));
    }

    // This markup must stay in step with the Blade version above.
    function appendImageCard(img) {
        var html = `
        <div class="gallery-item" data-id="${img.id}">
            <div class="tpl-card gallery-image-card">
                <a href="${img.url}" data-toggle="lightbox" data-gallery="album-gallery"
                   data-title="${img.caption || '{{ $album->title }}'}" class="gallery-image-link">
                    <img src="${img.url}" alt="Gallery Image" loading="lazy">
                </a>
                <div class="tpl-card-body gal-img-body">
                    <div class="caption-display" data-image-id="${img.id}">
                        <span class="caption-text" title="Click to edit">Click to add caption...</span>
                        <i class="fas fa-pencil-alt caption-pencil"></i>
                    </div>
                    <div class="caption-edit d-none" data-image-id="${img.id}">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control caption-input" value="" placeholder="Add caption...">
                            <div class="input-group-append">
                                <button class="btn btn-primary btn-save-caption" type="button"><i class="fas fa-check"></i></button>
                                <button class="btn btn-default btn-cancel-caption" type="button"><i class="fas fa-times"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot justify-content-between gal-img-foot">
                    <small class="text-muted">Just now</small>
                    <button class="tpl-icon-btn is-danger btn-delete-image" data-image-id="${img.id}" title="Delete image">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>`;
        $('#image-grid').append(html);
    }

    // =====================================================================
    // 2. LIGHTBOX
    // =====================================================================
    $(document).on('click', '[data-toggle="lightbox"]', function (e) {
        e.preventDefault();
        $(this).ekkoLightbox({
            alwaysShowClose: true,
            showArrows: true,
        });
    });

    // =====================================================================
    // 3. INLINE CAPTION EDITING
    // =====================================================================
    $(document).on('click', '.caption-display', function () {
        var imageId = $(this).data('image-id');
        $(this).addClass('d-none');
        $(`.caption-edit[data-image-id="${imageId}"]`).removeClass('d-none').find('input').focus();
    });

    $(document).on('click', '.btn-cancel-caption', function () {
        var editBox = $(this).closest('.caption-edit');
        var imageId = editBox.data('image-id');
        editBox.addClass('d-none');
        $(`.caption-display[data-image-id="${imageId}"]`).removeClass('d-none');
    });

    $(document).on('click', '.btn-save-caption', function () {
        var editBox = $(this).closest('.caption-edit');
        var imageId = editBox.data('image-id');
        var caption = editBox.find('.caption-input').val();

        $.ajax({
            url: `/school/gallery/images/${imageId}/caption`,
            method: 'PUT',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { caption: caption },
            success: function (res) {
                var displayText = caption || 'Click to add caption...';
                $(`.caption-display[data-image-id="${imageId}"] .caption-text`).text(displayText);
                editBox.addClass('d-none');
                $(`.caption-display[data-image-id="${imageId}"]`).removeClass('d-none');
                toastr.success('Caption updated.');
            },
            error: function () {
                toastr.error('Failed to update caption.');
            }
        });
    });

    // Save caption on Enter key
    $(document).on('keypress', '.caption-input', function (e) {
        if (e.which === 13) {
            $(this).closest('.caption-edit').find('.btn-save-caption').click();
        }
    });

    // =====================================================================
    // 4. DELETE IMAGE
    // =====================================================================
    $(document).on('click', '.btn-delete-image', function () {
        if (!confirm('Delete this image permanently?')) return;

        var btn = $(this);
        var imageId = btn.data('image-id');

        $.ajax({
            url: `/school/gallery/images/${imageId}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                btn.closest('.gallery-item').fadeOut(300, function () {
                    $(this).remove();
                    refreshImageCount();
                    // Show empty state if no images left
                    if ($('#image-grid .gallery-item').length === 0) {
                        $('#empty-state').show();
                    }
                });
                toastr.success('Image deleted.');
            },
            error: function () {
                toastr.error('Failed to delete image.');
            }
        });
    });

    // =====================================================================
    // 5. DRAG-AND-DROP REORDER (Sortable.js)
    // =====================================================================
    var grid = document.getElementById('image-grid');
    if (grid) {
        Sortable.create(grid, {
            animation: 200,
            ghostClass: 'sortable-ghost',
            handle: '.gallery-image-card',
            onEnd: function () {
                var order = [];
                $('#image-grid .gallery-item').each(function () {
                    order.push($(this).data('id'));
                });

                $.ajax({
                    url: "{{ route('school.gallery.reorder', $album) }}",
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: { order: order },
                    success: function () {
                        toastr.info('Image order saved.');
                    },
                    error: function () {
                        toastr.error('Failed to save order.');
                    }
                });
            }
        });
    }
});
</script>
@stop
