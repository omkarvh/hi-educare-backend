@extends('adminlte::page')

@section('title', 'School Website Settings')

@section('css')
<style>
.template-preview-container {
    height: 260px;
    overflow: hidden;
    position: relative;
    background: #f8fafc;
}
.template-preview-image {
    width: 100%;
    height: auto !important;
    display: block;
    transition: transform 6s ease-in-out !important;
    transform: translateY(0);
    transform-origin: top;
}
.template-card:hover .template-preview-image {
    transform: translateY(calc(-100% + 260px));
}
.sw-oldnotice{display:flex;align-items:center;gap:18px;padding:18px 22px;margin-bottom:20px;border-radius:14px;background:linear-gradient(135deg,var(--tpl-primary-soft),var(--tpl-primary-soft));border:1px solid var(--tpl-primary-border)}
.sw-oldnotice-ic{width:46px;height:46px;flex-shrink:0;border-radius:12px;background:var(--tpl-primary);color:#fff;display:grid;place-items:center;font-size:1.25rem}
.sw-oldnotice-body{flex:1;min-width:0}
.sw-oldnotice-body h5{margin:0 0 4px;font-weight:700;color:#312e81}
.sw-oldnotice-body p{margin:0;color:var(--tpl-primary-deep);font-size:.9rem;line-height:1.5}
.sw-oldnotice-cta{flex-shrink:0;white-space:nowrap}
@media (max-width:768px){.sw-oldnotice{flex-direction:column;align-items:flex-start}.sw-oldnotice-cta{width:100%;text-align:center}}
</style>
{{-- Carries .swb-tabs so this advanced page wears the same module tab bar. --}}
@include('school.website._styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h1 class="fw-bold"><i class="fas fa-code me-2 text-primary"></i>Website (Full HTML)</h1>
        <p class="text-muted mb-0">Advanced raw-HTML setup. Most schools should use the <a href="{{ route('school.website.dashboard') }}">Website Builder</a> instead.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('school.landing-page.templates.index') }}" class="btn btn-outline-primary">
            <i class="fas fa-code me-1"></i> Full HTML Templates
        </a>
        @if($config->exists)
        <a href="{{ route('school.website.slug', $school->slug) }}" target="_blank" class="btn btn-outline-success">
            <i class="fas fa-external-link-alt me-1"></i> Preview Website
        </a>
        @endif
    </div>
</div>
@stop

@section('content')
@include('school.website._tabs', ['activeTab' => 'fullhtml'])
<div class="row">
    <div class="col-12">
            {{-- Steer schools to the new Website Builder. This legacy page stays
                 available for the advanced "Full HTML" workflow only. --}}
            <div class="sw-oldnotice">
                <div class="sw-oldnotice-ic"><i class="fas fa-magic"></i></div>
                <div class="sw-oldnotice-body">
                    <h5>There's a new Website Builder <span class="badge bg-primary ms-1">Recommended</span></h5>
                    <p>
                        Most schools should build their site with the new drag-and-drop
                        <strong>Website Builder</strong> — pages, sections, hero slides, facilities and more, no coding.
                        This older page is now only for the advanced <strong>Full HTML</strong> setup.
                    </p>
                </div>
                <a href="{{ route('school.website.dashboard') }}" class="btn btn-primary sw-oldnotice-cta">
                    <i class="fas fa-arrow-right me-1"></i> Open Website Builder
                </a>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif

            @if(!$school->custom_domain)
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Custom Domain Required:</strong> The school website feature requires a custom domain to be configured.
                Please set up your custom domain in <a href="{{ route('school.settings.index') }}">School Settings</a> first.
            </div>
            @elseif($school->domain_status !== 'active')
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Domain Verification Pending:</strong> Your custom domain ({{ $school->custom_domain }}) is currently marked as <b>{{ ucfirst($school->domain_status) }}</b> by the SuperAdmin. The public website will only be accessible once the domain is Active.
            </div>
            @endif

            <form action="{{ route('school.landing-page.update') }}" method="POST" enctype="multipart/form-data" id="landingPageForm">
                @csrf
                @method('PUT')

                {{-- Enable Toggle --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="fw-bold mb-1"><i class="fas fa-power-off me-2 text-success"></i>Enable School Website</h5>
                                <p class="text-muted mb-0">When enabled, visitors to your custom domain will see a public landing page instead of the login page.</p>
                                <p class="text-muted small mb-0 mt-1"><i class="fas fa-info-circle me-1"></i>Only one website can be live at a time. Turning this on will turn off the new <strong>Website Builder</strong>.</p>
                                @if(!empty($builderLive))
                                    <div class="alert alert-warning py-2 px-3 mb-0 mt-2" style="font-size:.85rem">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        The new <strong>Website Builder</strong> is currently live. Saving with this enabled will switch your domain back to this Full-HTML page.
                                    </div>
                                @endif
                            </div>
                            <div class="custom-control custom-switch" style="transform: scale(1.5); transform-origin: right;">
                                @if($school->domain_status !== 'active')
                                    <input type="hidden" name="is_enabled" value="{{ $config->is_enabled ? '1' : '0' }}">
                                @else
                                    <input type="hidden" name="is_enabled" value="0">
                                @endif
                                <input type="checkbox" class="custom-control-input" name="is_enabled" id="isEnabled" value="1"
                                       {{ old('is_enabled', $config->is_enabled) ? 'checked' : '' }}
                                       {{ $school->domain_status !== 'active' ? 'disabled' : '' }}>
                                <label class="custom-control-label" for="isEnabled" style="cursor: {{ $school->domain_status !== 'active' ? 'not-allowed' : 'pointer' }};"></label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    {{-- LEFT COLUMN --}}
                    <div class="col-lg-8">
                        {{-- Template Selection Preview Card --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <h5 class="mb-0 fw-bold"><i class="fas fa-palette me-2 text-primary"></i>Website Theme</h5>
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#templateSelectorModal">
                                    <i class="fas fa-exchange-alt me-1"></i> Change Theme
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center" id="activeTemplatePreviewSection">
                                    @php
                                        $activeTemplate = $templates->firstWhere('id', old('landing_page_template_id', $config->landing_page_template_id)) ?? $templates->first();
                                    @endphp
                                    @if($activeTemplate)
                                    <div class="col-md-5">
                                        <div class="template-preview-container animate-scroll-hover rounded border" style="height: 180px; overflow: hidden; position: relative;">
                                            @if($activeTemplate->thumbnail)
                                                <img src="{{ \App\Support\Media::url($activeTemplate->thumbnail) }}" class="w-100 template-preview-image" id="activeTemplateImg" style="transition: transform 6s ease-in-out; transform: translateY(0); object-fit: contain; object-position: top;" alt="{{ $activeTemplate->name }}">
                                            @else
                                                <div class="w-100 h-100 d-flex align-items-center justify-content-center" id="activeTemplatePlaceholder" style="background: linear-gradient(135deg, {{ $activeTemplate->color_presets[0]['primary'] ?? '#667eea' }}, {{ $activeTemplate->color_presets[0]['secondary'] ?? '#764ba2' }}); height: 180px;">
                                                    <i class="fas fa-palette fa-2x text-white" style="opacity: 0.4;"></i>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-7 mt-3 mt-md-0">
                                        <h5 class="fw-bold mb-1" id="activeTemplateName">{{ $activeTemplate->name }}</h5>
                                        <p class="text-success small mb-2"><i class="fas fa-check-circle me-1"></i>Currently Active Theme</p>
                                        <p class="text-muted small mb-3" id="activeTemplateDesc" style="line-height: 1.4;">{{ $activeTemplate->description }}</p>
                                        <div class="d-flex" id="activeTemplateColors">
                                            @if(!empty($activeTemplate->color_presets))
                                                @foreach(array_slice($activeTemplate->color_presets, 0, 4) as $preset)
                                                <div class="rounded-circle border mx-1" style="width:20px;height:20px;background:{{ $preset['primary'] ?? '#ccc' }};" title="{{ $preset['name'] ?? '' }}"></div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                    @else
                                    <div class="col-12 text-center py-3">
                                        <p class="text-muted mb-0">No themes installed. Please contact your system administrator.</p>
                                    </div>
                                    @endif
                                </div>

                                {{-- Hidden Radio Inputs to keep the form payload completely intact --}}
                                <div class="d-none" id="hiddenRadioContainer">
                                    @foreach($templates as $template)
                                        <input type="radio" name="landing_page_template_id" id="radio_tpl_{{ $template->id }}" value="{{ $template->id }}"
                                               class="template-radio"
                                               {{ old('landing_page_template_id', $config->landing_page_template_id) == $template->id ? 'checked' : '' }}>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Hero Content --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-star me-2 text-warning"></i>Hero Section</h5></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Hero Title</label>
                                        <input type="text" name="hero_title" class="form-control"
                                               value="{{ old('hero_title', $config->hero_title) }}"
                                               placeholder="{{ $school->name }}">
                                        <small class="text-muted">Leave blank to use school name</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Hero Subtitle</label>
                                        <textarea name="hero_subtitle" class="form-control" rows="2"
                                                  placeholder="Empowering students with knowledge, values, and skills for a brighter tomorrow.">{{ old('hero_subtitle', $config->hero_subtitle) }}</textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Hero Background Image</label>
                                        <input type="file" name="hero_image" class="form-control" accept="image/*">
                                        @if($config->hero_image)
                                        <div class="mt-2">
                                            <img src="{{ \App\Support\Media::url($config->hero_image) }}" class="rounded" style="height: 100px; object-fit: cover;">
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- About Section --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-info-circle me-2 text-info"></i>About Section</h5></div>
                            <div class="card-body">
                                <label class="form-label fw-bold">About Your School</label>
                                <textarea name="about_content" class="form-control" rows="5"
                                          placeholder="Tell visitors about your school, mission, and values...">{{ old('about_content', $config->about_content) }}</textarea>
                            </div>
                        </div>

                        {{-- SEO Settings --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-search me-2 text-success"></i>SEO Settings</h5></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Meta Title</label>
                                        <input type="text" name="meta_title" class="form-control"
                                               value="{{ old('meta_title', $config->meta_title) }}"
                                               placeholder="{{ $school->name }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Meta Keywords</label>
                                        <input type="text" name="meta_keywords" class="form-control"
                                               value="{{ old('meta_keywords', $config->meta_keywords) }}"
                                               placeholder="school, education, learning">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Meta Description</label>
                                        <textarea name="meta_description" class="form-control" rows="2"
                                                  placeholder="A brief description for search engines...">{{ old('meta_description', $config->meta_description) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">OG Image (Share Image)</label>
                                        <input type="file" name="og_image" class="form-control" accept="image/*">
                                        @if($config->og_image)
                                        <img src="{{ \App\Support\Media::url($config->og_image) }}" class="mt-2 rounded" style="height: 60px;">
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tracking & Scripts --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-code me-2 text-purple"></i>Tracking & Scripts</h5></div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Header Scripts <code>&lt;head&gt;</code></label>
                                        <textarea name="header_scripts" class="form-control font-monospace" rows="4"
                                                  placeholder="<!-- Google Analytics, Facebook Pixel, etc. -->"
                                                  style="font-size: 0.85rem;">{{ old('header_scripts', $config->header_scripts) }}</textarea>
                                        <small class="text-muted">Injected into <code>&lt;head&gt;</code>. Google Analytics, Google Tag Manager, Facebook Pixel, etc.</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Footer Scripts <code>&lt;/body&gt;</code></label>
                                        <textarea name="footer_scripts" class="form-control font-monospace" rows="4"
                                                  placeholder="<!-- Tawk.to, Crisp, custom JS -->"
                                                  style="font-size: 0.85rem;">{{ old('footer_scripts', $config->footer_scripts) }}</textarea>
                                        <small class="text-muted">Injected before <code>&lt;/body&gt;</code>. Chat widgets, Tawk.to, custom JavaScript.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT COLUMN --}}
                    <div class="col-lg-4">
                        {{-- Color Theme --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-tint me-2 text-primary"></i>Color Theme</h5></div>
                            <div class="card-body">
                                @php $cs = $config->color_scheme ?? []; @endphp
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Primary Color</label>
                                    <div class="input-group">
                                        <input type="color" name="color_primary" class="form-control form-control-color"
                                               value="{{ $cs['primary'] ?? '#1a56db' }}">
                                        <input type="text" class="form-control" value="{{ $cs['primary'] ?? '#1a56db' }}" readonly>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Secondary Color</label>
                                    <div class="input-group">
                                        <input type="color" name="color_secondary" class="form-control form-control-color"
                                               value="{{ $cs['secondary'] ?? '#6b7280' }}">
                                        <input type="text" class="form-control" value="{{ $cs['secondary'] ?? '#6b7280' }}" readonly>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Accent Color</label>
                                    <div class="input-group">
                                        <input type="color" name="color_accent" class="form-control form-control-color"
                                               value="{{ $cs['accent'] ?? '#f59e0b' }}">
                                        <input type="text" class="form-control" value="{{ $cs['accent'] ?? '#f59e0b' }}" readonly>
                                    </div>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label fw-bold">Background Mode</label>
                                    <select name="color_bg_mode" class="form-select">
                                        <option value="light" {{ ($cs['bg_mode'] ?? 'light') === 'light' ? 'selected' : '' }}>Light</option>
                                        <option value="dark" {{ ($cs['bg_mode'] ?? '') === 'dark' ? 'selected' : '' }}>Dark</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Social Links --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-share-alt me-2 text-info"></i>Social Links</h5></div>
                            <div class="card-body">
                                @php $sl = $config->social_links ?? []; @endphp
                                @foreach(['facebook' => 'fab fa-facebook-f', 'twitter' => 'fab fa-x-twitter', 'instagram' => 'fab fa-instagram', 'youtube' => 'fab fa-youtube', 'linkedin' => 'fab fa-linkedin-in', 'whatsapp' => 'fab fa-whatsapp'] as $platform => $icon)
                                <div class="input-group mb-2">
                                    <span class="input-group-text"><i class="{{ $icon }}"></i></span>
                                    <input type="{{ $platform === 'whatsapp' ? 'text' : 'url' }}"
                                           name="social_{{ $platform }}"
                                           class="form-control form-control-sm"
                                           value="{{ old('social_' . $platform, $sl[$platform] ?? '') }}"
                                           placeholder="{{ ucfirst($platform) }} {{ $platform === 'whatsapp' ? 'number' : 'URL' }}">
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Section Ordering --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-layer-group me-2 text-warning"></i>Sections</h5></div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">Drag to reorder. Uncheck to hide.</p>
                                <input type="hidden" name="sections_order" id="sectionsOrderInput"
                                       value="{{ json_encode($config->resolved_sections) }}">
                                <div id="sectionsList">
                                    @php $allSections = ['hero','about','stats','notices','events','gallery','contact']; @endphp
                                    @php $activeSections = $config->resolved_sections; @endphp
                                    @foreach($activeSections as $sec)
                                    <div class="d-flex align-items-center gap-2 mb-2 section-item" data-section="{{ $sec }}">
                                        <i class="fas fa-grip-vertical text-muted" style="cursor: grab;"></i>
                                        <input type="checkbox" class="form-check-input section-toggle" checked data-section="{{ $sec }}">
                                        <span class="fw-500">{{ ucfirst($sec) }}</span>
                                    </div>
                                    @endforeach
                                    @foreach(array_diff($allSections, $activeSections) as $sec)
                                    <div class="d-flex align-items-center gap-2 mb-2 section-item" data-section="{{ $sec }}">
                                        <i class="fas fa-grip-vertical text-muted" style="cursor: grab;"></i>
                                        <input type="checkbox" class="form-check-input section-toggle" data-section="{{ $sec }}">
                                        <span class="fw-500 text-muted">{{ ucfirst($sec) }}</span>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Custom CSS --}}
                        <div class="card shadow-sm mb-4">
                            <div class="card-header"><h5 class="mb-0 fw-bold"><i class="fas fa-css3-alt me-2 text-info"></i>Custom CSS</h5></div>
                            <div class="card-body">
                                <textarea name="custom_css" class="form-control font-monospace" rows="6"
                                          placeholder="/* Advanced: custom CSS overrides */" style="font-size: 0.82rem;">{{ old('custom_css', $config->custom_css) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pb-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="fas fa-save me-2"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Template Selector Full-Screen Modal --}}
<div class="modal fade" id="templateSelectorModal" tabindex="-1" role="dialog" aria-labelledby="templateSelectorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-light border-bottom p-3">
                <h5 class="modal-title fw-bold" id="templateSelectorModalLabel" style="font-size: 1.15rem; color: #1e293b;">
                    <i class="fas fa-palette text-primary me-2"></i>Choose Website Template
                </h5>
                <button type="button" class="close border-0 bg-transparent text-muted" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem; line-height: 1;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #f8fafc; max-height: 75vh; overflow-y: auto;">
                {{-- Search and filters inside modal --}}
                <div class="row mb-4 align-items-center g-3">
                    <div class="col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                            <input type="text" id="modalTemplateSearch" class="form-control border-start-0 ps-0 shadow-none" placeholder="Search templates by name or description...">
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <span class="badge bg-white text-dark p-2 border" id="modalTemplateCounter" style="border-radius: 8px; font-weight: 500;">
                            Showing 0 of 0 templates
                        </span>
                    </div>
                </div>

                {{-- Template Grid inside modal --}}
                <div class="row g-4" id="modalTemplatesGrid">
                    @foreach($templates as $template)
                    <div class="col-md-6 col-lg-4 modal-template-card-container mb-4"
                         data-id="{{ $template->id }}"
                         data-name="{{ strtolower($template->name) }}"
                         data-description="{{ strtolower($template->description) }}"
                         data-thumbnail="{{ $template->thumbnail ? \App\Support\Media::url($template->thumbnail) : '' }}"
                         data-colors="{{ json_encode($template->color_presets) }}">
                        <div class="card h-100 template-card shadow-sm border-2 {{ old('landing_page_template_id', $config->landing_page_template_id) == $template->id ? 'border-primary' : '' }}" 
                             style="cursor: pointer; transition: all 0.2s; border-radius: 12px; overflow: hidden; border: 2px solid {{ old('landing_page_template_id', $config->landing_page_template_id) == $template->id ? '#007bff' : 'transparent' }};">
                            
                            {{-- Checkmark indicator --}}
                            <div class="position-absolute align-items-center justify-content-center bg-primary text-white rounded-circle checkmark-icon {{ old('landing_page_template_id', $config->landing_page_template_id) == $template->id ? 'd-flex' : 'd-none' }}" 
                                 style="top: 10px; right: 10px; width: 30px; height: 30px; z-index: 10;">
                                <i class="fas fa-check"></i>
                            </div>

                            <div class="template-preview-container animate-scroll-hover" style="height: 220px; overflow: hidden; position: relative; background: #fff;">
                                @if($template->thumbnail)
                                    <img src="{{ \App\Support\Media::url($template->thumbnail) }}" class="w-100 template-preview-image" style="transition: transform 6s ease-in-out; transform: translateY(0); object-fit: contain; object-position: top;" alt="{{ $template->name }}">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, {{ $template->color_presets[0]['primary'] ?? '#667eea' }}, {{ $template->color_presets[0]['secondary'] ?? '#764ba2' }}); height: 220px;">
                                        <i class="fas fa-palette fa-3x text-white" style="opacity: 0.4;"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body p-3 text-center bg-white border-top">
                                <h6 class="font-weight-bold mb-1" style="color: #1e293b; font-size: 0.95rem;">{{ $template->name }}</h6>
                                <p class="text-muted small mb-2" style="line-height: 1.3; height: 36px; overflow: hidden;">{{ Str::limit($template->description, 80) }}</p>
                                @if(!empty($template->color_presets))
                                <div class="d-flex justify-content-center mt-2">
                                    @foreach(array_slice($template->color_presets, 0, 4) as $preset)
                                    <div class="rounded-circle border mx-1" style="width:14px;height:14px;background:{{ $preset['primary'] ?? '#ccc' }};"></div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Client-Side Pagination Controls inside modal --}}
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2" id="modalPaginationControls">
                    <div>
                        <span class="text-muted small" id="modalPaginationStats">Showing Page 1 of 1</span>
                    </div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0" id="modalPaginationList">
                            <!-- Dynamic pages -->
                        </ul>
                    </nav>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-2">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalSearchInput = document.getElementById('modalTemplateSearch');
    const cards = Array.from(document.querySelectorAll('.modal-template-card-container'));
    const counterBadge = document.getElementById('modalTemplateCounter');
    const paginationList = document.getElementById('modalPaginationList');
    const paginationStats = document.getElementById('modalPaginationStats');
    
    let itemsPerPage = 6; // Show 6 per page in modal for perfect rendering
    let currentPage = 1;
    let filteredCards = [...cards];
    let searchQuery = '';

    function updateModalList() {
        filteredCards = cards.filter(card => {
            return card.dataset.name.includes(searchQuery) || card.dataset.description.includes(searchQuery);
        });

        const totalItems = filteredCards.length;
        const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
        
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;

        cards.forEach(card => card.style.setProperty('display', 'none', 'important'));
        
        filteredCards.slice(startIndex, endIndex).forEach(card => {
            card.style.setProperty('display', 'block', 'important');
            card.style.opacity = '0';
            setTimeout(() => {
                card.style.transition = 'opacity 0.2s ease-in-out';
                card.style.opacity = '1';
            }, 10);
        });

        counterBadge.textContent = `Showing ${filteredCards.length} of ${cards.length} templates`;
        renderModalPagination(totalPages);
    }

    function renderModalPagination(totalPages) {
        paginationList.innerHTML = '';
        
        if (totalPages <= 1) {
            document.getElementById('modalPaginationControls').style.setProperty('display', 'none', 'important');
            return;
        }
        
        document.getElementById('modalPaginationControls').style.setProperty('display', 'flex', 'important');
        paginationStats.textContent = `Showing Page ${currentPage} of ${totalPages}`;

        // Previous
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#" aria-label="Previous"><span aria-hidden="true">&laquo;</span></a>`;
        prevLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage > 1) {
                currentPage--;
                updateModalList();
            }
        });
        paginationList.appendChild(prevLi);

        // Pages
        for (let i = 1; i <= totalPages; i++) {
            const pageLi = document.createElement('li');
            pageLi.className = `page-item ${currentPage === i ? 'active' : ''}`;
            pageLi.innerHTML = `<a class="page-link" href="#">${i}</a>`;
            pageLi.addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = i;
                updateModalList();
            });
            paginationList.appendChild(pageLi);
        }

        // Next
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#" aria-label="Next"><span aria-hidden="true">&raquo;</span></a>`;
        nextLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (currentPage < totalPages) {
                currentPage++;
                updateModalList();
            }
        });
        paginationList.appendChild(nextLi);
    }

    modalSearchInput.addEventListener('input', function () {
        searchQuery = this.value.toLowerCase().trim();
        currentPage = 1;
        updateModalList();
    });

    // Handle template selection
    cards.forEach(container => {
        container.addEventListener('click', function () {
            const templateId = this.dataset.id;
            const templateName = this.querySelector('h6').textContent;
            const templateDesc = this.dataset.description;
            const thumbnailSrc = this.dataset.thumbnail;
            const colors = JSON.parse(this.dataset.colors || '[]');

            // Update modal cards border status
            cards.forEach(c => {
                const cardEl = c.querySelector('.template-card');
                cardEl.style.borderColor = 'transparent';
                cardEl.classList.remove('border-primary');
                c.querySelector('.checkmark-icon').classList.remove('d-flex');
                c.querySelector('.checkmark-icon').classList.add('d-none');
            });
            this.querySelector('.template-card').style.borderColor = '#007bff';
            this.querySelector('.template-card').classList.add('border-primary');
            this.querySelector('.checkmark-icon').classList.remove('d-none');
            this.querySelector('.checkmark-icon').classList.add('d-flex');

            // Set the value of hidden radio input in form
            const targetRadio = document.getElementById(`radio_tpl_${templateId}`);
            if (targetRadio) {
                targetRadio.checked = true;
            }

            // Update main page template selector display area
            document.getElementById('activeTemplateName').textContent = templateName;
            document.getElementById('activeTemplateDesc').textContent = templateDesc;

            const previewContainer = document.getElementById('activeTemplatePreviewSection').querySelector('.template-preview-container');
            previewContainer.innerHTML = '';
            if (thumbnailSrc) {
                previewContainer.innerHTML = `<img src="${thumbnailSrc}" class="w-100 template-preview-image" id="activeTemplateImg" style="transition: transform 6s ease-in-out; transform: translateY(0); object-fit: contain; object-position: top;">`;
            } else {
                const primaryColor = colors[0]?.primary || '#667eea';
                const secondaryColor = colors[0]?.secondary || '#764ba2';
                previewContainer.innerHTML = `
                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, ${primaryColor}, ${secondaryColor}); height: 180px;">
                        <i class="fas fa-palette fa-2x text-white" style="opacity: 0.4;"></i>
                    </div>
                `;
            }

            const colorsContainer = document.getElementById('activeTemplateColors');
            colorsContainer.innerHTML = '';
            colors.slice(0, 4).forEach(preset => {
                const dot = document.createElement('div');
                dot.className = 'rounded-circle border mx-1';
                dot.style.width = '20px';
                dot.style.height = '20px';
                dot.style.background = preset.primary || '#ccc';
                dot.title = preset.name || '';
                colorsContainer.appendChild(dot);
            });

            // Close modal using bootstrap api
            $('#templateSelectorModal').modal('hide');
        });
    });

    updateModalList();
});

// Color picker sync
document.querySelectorAll('input[type="color"]').forEach(picker => {
    picker.addEventListener('input', function() {
        this.nextElementSibling.value = this.value;
    });
});

// Section ordering
function updateSectionsOrder() {
    const items = document.querySelectorAll('.section-item');
    const order = [];
    items.forEach(item => {
        const checkbox = item.querySelector('.section-toggle');
        if (checkbox.checked) {
            order.push(item.dataset.section);
        }
    });
    document.getElementById('sectionsOrderInput').value = JSON.stringify(order);
}
document.querySelectorAll('.section-toggle').forEach(cb => cb.addEventListener('change', updateSectionsOrder));
</script>
@stop
