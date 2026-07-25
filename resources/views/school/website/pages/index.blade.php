@extends('adminlte::page')
@section('title', 'Website Pages')

@section('content_header')
    <div class="swb-page-head d-flex flex-wrap align-items-center justify-content-between">
        <div><h1><i class="fas fa-file-alt mr-2" style="color:var(--tpl-primary)"></i> Pages</h1><p>Every page on your school website.</p></div>
        <div class="d-flex align-items-center" style="gap:8px">
            <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="{{ route('school.website.pages.create') }}" class="btn swb-btn"><i class="fas fa-plus"></i> New Page</a>
        </div>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="swb-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr style="background:#f9fafb"><th class="border-0">Page</th><th class="border-0">Type</th><th class="border-0">Sections</th><th class="border-0">In Nav</th><th class="border-0">Status</th><th class="border-0 text-right">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                    <tr>
                        <td class="align-middle"><strong style="color:#111827">{{ $page->title }}</strong><br><span class="text-muted small">/{{ $page->slug }}</span></td>
                        <td class="align-middle"><span class="swb-chip swb-chip-gray">{{ ucfirst($page->type) }}</span></td>
                        <td class="align-middle">{{ $page->sections_count }}</td>
                        <td class="align-middle">@if($page->show_in_nav)<i class="fas fa-check text-success"></i>@else<i class="fas fa-minus text-muted"></i>@endif</td>
                        <td class="align-middle">
                            @if($page->is_published)<span class="swb-chip swb-chip-green">Published</span>
                            @else<span class="swb-chip swb-chip-gray">Draft</span>@endif
                        </td>
                        <td class="align-middle text-right">
                            <a href="{{ route('school.website.pages.edit', $page->id) }}" class="swb-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                            @if($page->type !== 'home')
                                <form action="{{ route('school.website.pages.destroy', $page->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this page and all its sections?')">
                                    @csrf @method('DELETE')
                                    <button class="swb-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="swb-empty"><i class="fas fa-file-alt d-block"></i>No pages yet.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
    @include('school.website._styles')
@stop
