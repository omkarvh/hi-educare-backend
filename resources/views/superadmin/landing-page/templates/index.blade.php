@extends('adminlte::page')
@section('title', 'Landing Page Templates')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-code mr-2"></i> Landing Page Templates</h1>
        <div>
            <a href="{{ route('superadmin.landingpage.index') }}" class="btn btn-secondary">
                <i class="fas fa-puzzle-piece mr-1"></i> Section Builder
            </a>
            <a href="{{ route('superadmin.landingpage.templates.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> New Template
            </a>
        </div>
    </div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])


{{-- MODE TOGGLE CARD --}}
<div class="card card-outline {{ $landingMode === 'template' ? 'card-success' : 'card-info' }}">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mb-1">
                    <i class="fas fa-toggle-on mr-2"></i>
                    Landing Page Mode:
                    @if($landingMode === 'template')
                        <span class="badge badge-success badge-lg p-2">Full HTML Template</span>
                    @else
                        <span class="badge badge-info badge-lg p-2">Section Builder (Drag & Drop)</span>
                    @endif
                </h5>
                <p class="text-muted mb-0">
                    @if($landingMode === 'template')
                        Your custom HTML template is live. Visitors see the full template (header to footer).
                    @else
                        The section builder is active. Visitors see the dynamic sections you configured.
                    @endif
                </p>
            </div>
            <div class="col-md-4 text-right">
                @if($landingMode === 'template')
                    <form action="{{ route('superadmin.landingpage.templates.switch_mode') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="mode" value="sections">
                        <button type="submit" class="btn btn-outline-info">
                            <i class="fas fa-puzzle-piece mr-1"></i> Switch to Section Builder
                        </button>
                    </form>
                @else
                    <form action="{{ route('superadmin.landingpage.templates.switch_mode') }}" method="POST" class="d-inline">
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

{{-- IMPORT CARD --}}
<div class="card card-outline card-warning collapsed-card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-import mr-2"></i> Quick Import</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted">Import the bundled <code>school-erp-landing.html</code> template from the <code>devx/</code> directory as a ready-to-use template.</p>
        <form action="{{ route('superadmin.landingpage.templates.import') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-warning">
                <i class="fas fa-file-import mr-1"></i> Import school-erp-landing.html
            </button>
        </form>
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
                <p class="text-muted">Create a new template or import the bundled one to get started.</p>
                <a href="{{ route('superadmin.landingpage.templates.create') }}" class="btn btn-primary">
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
                            <a href="{{ route('superadmin.landingpage.templates.edit', $template->id) }}" class="btn btn-sm btn-info" title="Edit">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </a>
                            @if(!$template->is_active)
                                <form action="{{ route('superadmin.landingpage.templates.activate', $template->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                        <i class="fas fa-bolt mr-1"></i> Activate
                                    </button>
                                </form>
                                <form action="{{ route('superadmin.landingpage.templates.destroy', $template->id) }}" method="POST" class="d-inline">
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
