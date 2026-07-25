@extends('adminlte::page')
@section('title', 'Add New Section')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Add New Page Section</h3>
        <small class="text-muted">Pick a layout — every layout follows your brand colors automatically</small>
    </div>
    <a href="{{ route('superadmin.landingpage.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Sections
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<form action="{{ route('superadmin.landingpage.store') }}" method="POST" id="create-section-form">
    @csrf

    {{-- Toolbar: title + group filter pills --}}
    <div class="tpl-toolbar mb-3">
        <input type="text" name="title" class="form-control" style="max-width: 340px;" placeholder="Section title, e.g. Our Amazing Features" required>
        <div class="tpl-pills">
            <button type="button" class="tpl-pill group-pill active" data-group="all">
                <i class="fas fa-th mr-1"></i>All <span class="tpl-pill-count">{{ collect($groups)->flatten()->count() }}</span>
            </button>
            @foreach($groups as $group => $types)
                <button type="button" class="tpl-pill group-pill" data-group="{{ Str::slug($group) }}">
                    {{ $group }} <span class="tpl-pill-count">{{ count($types) }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Type cards — everything from the SectionRegistry --}}
    <div class="row">
        @foreach($groups as $group => $types)
            @foreach($types as $key => $type)
                <div class="col-xl-3 col-lg-4 col-md-6 mb-3 type-card-wrapper" data-group="{{ Str::slug($group) }}">
                    <label class="w-100 h-100 m-0">
                        <input type="radio" name="section_type" value="{{ $key }}" class="d-none section-radio" required>
                        <div class="tpl-manage-card lp-type-card h-100 d-flex flex-column">
                            <div class="lp-thumb-box">
                                {!! $type::thumb() !!}
                                {{-- Real render of this block (seed content, live brand colors) — lazy-loaded over the SVG mock --}}
                                <iframe class="lp-live-thumb" data-src="{{ route('superadmin.landingpage.preview_type', $key) }}" scrolling="no" tabindex="-1" title="{{ $type::label() }} preview"></iframe>
                                <button type="button" class="lp-zoom-btn" data-preview-url="{{ route('superadmin.landingpage.preview_type', $key) }}" data-preview-label="{{ $type::label() }}" title="Full preview"><i class="fas fa-search-plus"></i></button>
                            </div>
                            <div class="p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="lp-type-name">{{ $type::label() }}</div>
                                    <i class="fas fa-check-circle lp-type-check"></i>
                                </div>
                                <span class="tpl-type-chip is-cat mt-1">{{ $group }}</span>
                                <p class="text-muted small mb-0 mt-2">{{ $type::blurb() }}</p>
                            </div>
                        </div>
                    </label>
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="lp-create-bar">
        <span class="text-muted small mr-3" id="selected-type-label">No layout selected yet</span>
        <button type="submit" class="btn tpl-btn-designer"><i class="fas fa-plus-circle mr-1"></i> Create Section</button>
    </div>
</form>

{{-- Full-size live preview modal --}}
<div class="lp-preview-overlay" id="lp-preview-overlay">
    <div class="lp-preview-panel">
        <div class="lp-preview-head">
            <span id="lp-preview-title">Preview</span>
            <button type="button" class="tpl-icon-btn" onclick="lpClosePreview()"><i class="fas fa-times"></i></button>
        </div>
        <iframe id="lp-preview-frame" src="about:blank"></iframe>
    </div>
</div>
@stop

