@extends('adminlte::page')
@section('title', 'Website Builder')

@section('content_header')
    <div class="swb-page-head d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1><i class="fas fa-globe mr-2" style="color:var(--tpl-primary)"></i> Website Builder</h1>
            <p>Build your school's public website — no coding required.</p>
        </div>
        <div class="d-flex align-items-center" style="gap:8px">
            <a href="{{ url('/sw2/'.$school->slug) }}" target="_blank" class="btn swb-btn-ghost"><i class="fas fa-external-link-alt"></i> View Live Site</a>
            <a href="{{ route('school.website.settings.edit') }}" class="btn swb-btn"><i class="fas fa-cog"></i> Settings</a>
        </div>
    </div>
@stop

@section('content')
@include('school.website._tabs', ['activeTab' => 'overview'])
@include('school.website._flash')

{{-- Template CTA — the fast path to a complete site --}}
<a href="{{ route('school.website.templates.index') }}" class="swb-tplcta mb-3">
    <div class="swb-tplcta-ic"><i class="fas fa-magic"></i></div>
    <div style="flex:1">
        <h4 style="margin:0;font-weight:700">Start with a ready-made template</h4>
        <p style="margin:0;opacity:.9">Pick a professional design and get a complete multi-page website in one click — then customise anything.</p>
    </div>
    <span class="btn swb-btn-ghost" style="background:#fff;white-space:nowrap">Browse Templates <i class="fas fa-arrow-right ml-1"></i></span>
</a>

{{-- Status banner --}}
<div class="swb-banner {{ $stats['enabled'] ? 'is-live' : 'is-off' }} mb-3 d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h5 class="mb-1" style="font-weight:700;color:#111827">
            Website is
            @if($stats['enabled'])<span class="swb-badge swb-badge-live">● Live</span>
            @else<span class="swb-badge swb-badge-off">Disabled</span>@endif
            <span class="swb-badge swb-badge-mode ml-1">Mode: {{ ucfirst($stats['mode']) }}</span>
        </h5>
        <p class="mb-0" style="color:#6b7280">
            @unless($stats['enabled'])
                Turn the website on from <a href="{{ route('school.website.settings.edit') }}" style="color:var(--tpl-primary);font-weight:600">Settings</a> when you're ready to go live.
            @else
                Your website is publicly visible.
            @endunless
        </p>
    </div>
    <a href="{{ url('/sw2/'.$school->slug) }}" target="_blank" class="btn swb-btn-ghost mt-2 mt-md-0"><i class="fas fa-eye"></i> Preview</a>
</div>

{{-- Quick actions as premium stat tiles --}}
<div class="swb-stats mb-4">
    <a href="{{ route('school.website.pages.index') }}" class="swb-stat">
        <div class="swb-stat-ic"><i class="fas fa-file-alt"></i></div>
        <div><div class="swb-stat-num">{{ $stats['pages'] }}</div><div class="swb-stat-lbl">Pages</div></div>
    </a>
    <a href="{{ route('school.website.slides.index') }}" class="swb-stat">
        <div class="swb-stat-ic"><i class="fas fa-images"></i></div>
        <div><div class="swb-stat-num">{{ $stats['slides'] }}</div><div class="swb-stat-lbl">Hero Slides</div></div>
    </a>
    <a href="{{ route('school.website.pages.create') }}" class="swb-stat">
        <div class="swb-stat-ic"><i class="fas fa-plus"></i></div>
        <div><div class="swb-stat-num" style="font-size:1.05rem">New Page</div><div class="swb-stat-lbl">Add a page</div></div>
    </a>
    <a href="{{ route('school.website.settings.edit') }}" class="swb-stat">
        <div class="swb-stat-ic"><i class="fas fa-sliders-h"></i></div>
        <div><div class="swb-stat-num" style="font-size:1.05rem">Settings</div><div class="swb-stat-lbl">Colors &amp; branding</div></div>
    </a>
</div>

