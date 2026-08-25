@extends('adminlte::page')

@section('title', 'Template Library')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0"><i class="fas fa-images mr-2 text-muted"></i>Template Library</h3>
        <small class="text-muted">Pick a ready-made {{ strtolower($label) }} design to customise — or start from a blank canvas</small>
    </div>
    <a href="{{ route('school.engagement.designs.index', ['category' => $category]) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-chevron-left mr-1"></i> Back to Creatives
    </a>
</div>
@stop

@section('content')
{{-- Category switcher --}}
<div class="mb-3 d-flex flex-wrap align-items-center" style="gap:6px;">
    <span class="text-muted mr-1" style="font-size:12px;">Category:</span>
    @foreach($labels as $key => $lbl)
        <a href="{{ route('school.engagement.designs.create', ['category' => $key]) }}"
           class="tpl-pill {{ $category === $key ? 'active' : '' }}">{{ $lbl }}</a>
    @endforeach
</div>

<div class="row">
    {{-- Start blank --}}
    <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
        <a href="{{ route('school.engagement.designs.create', ['category' => $category, 'template_id' => 'scratch']) }}"
           class="tpl-manage-card h-100 d-flex flex-column text-decoration-none" style="min-height:320px;">
            <div class="tpl-empty d-flex flex-column align-items-center justify-content-center flex-grow-1">
                <div class="tpl-empty-ico"><i class="fas fa-plus"></i></div>
                <div class="tpl-empty-title">Start from blank</div>
                <div class="tpl-empty-sub">Design it yourself in the canvas</div>
            </div>
        </a>
    </div>

    @forelse($gallery as $tpl)
    <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
        <a href="{{ route('school.engagement.designs.create', ['category' => $category, 'template_id' => $tpl->id]) }}"
           class="tpl-manage-card h-100 d-flex flex-column text-decoration-none">
            <div class="tpl-preview-box">
                <span class="tpl-designer-badge" title="Canvas design"><i class="fas fa-magic"></i></span>
                @if($tpl->thumbnail_url)
                    <img src="{{ $tpl->thumbnail_url }}" alt="{{ $tpl->name }}"
                         style="width:100%; height:100%; object-fit:contain;">
                    <div class="hover-zoom-icon"><i class="fas fa-arrow-pointer"></i></div>
                @else
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                        <i class="fas fa-image fa-2x" style="color:#d1d5db;"></i>
                    </div>
                @endif
            </div>
            <div class="tpl-card-footer mt-auto">
                <div class="tpl-card-name text-truncate" title="{{ $tpl->name }}">{{ $tpl->name }}</div>
                <span class="tpl-chip is-indigo"><i class="fas fa-hand-pointer mr-1"></i>Use</span>
            </div>
        </a>
    </div>
    @empty
    <div class="col-12">
        <div class="tpl-banner">
            <i class="fas fa-info-circle"></i> No ready {{ strtolower($label) }} designs yet — start from a blank canvas.
        </div>
    </div>
    @endforelse
</div>
@stop
