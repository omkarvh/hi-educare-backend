@extends('adminlte::page')

@section('title', 'Sitemap Generator')

@section('content_header')
    <h1>
        Sitemap Generator
        <form action="{{ route('superadmin.sitemap.generate-now') }}" method="POST" class="d-inline float-right">
            @csrf
            <button type="submit" class="btn btn-success"><i class="fas fa-sync-alt"></i> GENERATE XML NOW</button>
        </form>
    </h1>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

{{-- Sitemap Status Card --}}
<div class="card card-primary card-outline mb-4">
    <div class="card-body">
        <h5 class="mb-2"><strong>Sitemap Status</strong></h5>
        @if($sitemapExists && $lastGenerated)
            <p class="mb-0">
                <span class="badge badge-success"><i class="fas fa-check-circle"></i> Generated</span>
                <span class="ml-2 text-muted">Last updated: {{ \Carbon\Carbon::parse($lastGenerated)->diffForHumans() }}</span>
                <a href="{{ route('superadmin.sitemap.view-xml') }}" target="_blank" class="ml-3"><i class="fas fa-external-link-alt"></i> View XML</a>
                <a href="{{ url('/sitemap.xml') }}" target="_blank" class="ml-3"><i class="fas fa-globe"></i> Public URL</a>
            </p>
        @else
            <p class="mb-0">
                <span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> Not Generated Yet</span>
                <span class="ml-2 text-muted">Click "Generate XML Now" to create your sitemap.</span>
            </p>
        @endif
    </div>
</div>

{{-- Configuration Form --}}
<form action="{{ route('superadmin.sitemap.save-and-generate') }}" method="POST">
    @csrf
    <div class="card card-primary card-outline">
        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th style="width: 200px;">CONTENT TYPE</th>
                        <th style="width: 100px;" class="text-center">ENABLE</th>
                        <th style="width: 200px;">URL PREFIX</th>
                        <th style="width: 150px;">PRIORITY (0.1 - 1.0)</th>
                        <th style="width: 150px;">FREQUENCY</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($configs as $config)
                    <tr>
                        <td>
                            <strong>{{ $config->label }}</strong>
                            <br><small class="text-muted">{{ $config->content_type }}</small>
                        </td>
                        <td class="text-center align-middle">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox"
                                       class="custom-control-input"
                                       id="enable_{{ $config->id }}"
                                       name="configs[{{ $config->id }}][is_enabled]"
                                       value="1"
                                       {{ $config->is_enabled ? 'checked' : '' }}>
                                <label class="custom-control-label" for="enable_{{ $config->id }}"></label>
                            </div>
                        </td>
                        <td>
                            <input type="text"
                                   name="configs[{{ $config->id }}][url_prefix]"
                                   class="form-control form-control-sm"
                                   value="{{ $config->url_prefix }}"
                                   placeholder="e.g. blog">
                            <small class="text-muted">Example: /{{ $config->url_prefix ?: 'slug' }}/post-slug</small>
                        </td>
                        <td>
                            <select name="configs[{{ $config->id }}][priority]" class="form-control form-control-sm">
                                @foreach($priorityOptions as $val => $label)
                                    <option value="{{ $val }}" {{ number_format((float)$config->priority, 1) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="configs[{{ $config->id }}][frequency]" class="form-control form-control-sm">
                                @foreach($frequencyOptions as $val => $label)
                                    <option value="{{ $val }}" {{ $config->frequency == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Save Configuration & Generate
            </button>
        </div>
    </div>
</form>

{{-- Robots.txt Info --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-robot mr-2"></i>robots.txt (Auto-Managed)</h3></div>
    <div class="card-body">
        <p class="text-muted mb-2">Your <code>robots.txt</code> is dynamically generated and automatically includes the sitemap URL. Preview it here:</p>
        <a href="{{ url('/robots.txt') }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fas fa-external-link-alt"></i> View robots.txt</a>
    </div>
</div>
@stop
