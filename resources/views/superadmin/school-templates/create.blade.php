@extends('adminlte::page')

@section('title', isset($template) ? 'Edit Template' : 'Create Template')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <div>
        <h1 class="fw-bold">
            <i class="fas fa-{{ isset($template) ? 'edit' : 'plus-circle' }} me-2 text-primary"></i>
            {{ isset($template) ? 'Edit Template' : 'Create Template' }}
        </h1>
    </div>
    <a href="{{ route('superadmin.school-templates.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back
    </a>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<div class="row">
    <div class="col-12">
            <form action="{{ isset($template) ? route('superadmin.school-templates.update', $template) : route('superadmin.school-templates.store') }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @if(isset($template)) @method('PUT') @endif

                <div class="row g-4">
                    {{-- Basic Info --}}
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-header"><h5 class="mb-0 fw-bold">Template Details</h5></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Template Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                               value="{{ old('name', $template->name ?? '') }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Slug <span class="text-danger">*</span></label>
                                        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror"
                                               value="{{ old('slug', $template->slug ?? '') }}" required
                                               pattern="[a-z0-9_]+" title="Lowercase letters, numbers, underscores only">
                                        <small class="text-muted">Blade view folder name (e.g., modern_academy)</small>
                                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Description</label>
                                        <textarea name="description" class="form-control" rows="3">{{ old('description', $template->description ?? '') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Thumbnail Image</label>
                                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                                        @if(isset($template) && $template->thumbnail)
                                            <img src="{{ \App\Support\Media::url($template->thumbnail) }}" class="mt-2 rounded" style="height: 80px;">
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Status</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive"
                                                   {{ old('is_active', $template->is_active ?? true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="isActive">Active — visible to school admins</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Color Presets --}}
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header"><h5 class="mb-0 fw-bold">Color Presets</h5></div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">Define color presets as JSON array. Each preset: <code>{name, primary, secondary, accent, bg_mode}</code></p>
                                <textarea name="color_presets" class="form-control font-monospace" rows="10" style="font-size: 0.82rem;">{{ old('color_presets', json_encode($template->color_presets ?? [['name' => 'Default', 'primary' => '#1a56db', 'secondary' => '#6b7280', 'accent' => '#f59e0b', 'bg_mode' => 'light']], JSON_PRETTY_PRINT)) }}</textarea>
                                @error('color_presets')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="card shadow-sm mt-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold">Default Sections</h5></div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">JSON array of section slugs in default display order.</p>
                                <textarea name="default_sections" class="form-control font-monospace" rows="5" style="font-size: 0.82rem;">{{ old('default_sections', json_encode($template->default_sections ?? ['hero','about','notices','events','gallery','contact'], JSON_PRETTY_PRINT)) }}</textarea>
                                @error('default_sections')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="fas fa-save me-2"></i> {{ isset($template) ? 'Update Template' : 'Create Template' }}
                    </button>
                </div>
        </div>
    </div>
</div>
@stop