{{-- Make-it-yours checklist --}}
@php $checkDone = collect($checklist)->where('done', true)->count(); @endphp
<div class="swb-card mb-4">
    <div class="swb-card-head">
        <h3><i class="fas fa-tasks mr-1" style="color:var(--tpl-primary)"></i> Make It Yours</h3>
        <span class="swb-chip {{ $checkDone === count($checklist) ? 'swb-chip-green' : 'swb-chip-indigo' }}">{{ $checkDone }} / {{ count($checklist) }} done</span>
    </div>
    <div class="swb-check">
        @foreach($checklist as $item)
            <a href="{{ $item['url'] }}" class="swb-check-row {{ $item['done'] ? 'is-done' : '' }}">
                <span class="swb-check-ic">
                    @if($item['done'])<i class="fas fa-check-circle"></i>@else<i class="far fa-circle"></i>@endif
                </span>
                <span style="flex:1">
                    <strong>{{ $item['label'] }}</strong>
                    <small class="d-block text-muted">{{ $item['hint'] }}</small>
                </span>
                @unless($item['done'])<i class="fas fa-arrow-right swb-check-go"></i>@endunless
            </a>
        @endforeach
    </div>
</div>

{{-- Content editors --}}
<div class="swb-card mb-4">
    <div class="swb-card-head"><h3><i class="fas fa-folder-open mr-1" style="color:var(--tpl-primary)"></i> Manage Content</h3></div>
    <div class="swb-card-pad">
        <div class="d-flex flex-wrap" style="gap:10px">
            <a href="{{ route('school.website.nav.index') }}" class="btn swb-btn-ghost"><i class="fas fa-bars"></i> Navigation Menu</a>
            <a href="{{ route('school.website.slides.index') }}" class="btn swb-btn-ghost"><i class="fas fa-images"></i> Hero Slides</a>
            <a href="{{ route('school.website.facilities.index') }}" class="btn swb-btn-ghost"><i class="fas fa-building"></i> Facilities</a>
            <a href="{{ route('school.website.testimonials.index') }}" class="btn swb-btn-ghost"><i class="fas fa-quote-right"></i> Testimonials</a>
            <a href="{{ route('school.website.disclosure.edit') }}" class="btn swb-btn-ghost"><i class="fas fa-clipboard-check"></i> CBSE Disclosure</a>
        </div>
    </div>
</div>

{{-- Pages list --}}
<div class="swb-card">
    <div class="swb-card-head">
        <h3><i class="fas fa-file-alt mr-1" style="color:var(--tpl-primary)"></i> Your Pages</h3>
        <a href="{{ route('school.website.pages.create') }}" class="btn swb-btn"><i class="fas fa-plus"></i> New Page</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr style="background:#f9fafb"><th class="border-0">Page</th><th class="border-0">Type</th><th class="border-0">Status</th><th class="border-0 text-right">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                    <tr>
                        <td class="align-middle"><strong style="color:#111827">{{ $page->title }}</strong> <span class="text-muted small">/{{ $page->slug }}</span></td>
                        <td class="align-middle"><span class="swb-chip swb-chip-gray">{{ ucfirst($page->type) }}</span></td>
                        <td class="align-middle">
                            @if($page->is_published)<span class="swb-chip swb-chip-green">Published</span>
                            @else<span class="swb-chip swb-chip-gray">Draft</span>@endif
                        </td>
                        <td class="align-middle text-right">
                            <a href="{{ route('school.website.pages.edit', $page->id) }}" class="swb-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="swb-empty"><i class="fas fa-file-alt d-block"></i>No pages yet. <a href="{{ route('school.website.pages.create') }}" style="color:var(--tpl-primary);font-weight:600">Create your first page</a>.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swb-tplcta{display:flex;align-items:center;gap:18px;padding:20px 24px;border-radius:14px;color:#fff;text-decoration:none;background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));box-shadow:0 10px 30px color-mix(in srgb, var(--tpl-primary) 28%, transparent);transition:.18s}
    .swb-tplcta:hover{color:#fff;transform:translateY(-2px);box-shadow:0 16px 40px color-mix(in srgb, var(--tpl-primary) 36%, transparent)}
    .swb-tplcta-ic{width:52px;height:52px;border-radius:13px;background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:1.4rem;flex-shrink:0}
    .swb-check{padding:6px 10px 10px}
    .swb-check-row{display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:12px;color:#111827;transition:.15s}
    .swb-check-row:hover{background:#f9fafb;text-decoration:none;color:#111827}
    .swb-check-ic{font-size:1.2rem;color:#9ca3af}
    .swb-check-row.is-done .swb-check-ic{color:#10b981}
    .swb-check-row.is-done strong{color:#6b7280;text-decoration:line-through;text-decoration-color:#d1d5db}
    .swb-check-go{color:var(--tpl-primary);opacity:0;transition:.15s}
    .swb-check-row:hover .swb-check-go{opacity:1}
</style>
@stop
