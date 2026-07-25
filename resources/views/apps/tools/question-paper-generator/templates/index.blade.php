@extends('adminlte::page')
@section('title', 'PDF Templates')
@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-palette mr-2"></i>PDF Templates</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li>
            <li class="breadcrumb-item active">Templates</li>
        </ol>
    </div>
</div>
@stop

@section('content')
<a href="{{ route('school.apps.qpg.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to QPG</a>

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-paint-brush mr-1"></i> Available Templates</h3>
        <div class="card-tools">
            <a href="{{ route('school.apps.qpg.templates.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> New Template</a>
        </div>
    </div>
    <div class="card-body">
        @if($templates->isEmpty())
            <div class="text-center text-muted py-4">
                <i class="fas fa-palette fa-3x mb-3 d-block"></i>
                <p>No templates yet. The system will use default formatting.</p>
                <a href="{{ route('school.apps.qpg.templates.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Create Your First Template</a>
            </div>
        @else
            <div class="row">
                @foreach($templates as $t)
                    @php
                        $colors = $t->config['colors'] ?? ['header_bg' => '#1a3c5e', 'header_text' => '#fff'];
                        $typo = $t->config['typography'] ?? ['font_family' => 'Times New Roman', 'question_font_size' => 11];
                        $isSystem = $t->school_id === null;
                    @endphp
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 {{ $t->is_default ? 'card-outline card-success' : '' }}">
                            {{-- Template Preview Strip --}}
                            <div style="background: {{ $colors['header_bg'] }}; color: {{ $colors['header_text'] }}; padding: 15px 20px; border-radius: 3px 3px 0 0;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        @php $school = auth()->user()->school; @endphp
                                        @if($school && $school->logo)
                                            <img src="{{ \App\Support\Media::url($school->logo) }}" alt="Logo" style="max-height:35px; max-width:35px; border-radius:3px; margin-right:10px;">
                                        @else
                                            <i class="fas fa-school mr-2"></i>
                                        @endif
                                        <div>
                                            <strong>{{ Str::limit($school->name ?? 'School Name', 25) }}</strong>
                                            <br><small>Subject — Class | Max Marks: 80</small>
                                        </div>
                                    </div>
                                    <i class="fas fa-file-alt fa-2x" style="opacity: 0.4;"></i>
                                </div>
                            </div>
                            {{-- Mini preview body --}}
                            <div style="padding: 10px 15px; background: #fafafa; border-bottom: 1px solid #eee; font-size: 9px; font-family: {{ $typo['font_family'] }}; color: {{ $colors['body_text'] ?? '#000' }};">
                                <div style="background: {{ $colors['section_divider'] ?? '#1a3c5e' }}; color: #fff; padding: 2px 6px; margin-bottom: 4px; font-size: 8px; font-weight: bold;">Section A — MCQ</div>
                                <div style="margin-left: 5px;">Q1. Sample question text here... <span style="color: #999; float: right;">[1]</span></div>
                                <div style="margin-left: 15px; color: #666;">(a) Option A &nbsp; (b) Option B &nbsp; (c) Option C &nbsp; (d) Option D</div>
                            </div>

                            <div class="card-body">
                                <h5 class="card-title font-weight-bold">
                                    {{ $t->name }}
                                    @if($t->is_default) <span class="badge badge-success ml-1">Default</span> @endif
                                    @if($isSystem) <span class="badge badge-secondary ml-1">System</span> @else <span class="badge badge-primary ml-1">Custom</span> @endif
                                </h5>
                                <p class="card-text text-muted small mb-2">
                                    <i class="fas fa-font mr-1"></i> {{ $typo['font_family'] }}, {{ $typo['question_font_size'] }}pt
                                    &nbsp;|&nbsp;
                                    <i class="fas fa-text-height mr-1"></i> {{ ucwords(str_replace('_', ' ', $t->style_type)) }}
                                </p>
                                <div class="d-flex flex-wrap mb-2" style="gap: 4px;">
                                    <span class="badge badge-light border" title="Header Color">
                                        <span style="display:inline-block; width:10px; height:10px; background:{{ $colors['header_bg'] }}; border-radius:2px;"></span> Header
                                    </span>
                                    <span class="badge badge-light border" title="Section Color">
                                        <span style="display:inline-block; width:10px; height:10px; background:{{ $colors['section_divider'] ?? $colors['header_bg'] }}; border-radius:2px;"></span> Section
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer bg-white">
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <a href="{{ route('school.apps.qpg.templates.preview', $t) }}" class="btn btn-outline-info" title="Preview">
                                        <i class="fas fa-eye mr-1"></i> Preview
                                    </a>
                                    <a href="{{ route('school.apps.qpg.templates.edit', $t) }}" class="btn btn-outline-warning" title="{{ $isSystem ? 'Customize (Clone)' : 'Edit' }}">
                                        <i class="fas fa-edit mr-1"></i> {{ $isSystem ? 'Customize' : 'Edit' }}
                                    </a>
                                    @if(!$isSystem)
                                        <form method="POST" action="{{ route('school.apps.qpg.templates.destroy', $t) }}" style="display:inline" onsubmit="return confirm('Delete this template?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" title="Delete" style="border-radius: 0 3px 3px 0;">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@stop
