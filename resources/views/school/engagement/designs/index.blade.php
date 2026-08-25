@extends('adminlte::page')

@section('title', 'Creatives')

@php
    // Category → soft chip colour (tpl-chip modifiers).
    $chipClass = [
        'birthday_card'   => 'is-amber',
        'festival_banner' => 'is-violet',
        'popup_card'      => 'is-blue',
        'story_card'      => 'is-green',
    ];
    $total = $counts->sum();
@endphp

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Creatives</h3>
        <small class="text-muted">Birthday cards, festival banners &amp; pop-ups for the parent &amp; staff apps</small>
    </div>
    <div class="tpl-head-actions">
        {{-- Clear entry to the ready-made design library (all categories, tabbed). --}}
        <a href="{{ route('school.engagement.designs.create', ['category' => 'birthday_card']) }}" class="btn tpl-btn-primary">
            <i class="fas fa-images mr-1"></i> Browse Templates
        </a>
        {{-- Start a blank canvas directly (a blank still needs a card type). --}}
        <div class="btn-group">
            <button type="button" class="btn tpl-btn-ghost dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-plus mr-1"></i> Blank
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach($labels as $key => $lbl)
                    <a class="dropdown-item" href="{{ route('school.engagement.designs.create', ['category' => $key, 'template_id' => 'scratch']) }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Category filter tabs (server-side, via ?category) --}}
<div class="mb-3 d-flex flex-wrap" style="gap:6px;">
    <a href="{{ route('school.engagement.designs.index') }}"
       class="tpl-pill {{ $activeCategory === 'all' ? 'active' : '' }}">
        All <span class="tpl-pill-count">{{ $total }}</span>
    </a>
    @foreach($labels as $key => $label)
        <a href="{{ route('school.engagement.designs.index', ['category' => $key]) }}"
           class="tpl-pill {{ $activeCategory === $key ? 'active' : '' }}">
            {{ $label }} <span class="tpl-pill-count">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<div class="row" id="engagement-cards-grid">
    @forelse($designs as $design)
    @php $thumb = $design->effective_thumbnail; @endphp
    <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
        <div class="tpl-manage-card h-100 d-flex flex-column">
            <div class="tpl-preview-box">
                <span class="tpl-designer-badge" title="Made with Canvas Designer"><i class="fas fa-magic"></i></span>
                @if($thumb)
                    <img src="{{ $thumb['url'] }}" alt="{{ $design->name }}"
                         style="width:100%; height:100%; object-fit:contain; cursor:zoom-in;"
                         onclick="openThumbnailPreview('{{ $thumb['url'] }}', '{{ e($design->name) }}', '{{ route('school.engagement.designs.edit', $design->id) }}', {{ $thumb['inherited'] ? 'true' : 'false' }})">
                    <div class="hover-zoom-icon"><i class="fas fa-search-plus"></i></div>
                    @if($thumb['inherited'])
                        <span class="badge thumbnail-inherited-badge" title="Preview from original design">
                            <i class="fas fa-camera mr-1"></i> Original preview
                        </span>
                    @endif
                @else
                    <div class="cd-empty-preview d-flex flex-column align-items-center justify-content-center h-100 text-muted">
                        <i class="fas fa-image fa-2x mb-2" style="color:#d1d5db;"></i>
                        <small>No preview yet</small>
                    </div>
                @endif
            </div>
            <div class="tpl-card-footer mt-auto">
                <div style="min-width:0;">
                    <div class="tpl-card-name text-truncate" title="{{ $design->name }}">{{ $design->name }}</div>
                    <span class="tpl-chip {{ $chipClass[$design->category] ?? 'is-muted' }}">
                        {{ $labels[$design->category] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', $design->category)) }}
                    </span>
                </div>
                <div class="tpl-card-actions">
                    <a href="{{ route('school.engagement.designs.preview', $design->id) }}" class="tpl-icon-btn" title="Preview &amp; download">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="{{ route('school.engagement.designs.edit', $design->id) }}" class="tpl-icon-btn" title="Open in Canvas Designer">
                        <i class="fas fa-pen"></i>
                    </a>
                    <form action="{{ route('school.engagement.designs.destroy', $design->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this design permanently?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="tpl-manage-card">
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-bullhorn"></i></div>
                <div class="tpl-empty-title">No creatives yet</div>
                <p class="tpl-empty-sub mb-4">
                    Design a birthday card, festival banner or app pop-up in the Canvas Designer.
                </p>
                <a href="{{ route('school.engagement.designs.create', ['category' => 'birthday_card']) }}" class="btn tpl-btn-primary">
                    <i class="fas fa-magic mr-1"></i> Create your first design
                </a>
            </div>
        </div>
    </div>
    @endforelse
</div>

@include('partials._thumbnail_preview_modal')
@stop
