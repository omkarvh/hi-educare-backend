@extends('adminlte::page')
@section('title', 'Website Settings')

@php
    $colors = $config->color_scheme ?? [];
    $social = $config->social_links ?? [];
    $seo = $config->seo_config ?? [];
@endphp

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-cog mr-2" style="color:var(--tpl-primary)"></i> Website Settings</h1></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
    @include('school.website._flash')

    <form action="{{ route('school.website.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="row">
            <div class="col-lg-6">
                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>General</h3></div>
                    <div class="swb-card-pad">
                        <div class="custom-control custom-switch mb-1">
                            <input type="checkbox" class="custom-control-input" id="is_enabled" name="is_enabled" value="1" @checked($config->is_enabled)>
                            <label class="custom-control-label" for="is_enabled"><strong>Website is live</strong> (publicly visible)</label>
                        </div>
                        <p class="text-muted small mb-3"><i class="fas fa-info-circle mr-1"></i>Only one website can be live at a time. Turning this on switches your domain to the builder and turns off the legacy <em>Website (Full HTML)</em> page.</p>
                        @if(!empty($legacyLive))
                            <div class="alert alert-warning py-2 px-3 mb-3" style="font-size:.85rem">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                The legacy <strong>Website (Full HTML)</strong> site is currently live. Saving with this toggle <strong>on</strong> will make the builder live instead.
                            </div>
                        @endif
                        <div class="form-group">
                            <label>Website Mode</label>
                            <select name="website_mode" class="form-control">
                                <option value="builder" @selected(($config->website_mode ?? 'builder') === 'builder')>Section Builder (recommended)</option>
                                <option value="template" @selected(($config->website_mode ?? '') === 'template')>Full HTML Template (advanced)</option>
                            </select>
                            <small class="text-muted">Builder = design with sections. Template = your own raw HTML.</small>
                        </div>
                        <div class="form-group">
                            <label>Enquiry Widget</label>
                            <select name="enquiry_mode" class="form-control">
                                <option value="floating" @selected(($config->enquiry_mode ?? 'floating') === 'floating')>Floating button</option>
                                <option value="inline" @selected(($config->enquiry_mode ?? '') === 'inline')>Inline only</option>
                                <option value="off" @selected(($config->enquiry_mode ?? '') === 'off')>Off</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>Brand Colors</h3></div>
                    <div class="swb-card-pad">
                        <label class="mb-2">Pick a palette <small class="text-muted">— tuned combinations that always look right</small></label>
                        <div class="swb-palettes mb-3">
                            @foreach($palettes as $pKey => $p)
                                <label class="swb-palette" title="{{ $p['label'] }}">
                                    <input type="radio" name="palette" value="{{ $pKey }}" @checked($currentPalette === $pKey)>
                                    <span class="swb-palette-in">
                                        <span class="swb-palette-dots">
                                            <i style="background:{{ $p['primary'] }}"></i><i style="background:{{ $p['secondary'] }}"></i><i style="background:{{ $p['accent'] }}"></i>
                                        </span>
                                        <span class="swb-palette-lbl">{{ $p['label'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                            <label class="swb-palette" title="Custom colors">
                                <input type="radio" name="palette" value="custom" @checked($currentPalette === null)>
                                <span class="swb-palette-in">
                                    <span class="swb-palette-dots"><i class="swb-dot-rainbow"></i></span>
                                    <span class="swb-palette-lbl">Custom…</span>
                                </span>
                            </label>
                        </div>
                        <div class="form-row" id="customColors" style="{{ $currentPalette === null ? '' : 'display:none' }}">
                            <div class="form-group col-4">
                                <label>Primary</label>
                                <input type="color" name="primary" class="form-control" value="{{ $colors['primary'] ?? '#1a56db' }}">
                            </div>
                            <div class="form-group col-4">
                                <label>Secondary</label>
                                <input type="color" name="secondary" class="form-control" value="{{ $colors['secondary'] ?? '#1e3a5f' }}">
                            </div>
                            <div class="form-group col-4">
                                <label>Accent</label>
                                <input type="color" name="accent" class="form-control" value="{{ $colors['accent'] ?? '#f59e0b' }}">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label>Background Mode</label>
                            <select name="bg_mode" class="form-control">
                                <option value="light" @selected(($colors['bg_mode'] ?? 'light') === 'light')>Light</option>
                                <option value="dark" @selected(($colors['bg_mode'] ?? '') === 'dark')>Dark</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>Typography <small class="text-muted">— heading style</small></h3></div>
                    <div class="swb-card-pad">
                        <div class="swb-pairings">
                            @foreach($pairings as $fKey => $f)
                                <label class="swb-pairing">
                                    <input type="radio" name="typography_pairing" value="{{ $fKey }}" @checked($currentPairing === $fKey)>
                                    <span class="swb-pairing-in">
                                        <span class="swb-pairing-aa" style="font-family:{!! $f['heading'] !!}">Aa</span>
                                        <span class="swb-pairing-lbl">{{ $f['label'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>Header</h3></div>
                    <div class="swb-card-pad">
                        @php $hcta = data_get($config->header_config, 'cta', []); @endphp
                        <label class="mb-2">Header style</label>
                        <div class="swb-hstyles mb-3">
                            @foreach($headerStyles as $hKey => $hLabel)
                                <label class="swb-hstyle">
                                    <input type="radio" name="header_style" value="{{ $hKey }}" @checked($currentHeaderStyle === $hKey)>
                                    <span class="swb-hstyle-in">
                                        <span class="swb-hstyle-wire swb-hw-{{ $hKey }}">
                                            @if($hKey === 'classic')
                                                <i class="hw-strip"></i><span class="hw-row"><i class="hw-dot"></i><i class="hw-lines"></i><i class="hw-pill"></i></span>
                                            @elseif($hKey === 'centered')
                                                <i class="hw-strip"></i><i class="hw-dot hw-c"></i><i class="hw-lines hw-c"></i>
                                            @elseif($hKey === 'institutional')
                                                <span class="hw-row"><i class="hw-dot"></i><i class="hw-lines"></i></span><i class="hw-bar"></i>
                                            @else
                                                <span class="hw-row hw-slim"><i class="hw-dot hw-sm"></i><i class="hw-lines"></i><i class="hw-pill hw-sm"></i></span>
                                            @endif
                                        </span>
                                        <span class="swb-hstyle-lbl">{{ $hLabel }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <label class="mb-2">Logo on website <small class="text-muted">— shown beside the school name in header &amp; footer</small></label>
                        <div class="swb-logos mb-2">
                            <label class="swb-logo-opt">
                                <input type="radio" name="logo_mode" value="logo" @checked($currentLogoMode === 'logo')>
                                <span class="swb-logo-in">
                                    <span class="swb-logo-img">@if($logoPreviews['logo'])<img src="{{ $logoPreviews['logo'] }}">@else<i class="fas fa-image"></i>@endif</span>
                                    <span class="swb-logo-lbl">School logo</span>
                                </span>
                            </label>
                            <label class="swb-logo-opt">
                                <input type="radio" name="logo_mode" value="favicon" @checked($currentLogoMode === 'favicon')>
                                <span class="swb-logo-in">
                                    <span class="swb-logo-img">@if($logoPreviews['favicon'])<img src="{{ $logoPreviews['favicon'] }}">@else<i class="fas fa-image"></i>@endif</span>
                                    <span class="swb-logo-lbl">Square mark</span>
                                </span>
                            </label>
                            <label class="swb-logo-opt">
                                <input type="radio" name="logo_mode" value="custom" @checked($currentLogoMode === 'custom')>
                                <span class="swb-logo-in">
                                    <span class="swb-logo-img">@if($logoPreviews['custom'])<img src="{{ $logoPreviews['custom'] }}">@else<i class="fas fa-upload"></i>@endif</span>
                                    <span class="swb-logo-lbl">Custom</span>
                                </span>
                            </label>
                            <label class="swb-logo-opt">
                                <input type="radio" name="logo_mode" value="none" @checked($currentLogoMode === 'none')>
                                <span class="swb-logo-in">
                                    <span class="swb-logo-img"><i class="fas fa-ban"></i></span>
                                    <span class="swb-logo-lbl">Name only</span>
                                </span>
                            </label>
                        </div>
                        <div class="form-group" id="customLogoUpload" style="{{ $currentLogoMode === 'custom' ? '' : 'display:none' }}">
                            <input type="file" name="website_logo" class="form-control-file" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                            <small class="text-muted">A mark without text works best — the school name is typed next to it.</small>
                        </div>
                        <div class="form-group">
                            <label>Affiliation line <small class="text-muted">(under the school name)</small></label>
                            <input type="text" name="affiliation" class="form-control" maxlength="80" value="{{ data_get($config->header_config, 'affiliation', 'Affiliated to C.B.S.E., New Delhi') }}">
                        </div>
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="header_cta_show" name="header_cta_show" value="1" @checked(data_get($hcta, 'show', true))>
                            <label class="custom-control-label" for="header_cta_show">Show header button</label>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-6 mb-0">
                                <label>Button text</label>
                                <input type="text" name="header_cta_text" class="form-control" maxlength="40" placeholder="Admission Open" value="{{ data_get($hcta, 'text') }}">
                            </div>
                            <div class="form-group col-6 mb-0">
                                <label>Button link</label>
                                <input type="text" name="header_cta_link" class="form-control" placeholder="/admission" value="{{ data_get($hcta, 'link') }}">
                            </div>
                        </div>
                        <hr class="my-3">
                        <label class="mb-2">Top bar — Contact shown on the website <small class="text-muted">(leave blank to use your School Profile)</small></label>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Phone</label>
                                <input type="text" name="topbar_phone" class="form-control" maxlength="40" value="{{ data_get($config->header_config, 'topbar_phone') }}" placeholder="{{ $school->phone ?: 'e.g. +91 62630 56779' }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Email</label>
                                <input type="text" name="topbar_email" class="form-control" maxlength="120" value="{{ data_get($config->header_config, 'topbar_email') }}" placeholder="{{ $school->email ?: 'e.g. info@school.com' }}">
                            </div>
                        </div>
                        <label class="mb-2">Top bar — Admin Login link <small class="text-muted">(right side of the ticker bar)</small></label>
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="header_login_show" name="header_login_show" value="1" @checked(data_get($config->header_config, 'show_login', true))>
                            <label class="custom-control-label" for="header_login_show">Show the login link</label>
                        </div>
                        <div class="form-group mb-0">
                            <label>Login link label</label>
                            <input type="text" name="header_login_label" class="form-control" maxlength="40" placeholder="Admin Login" value="{{ data_get($config->header_config, 'login_label') }}">
                            <small class="text-muted">Links to the staff/admin login. Phone &amp; email shown next to it come from your <a href="{{ route('school.settings.index') }}">School Profile</a>.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>Footer &amp; Social</h3></div>
                    <div class="swb-card-pad">
                        <label class="mb-2">Footer style</label>
                        <div class="swb-hstyles mb-3">
                            @foreach($footerStyles as $fsKey => $fsLabel)
                                <label class="swb-hstyle">
                                    <input type="radio" name="footer_style" value="{{ $fsKey }}" @checked($currentFooterStyle === $fsKey)>
                                    <span class="swb-hstyle-in">
                                        <span class="swb-hstyle-wire swb-fw">
                                            @if($fsKey === 'columns')
                                                <span class="hw-row" style="align-items:flex-start;gap:6px"><i class="fw-col"></i><i class="fw-col"></i><i class="fw-col"></i></span><i class="hw-strip" style="margin-top:auto"></i>
                                            @elseif($fsKey === 'centered')
                                                <i class="hw-dot hw-c"></i><i class="hw-lines hw-c"></i><i class="hw-lines hw-c" style="width:40%"></i>
                                            @elseif($fsKey === 'detailed')
                                                <span class="hw-row" style="align-items:flex-start;gap:5px"><i class="fw-col"></i><i class="fw-col"></i><i class="fw-col"></i><i class="fw-map"></i></span><i class="hw-strip" style="margin-top:auto"></i>
                                            @else
                                                <span class="hw-row" style="margin-top:auto;margin-bottom:auto"><i class="hw-dot hw-sm"></i><i class="hw-lines"></i><i class="hw-pill hw-sm"></i></span>
                                            @endif
                                        </span>
                                        <span class="swb-hstyle-lbl">{{ $fsLabel }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="form-group">
                            <label>Footer About Text</label>
                            <textarea name="footer_about" class="form-control" rows="3">{{ data_get($config->footer_config, 'about') }}</textarea>
                        </div>
                        <div class="form-group"><label>Facebook URL</label><input type="text" name="facebook" class="form-control" value="{{ $social['facebook'] ?? '' }}"></div>
                        <div class="form-group"><label>Instagram URL</label><input type="text" name="instagram" class="form-control" value="{{ $social['instagram'] ?? '' }}"></div>
                        <div class="form-group"><label>YouTube URL</label><input type="text" name="youtube" class="form-control" value="{{ $social['youtube'] ?? '' }}"></div>
                        <div class="form-group"><label>Twitter / X URL</label><input type="text" name="twitter" class="form-control" value="{{ $social['twitter'] ?? '' }}"></div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3><i class="fas fa-search mr-1" style="color:var(--tpl-primary)"></i> SEO Settings</h3></div>
                    <div class="swb-card-pad">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Meta Title</label>
                                <input type="text" name="meta_title" class="form-control" maxlength="255" value="{{ $seo['title'] ?? '' }}" placeholder="{{ $school->name }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Meta Keywords</label>
                                <input type="text" name="meta_keywords" class="form-control" maxlength="255" value="{{ $seo['keywords'] ?? '' }}" placeholder="school, education, learning">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Meta Description</label>
                            <textarea name="meta_description" class="form-control" rows="2" maxlength="500" placeholder="A brief description for search engines…">{{ $seo['description'] ?? '' }}</textarea>
                        </div>
                        <div class="form-group mb-0">
                            <label>OG Image <small class="text-muted">(shown when the site is shared on social media)</small></label>
                            @if(!empty($seo['og_image']))
                                <div class="mb-2"><img src="{{ \App\Support\Media::url($seo['og_image']) }}" style="max-height:90px;border-radius:8px;border:1px solid var(--tpl-border)"></div>
                            @endif
                            <input type="file" name="og_image" class="form-control-file" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3><i class="fas fa-code mr-1" style="color:var(--tpl-primary)"></i> Tracking &amp; Scripts</h3></div>
                    <div class="swb-card-pad">
                        <div class="form-group">
                            <label>Header Scripts <code>&lt;head&gt;</code></label>
                            <textarea name="header_scripts" class="form-control text-monospace" rows="4" placeholder="&lt;!-- Google Analytics, Facebook Pixel, etc. --&gt;">{{ $config->header_scripts }}</textarea>
                            <small class="text-muted">Injected into <code>&lt;head&gt;</code>. Google Analytics, Google Tag Manager, Facebook Pixel, etc.</small>
                        </div>
                        <div class="form-group mb-0">
                            <label>Footer Scripts <code>&lt;/body&gt;</code></label>
                            <textarea name="footer_scripts" class="form-control text-monospace" rows="4" placeholder="&lt;!-- Tawk.to, Crisp, custom JS --&gt;">{{ $config->footer_scripts }}</textarea>
                            <small class="text-muted">Injected before <code>&lt;/body&gt;</code>. Chat widgets, Tawk.to, custom JavaScript.</small>
                        </div>
                    </div>
                </div>

                <div class="swb-card mb-3">
                    <div class="swb-card-head"><h3>Custom CSS <small class="text-muted">(advanced)</small></h3></div>
                    <div class="swb-card-pad">
                        <textarea name="custom_css" class="form-control text-monospace" rows="5" placeholder=".sw-title { letter-spacing: .5px; }">{{ $config->custom_css }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-right mb-4">
            <button class="btn swb-btn" style="padding:10px 24px"><i class="fas fa-save"></i> Save Settings</button>
        </div>
    </form>
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swb-palettes{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
    .swb-palette{margin:0;cursor:pointer}
    .swb-palette input{display:none}
    .swb-palette-in{display:flex;align-items:center;gap:8px;border:1.5px solid var(--tpl-border);border-radius:10px;padding:9px 11px;transition:.12s;background:#fff}
    .swb-palette:hover .swb-palette-in{border-color:var(--tpl-primary-border)}
    .swb-palette input:checked + .swb-palette-in{border-color:var(--tpl-primary);background:var(--tpl-primary-soft);box-shadow:0 0 0 1px var(--tpl-primary) inset}
    .swb-palette-dots{display:flex;flex-shrink:0}
    .swb-palette-dots i{width:16px;height:16px;border-radius:50%;border:2px solid #fff;margin-left:-5px}
    .swb-palette-dots i:first-child{margin-left:0}
    .swb-dot-rainbow{background:conic-gradient(#ef4444,#f59e0b,#22c55e,#3b82f6,#a855f7,#ef4444)}
    .swb-palette-lbl{font-size:.78rem;font-weight:600;color:#374151;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .swb-pairings{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
    .swb-pairing{margin:0;cursor:pointer}
    .swb-pairing input{display:none}
    .swb-pairing-in{display:flex;align-items:center;gap:12px;border:1.5px solid var(--tpl-border);border-radius:10px;padding:10px 12px;transition:.12s;background:#fff}
    .swb-pairing:hover .swb-pairing-in{border-color:var(--tpl-primary-border)}
    .swb-pairing input:checked + .swb-pairing-in{border-color:var(--tpl-primary);background:var(--tpl-primary-soft);box-shadow:0 0 0 1px var(--tpl-primary) inset}
    .swb-pairing-aa{font-size:1.5rem;font-weight:700;color:#111827;line-height:1}
    .swb-pairing-lbl{font-size:.78rem;font-weight:600;color:#374151}
    .swb-hstyles{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
    .swb-hstyle{margin:0;cursor:pointer}
    .swb-hstyle input{display:none}
    .swb-hstyle-in{display:block;border:1.5px solid var(--tpl-border);border-radius:10px;padding:8px;transition:.12s;background:#fff;text-align:center}
    .swb-hstyle:hover .swb-hstyle-in{border-color:var(--tpl-primary-border)}
    .swb-hstyle input:checked + .swb-hstyle-in{border-color:var(--tpl-primary);background:var(--tpl-primary-soft);box-shadow:0 0 0 1px var(--tpl-primary) inset}
    .swb-hstyle-wire{display:flex;flex-direction:column;gap:4px;background:#f8fafc;border:1px solid #eef2f7;border-radius:6px;padding:6px;height:52px;justify-content:center}
    .swb-hstyle-wire i{display:block}
    .hw-strip{height:4px;border-radius:2px;background:#94a3b8;width:100%}
    .hw-row{display:flex;align-items:center;gap:5px}
    .hw-row.hw-slim{padding:2px 0}
    .hw-dot{width:12px;height:12px;border-radius:50%;background:var(--tpl-primary);flex-shrink:0}
    .hw-dot.hw-sm{width:9px;height:9px}
    .hw-dot.hw-c{margin:0 auto}
    .hw-lines{flex:1;height:5px;border-radius:3px;background:#cbd5e1}
    .hw-lines.hw-c{width:60%;margin:0 auto}
    .hw-pill{width:20px;height:9px;border-radius:5px;background:var(--tpl-primary)}
    .hw-pill.hw-sm{width:16px;height:7px}
    .hw-bar{height:9px;border-radius:3px;background:var(--tpl-primary);width:100%}
    .swb-hstyle-lbl{display:block;margin-top:6px;font-size:.75rem;font-weight:600;color:#374151}
    .swb-logos{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
    .swb-logo-opt{margin:0;cursor:pointer}
    .swb-logo-opt input{display:none}
    .swb-logo-in{display:block;border:1.5px solid var(--tpl-border);border-radius:10px;padding:8px;transition:.12s;background:#fff;text-align:center}
    .swb-logo-opt:hover .swb-logo-in{border-color:var(--tpl-primary-border)}
    .swb-logo-opt input:checked + .swb-logo-in{border-color:var(--tpl-primary);background:var(--tpl-primary-soft);box-shadow:0 0 0 1px var(--tpl-primary) inset}
    .swb-logo-img{display:grid;place-items:center;height:44px;color:#9ca3af;font-size:1.1rem}
    .swb-logo-img img{max-height:40px;max-width:100%;object-fit:contain}
    .swb-logo-lbl{display:block;margin-top:6px;font-size:.74rem;font-weight:600;color:#374151}
    .swb-fw{background:#334155 !important;border-color:#334155 !important}
    .fw-col{flex:1;height:22px;border-radius:3px;background:rgba(255,255,255,.35)}
    .fw-map{flex:1.2;height:22px;border-radius:3px;background:repeating-linear-gradient(45deg,rgba(255,255,255,.5) 0 3px,rgba(255,255,255,.2) 3px 6px)}
    .swb-fw .hw-strip{background:rgba(255,255,255,.3)}
    .swb-fw .hw-dot{background:#fff}
    .swb-fw .hw-lines{background:rgba(255,255,255,.4)}
    .swb-fw .hw-pill{background:#fff}
</style>
@stop

@section('js')
<script>
    document.querySelectorAll('input[name="palette"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('customColors').style.display = r.value === 'custom' ? '' : 'none';
        });
    });
    document.querySelectorAll('input[name="logo_mode"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('customLogoUpload').style.display = r.value === 'custom' ? '' : 'none';
        });
    });
</script>
@stop
