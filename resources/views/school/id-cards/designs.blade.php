@extends('adminlte::page')

@section('title', 'Card Designs')

@section('content_header')@stop

@section('content')
@include('school.id-cards._header', ['activeTab' => 'designs'])
@include('school.partials._alerts')

@php
    $shelves = [
        [
            'title' => 'Student Card Designs',
            'icon' => 'fa-user-graduate',
            'items' => $studentDesigns,
            'print' => 'school.id-cards.students',
            'chip' => 'is-student',
            'chipLabel' => 'Student',
        ],
        [
            'title' => 'Staff Card Designs',
            'icon' => 'fa-id-badge',
            'items' => $staffDesigns,
            'print' => 'school.id-cards.staff',
            'chip' => 'is-staff',
            'chipLabel' => 'Staff',
        ],
    ];
@endphp

@foreach($shelves as $shelf)
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas {{ $shelf['icon'] }}"></i> {{ $shelf['title'] }}</div>
        <div><span class="tpl-chip is-indigo">{{ $shelf['items']->count() }}</span></div>
    </div>
    <div class="tpl-card-body">
        <div class="row">
            @forelse($shelf['items'] as $design)
            @php
                $thumb = $design->effective_thumbnail;
                $sample = $thumb ? null : \App\Support\CardPreviewHtml::sample($design->content);
                $size = ($design->card_width_mm && $design->card_height_mm)
                    ? rtrim(rtrim(number_format((float) $design->card_width_mm, 1), '0'), '.')
                      . ' × ' . rtrim(rtrim(number_format((float) $design->card_height_mm, 1), '0'), '.') . ' mm'
                    : null;
                $twoSided = $design->back_content || $design->back_content_json;
            @endphp
            <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
                <div class="tpl-manage-card h-100 d-flex flex-column">
                    {{-- Preview: saved thumbnail, else the design's own markup --}}
                    <div class="tpl-preview-box">
                        @if($design->editor_type === 'fabric')
                            <span class="tpl-designer-badge" title="Made with Canvas Designer"><i class="fas fa-magic"></i></span>
                        @endif

                        @if($thumb)
                            <img src="{{ $thumb['url'] }}" alt="{{ $design->name }}"
                                 style="width:100%; height:100%; object-fit:contain;">
                            @if($thumb['inherited'])
                                <span class="badge thumbnail-inherited-badge" title="Preview from the original template">
                                    <i class="fas fa-camera mr-1"></i> Original preview
                                </span>
                            @endif
                        @elseif($sample)
                            <iframe class="lazy-iframe"
                                    data-srcdoc="{!! htmlspecialchars($sample, ENT_QUOTES, 'UTF-8') !!}"
                                    frameborder="0" scrolling="no"></iframe>
                        @else
                            <div class="idc-noimg"><i class="far fa-image"></i><span>No preview</span></div>
                        @endif
                    </div>

                    {{-- Footer: name + facts, icon-only actions --}}
                    <div class="tpl-card-footer mt-auto">
                        <div style="min-width:0;">
                            <div class="tpl-card-name text-truncate" title="{{ $design->name }}">{{ $design->name }}</div>
                            <div>
                                <span class="tpl-type-chip {{ $shelf['chip'] }}">{{ $shelf['chipLabel'] }}</span>
                                @if($size)
                                    <span class="tpl-card-meta ml-1">{{ $size }}</span>
                                @else
                                    <span class="tpl-type-chip is-muted ml-1" title="Falls back to CR80 portrait when printing">Size not set</span>
                                @endif
                                @if($twoSided)
                                    <span class="tpl-card-meta ml-1" title="This design has a back side">· two-sided</span>
                                @endif
                            </div>
                        </div>
                        <div class="tpl-card-actions">
                            <a href="{{ route($shelf['print'], ['template_id' => $design->id]) }}" class="tpl-icon-btn" title="Print cards with this design">
                                <i class="fas fa-print"></i>
                            </a>
                            @can('certificates.template.manage')
                            <a href="{{ route('school.certificate-templates.edit', $design->id) }}" class="tpl-icon-btn"
                               title="{{ $design->editor_type === 'fabric' ? 'Open in Canvas Designer' : 'Edit' }}">
                                <i class="fas fa-pen"></i>
                            </a>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center text-muted py-4">
                <i class="fas fa-palette fa-2x mb-2 d-block"></i>
                No designs here yet.
                <a href="{{ route('school.certificate-templates.create', ['category' => 'id_card']) }}">Pick a ready-made design</a>
                or build your own in the Canvas Designer.
            </div>
            @endforelse
        </div>
    </div>
    <div class="tpl-card-foot">
        <a href="{{ route('school.certificate-templates.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-folder-open mr-1"></i>All Templates
        </a>
        <a href="{{ route('school.certificate-templates.create', ['category' => 'id_card']) }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i>Add a Design
        </a>
    </div>
</div>
@endforeach
@stop

@section('css')
<style>
    /* Cards are a bit shorter here than in the Templates library — these are
       hand-sized cards, not A4 certificates. */
    .tpl-preview-box { height: 210px; }
    .idc-noimg {
        position: absolute; inset: 0;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        color: #9ca3af; font-size: .78rem;
    }
    .idc-noimg i { font-size: 1.8rem; margin-bottom: 6px; }
</style>
@stop

@section('js')
<script>
$(function () {
    // Render the fallback previews only as they scroll into view — a shelf of
    // iframes all rendering at once is a visible stall.
    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var iframe = entry.target;
                var srcdoc = iframe.getAttribute('data-srcdoc');
                if (srcdoc) {
                    iframe.setAttribute('srcdoc', srcdoc);
                    iframe.removeAttribute('data-srcdoc');
                }
                observer.unobserve(iframe);
            });
        });
        document.querySelectorAll('.lazy-iframe').forEach(function (f) { obs.observe(f); });
    } else {
        $('.lazy-iframe').each(function () { $(this).attr('srcdoc', $(this).data('srcdoc')); });
    }
});
</script>
@stop