@section('css')
@include('superadmin.partials._tpl-design-css')
<style>
    .lp-type-card { cursor: pointer; }
    .lp-thumb-box {
        position: relative;
        background: #f8fafc;
        border-bottom: 1px solid #f3f4f6;
        line-height: 0;
        height: 200px;
        overflow: hidden;
    }
    .lp-thumb-box svg { width: 100%; height: auto; display: block; }
    /* Live render: a 1200px-wide page scaled down to card width (JS sets --lp-scale) */
    .lp-live-thumb {
        position: absolute;
        top: 0;
        left: 0;
        width: 1200px;
        height: 850px;
        border: 0;
        background: #fff;
        transform: scale(var(--lp-scale, .23));
        transform-origin: top left;
        pointer-events: none;
        opacity: 0;
        transition: opacity .3s ease;
    }
    .lp-live-thumb.is-loaded { opacity: 1; }
    .lp-zoom-btn {
        position: absolute;
        top: 8px;
        right: 8px;
        z-index: 3;
        width: 28px;
        height: 28px;
        border: none;
        border-radius: 999px;
        background: rgba(17, 24, 39, .55);
        color: #fff;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transition: opacity .15s ease;
    }
    .lp-type-card:hover .lp-zoom-btn { opacity: 1; }
    /* Full preview modal */
    .lp-preview-overlay {
        position: fixed;
        inset: 0;
        background: rgba(17, 24, 39, .6);
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }
    .lp-preview-overlay.is-open { display: flex; }
    .lp-preview-panel {
        background: #fff;
        border-radius: 12px;
        width: min(1200px, 100%);
        height: 90vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .lp-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px;
        border-bottom: 1px solid var(--tpl-border);
        font-weight: 600;
        color: #111827;
    }
    .lp-preview-panel iframe { flex: 1; border: 0; width: 100%; }
    .lp-type-name { font-size: .88rem; font-weight: 600; color: #111827; }
    .lp-type-check { color: #d1d5db; transition: color .15s ease; }
    .lp-type-card.selected { border-color: var(--tpl-primary); box-shadow: 0 0 0 2px color-mix(in srgb, var(--tpl-primary) 25%, transparent); }
    .lp-type-card.selected .lp-type-check { color: var(--tpl-primary); }
    .lp-create-bar {
        position: sticky;
        bottom: 0;
        z-index: 10;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        background: rgba(255, 255, 255, .95);
        backdrop-filter: blur(4px);
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 10px 14px;
        margin-top: 6px;
        box-shadow: 0 -2px 12px rgba(17, 24, 39, .06);
    }
</style>
@append

@section('js')
<script>
    $(document).ready(function() {
        $('.section-radio').on('change', function() {
            $('.lp-type-card').removeClass('selected');
            if ($(this).is(':checked')) {
                $(this).closest('label').find('.lp-type-card').addClass('selected');
                $('#selected-type-label').text('Selected: ' + $(this).closest('label').find('.lp-type-name').text());
            }
        });

        $('.group-pill').on('click', function() {
            $('.group-pill').removeClass('active');
            $(this).addClass('active');
            var group = $(this).data('group');
            $('.type-card-wrapper').toggle(true);
            if (group !== 'all') {
                $('.type-card-wrapper').not('[data-group="' + group + '"]').toggle(false);
            }
            fitLiveThumbs();
        });

        // ── Live thumbnails: lazy-load real renders, scaled to card width ──
        function fitLiveThumbs() {
            document.querySelectorAll('.lp-thumb-box').forEach(function(box) {
                if (box.clientWidth > 0) {
                    box.style.setProperty('--lp-scale', (box.clientWidth / 1200).toFixed(4));
                }
            });
        }
        fitLiveThumbs();
        window.addEventListener('resize', fitLiveThumbs);

        if ('IntersectionObserver' in window) {
            var lazyObs = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        var frame = entry.target;
                        frame.addEventListener('load', function() { frame.classList.add('is-loaded'); }, { once: true });
                        frame.src = frame.getAttribute('data-src');
                        observer.unobserve(frame);
                    }
                });
            }, { rootMargin: '200px' });
            document.querySelectorAll('.lp-live-thumb').forEach(function(f) { lazyObs.observe(f); });
        } else {
            document.querySelectorAll('.lp-live-thumb').forEach(function(f) {
                f.addEventListener('load', function() { f.classList.add('is-loaded'); }, { once: true });
                f.src = f.getAttribute('data-src');
            });
        }

        // ── Full-size preview modal ──
        $('.lp-zoom-btn').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            document.getElementById('lp-preview-title').textContent = $(this).data('preview-label') + ' — live preview';
            document.getElementById('lp-preview-frame').src = $(this).data('preview-url');
            document.getElementById('lp-preview-overlay').classList.add('is-open');
        });
        window.lpClosePreview = function() {
            document.getElementById('lp-preview-overlay').classList.remove('is-open');
            document.getElementById('lp-preview-frame').src = 'about:blank';
        };
        $('#lp-preview-overlay').on('click', function(e) {
            if (e.target === this) lpClosePreview();
        });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') lpClosePreview();
        });
    });
</script>
@stop
