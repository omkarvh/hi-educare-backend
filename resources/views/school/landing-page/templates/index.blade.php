@extends('adminlte::page')
@section('title', 'Full HTML Templates')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="fas fa-code mr-2"></i> Full HTML Templates</h1>
            <p class="text-muted mb-0">Create and manage custom HTML landing pages for your school website</p>
        </div>
        <div>
            <a href="{{ route('school.landing-page.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back to Website Settings
            </a>
            <a href="{{ route('school.landing-page.templates.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> New Template
            </a>
        </div>
    </div>
@stop

@section('content')

{{-- MODE TOGGLE CARD --}}
<div class="card card-outline {{ $websiteMode === 'template' ? 'card-success' : 'card-info' }}">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mb-1">
                    <i class="fas fa-toggle-on mr-2"></i>
                    Website Mode:
                    @if($websiteMode === 'template')
                        <span class="badge badge-success badge-lg p-2">Full HTML Template</span>
                    @else
                        <span class="badge badge-info badge-lg p-2">Theme-Based (Blade Themes)</span>
                    @endif
                </h5>
                <p class="text-muted mb-0">
                    @if($websiteMode === 'template')
                        Your custom HTML template is live. Visitors see the full template (header to footer).
                    @else
                        The selected theme is active. Visitors see the themed layout with your configured sections.
                    @endif
                </p>
            </div>
            <div class="col-md-4 text-right">
                @if($websiteMode === 'template')
                    <form action="{{ route('school.landing-page.templates.switch_mode') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="mode" value="theme">
                        <button type="submit" class="btn btn-outline-info">
                            <i class="fas fa-palette mr-1"></i> Switch to Theme Mode
                        </button>
                    </form>
                @else
                    <form action="{{ route('school.landing-page.templates.switch_mode') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="mode" value="template">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-code mr-1"></i> Switch to Template Mode
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- TEMPLATES LIST --}}
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-layer-group mr-2"></i> Saved Templates ({{ $templates->count() }})</h3>
    </div>
    <div class="card-body p-0">
        @if($templates->isEmpty())
            <div class="text-center py-5">
                <div class="display-4 text-muted mb-3"><i class="fas fa-file-code"></i></div>
                <h5 class="text-muted">No templates yet</h5>
                <p class="text-muted">Create a custom HTML template to fully control your school website design.</p>
                <a href="{{ route('school.landing-page.templates.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus mr-1"></i> Create Template
                </a>
            </div>
        @else
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 40px">Status</th>
                        <th>Template Name</th>
                        <th>Description</th>
                        <th>Last Updated</th>
                        <th style="width: 280px" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($templates as $template)
                    <tr class="{{ $template->is_active ? 'table-success' : '' }}">
                        <td class="text-center align-middle">
                            @if($template->is_active)
                                <span class="badge badge-success p-2" title="Active"><i class="fas fa-check-circle"></i></span>
                            @else
                                <span class="badge badge-secondary p-2" title="Inactive"><i class="far fa-circle"></i></span>
                            @endif
                        </td>
                        <td class="align-middle">
                            <strong>{{ $template->name }}</strong>
                            <br><small class="text-muted">{{ $template->slug }}</small>
                        </td>
                        <td class="align-middle">
                            <small class="text-muted">{{ Str::limit($template->description, 80) }}</small>
                        </td>
                        <td class="align-middle">
                            <small>{{ $template->updated_at->diffForHumans() }}</small>
                        </td>
                        <td class="text-center align-middle">
                            <a href="{{ route('school.landing-page.templates.edit', $template->id) }}" class="btn btn-sm btn-info" title="Edit">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </a>
                            @if(!$template->is_active)
                                <form action="{{ route('school.landing-page.templates.activate', $template->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                        <i class="fas fa-bolt mr-1"></i> Activate
                                    </button>
                                </form>
                                <form action="{{ route('school.landing-page.templates.destroy', $template->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this template?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="btn btn-sm btn-outline-success disabled"><i class="fas fa-check mr-1"></i> Active</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

@stop
