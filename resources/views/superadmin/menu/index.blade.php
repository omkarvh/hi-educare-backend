@extends('adminlte::page')
@section('title', 'Manage Front-End Menu')
@section('content_header')<h1>Manage Front-End Menu</h1>@stop

@section('content')
@section('content')
<div class="card card-primary card-outline card-tabs">
    <div class="card-header p-0 pt-1 border-bottom-0">
        <ul class="nav nav-tabs" id="custom-tabs-three-tab" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-menu-items" data-toggle="pill" href="#content-menu-items" role="tab" aria-controls="content-menu-items" aria-selected="true">Menu Items</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-footer" data-toggle="pill" href="#content-footer" role="tab" aria-controls="content-footer" aria-selected="false">Footer Columns</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-settings" data-toggle="pill" href="#content-settings" role="tab" aria-controls="content-settings" aria-selected="false">Appearance Settings</a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="custom-tabs-three-tabContent">
            
            {{-- TAB 1: MENU ITEMS --}}
            <div class="tab-pane fade show active" id="content-menu-items" role="tabpanel" aria-labelledby="tab-menu-items">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">Menu Structure (Drag to reorder)</h3></div>
                            <div class="card-body">
                                @php
                                    // A "#..." link is dead unless it points at a known section anchor.
                                    $isDeadLink = function ($url) use ($knownUrls) {
                                        $url = trim((string) $url);
                                        if ($url === '#' || preg_match('/^\/?#\d+$/', $url)) return true;
                                        if (str_starts_with($url, '#')) $url = '/' . $url;
                                        return str_starts_with($url, '/#') && !in_array($url, $knownUrls, true);
                                    };
                                @endphp
                                <ul class="list-group" id="sortable-menu">
                                    @forelse($menuItems->whereNull('parent_id') as $item)
                                    <li class="list-group-item" data-id="{{ $item->id }}">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span>
                                                <i class="fas fa-grip-vertical me-2 text-muted"></i>
                                                <strong>{{ $item->title }}</strong>
                                                <small class="text-muted ml-2">({{ $item->url }})</small>
                                                @if($item->is_button) <span class="badge badge-primary ml-2">Button</span> @endif
                                                @if($item->target === '_blank') <span class="badge badge-light ml-1" title="Opens in new tab"><i class="fas fa-external-link-alt"></i></span> @endif
                                                @if($isDeadLink($item->url)) <span class="badge badge-warning ml-2" title="This link points at nothing on the site"><i class="fas fa-unlink"></i> dead link</span> @endif
                                            </span>
                                            <div>
                                                <form action="{{ route('superadmin.menu.update', $item->id) }}" method="POST" class="d-inline">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="title" value="{{ $item->title }}">
                                                    <input type="hidden" name="url" value="{{ $item->url }}">
                                                    <input type="hidden" name="is_button" value="{{ $item->is_button }}">
                                                    <select name="is_visible" class="form-control-sm border-0 bg-light mr-2" style="display:inline-block; width: auto;" onchange="this.form.submit()">
                                                        <option value="1" {{$item->is_visible ? 'selected' : ''}}>Visible</option>
                                                        <option value="0" {{!$item->is_visible ? 'selected' : ''}}>Hidden</option>
                                                    </select>
                                                </form>
                                                <form action="{{ route('superadmin.menu.destroy', $item->id) }}" method="POST" class="d-inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                        @php $children = $menuItems->where('parent_id', $item->id); @endphp
                                        @if($children->isNotEmpty())
                                        <ul class="list-unstyled mt-2 mb-0 ml-4">
                                            @foreach($children as $child)
                                            <li class="py-1 border-top d-flex justify-content-between align-items-center">
                                                <span>
                                                    <i class="fas fa-level-up-alt fa-rotate-90 text-muted mr-1"></i>
                                                    {{ $child->title }}
                                                    <small class="text-muted ml-2">({{ $child->url }})</small>
                                                    @if($child->target === '_blank') <span class="badge badge-light ml-1"><i class="fas fa-external-link-alt"></i></span> @endif
                                                    @if($isDeadLink($child->url)) <span class="badge badge-warning ml-2"><i class="fas fa-unlink"></i> dead link</span> @endif
                                                </span>
                                                <span>
                                                    <form action="{{ route('superadmin.menu.update', $child->id) }}" method="POST" class="d-inline">
                                                        @csrf @method('PUT')
                                                        <input type="hidden" name="title" value="{{ $child->title }}">
                                                        <input type="hidden" name="url" value="{{ $child->url }}">
                                                        <input type="hidden" name="is_button" value="{{ $child->is_button }}">
                                                        <select name="is_visible" class="form-control-sm border-0 bg-light mr-2" style="display:inline-block; width: auto;" onchange="this.form.submit()">
                                                            <option value="1" {{$child->is_visible ? 'selected' : ''}}>Visible</option>
                                                            <option value="0" {{!$child->is_visible ? 'selected' : ''}}>Hidden</option>
                                                        </select>
                                                    </form>
                                                    <form action="{{ route('superadmin.menu.destroy', $child->id) }}" method="POST" class="d-inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </span>
                                            </li>
                                            @endforeach
                                        </ul>
                                        @endif
                                    </li>
                                    @empty
                                    <li class="list-group-item text-muted">No menu items defined yet.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-secondary">
                            <div class="card-header"><h3 class="card-title">Add New Item</h3></div>
                            <form action="{{ route('superadmin.menu.store') }}" method="POST">
                                @csrf
                                <div class="card-body">
                                    @if($errors->any())
                                        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                                    @endif
                                    <div class="form-group">
                                        <label>Title</label>
                                        <input type="text" name="title" class="form-control" placeholder="e.g. Features" required>
                                    </div>
                                    <div class="form-group">
                                        <label>URL</label>
                                        <input type="text" name="url" class="form-control" list="link-suggestions" placeholder="Pick a page/section or type a URL" required>
                                        <datalist id="link-suggestions">
                                            @foreach($linkSuggestions as $suggestion)
                                                <option value="{{ $suggestion['url'] }}">{{ $suggestion['label'] }}</option>
                                            @endforeach
                                        </datalist>
                                        <small class="text-muted">Landing sections appear as <code>/#anchor</code> — set anchors on the section edit page.</small>
                                    </div>
                                    <div class="form-group">
                                        <label>Parent (makes this a dropdown entry)</label>
                                        <select name="parent_id" class="form-control">
                                            <option value="">— Top level —</option>
                                            @foreach($menuItems->whereNull('parent_id')->where('is_button', false) as $parentOption)
                                                <option value="{{ $parentOption->id }}">{{ $parentOption->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="is_button" value="1" class="form-check-input" id="is_button">
                                        <label class="form-check-label" for="is_button">Display as CTA Button</label>
                                    </div>
                                    <div class="form-check">
                                        <input type="checkbox" name="target" value="_blank" class="form-check-input" id="target_blank">
                                        <label class="form-check-label" for="target_blank">Open in new tab</label>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> Add Item</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: FOOTER COLUMNS --}}
            <div class="tab-pane fade" id="content-footer" role="tabpanel" aria-labelledby="tab-footer">
                <div class="alert alert-light border">
                    <i class="fas fa-info-circle text-info"></i>
                    These link columns render between the company info and the Get&nbsp;Started block in the public footer.
                </div>
                <form action="{{ route('superadmin.menu.footer.update') }}" method="POST">
                    @csrf
                    <div id="footer-columns">
                        @foreach($footerColumns as $ci => $column)
                            <div class="card footer-column-card">
                                <div class="card-header d-flex justify-content-between align-items-center py-2">
                                    <input type="text" name="columns[{{ $ci }}][title]" class="form-control form-control-sm w-50" value="{{ $column->title }}" placeholder="Column title" required>
                                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="this.closest('.footer-column-card').remove()"><i class="fas fa-trash"></i> Remove column</button>
                                </div>
                                <div class="card-body py-2">
                                    <div class="footer-links">
                                        @foreach($column->links ?? [] as $li => $link)
                                            <div class="form-row align-items-center mb-2 footer-link-row">
                                                <div class="col-4"><input type="text" name="columns[{{ $ci }}][links][{{ $li }}][label]" class="form-control form-control-sm" value="{{ $link['label'] ?? '' }}" placeholder="Label" required></div>
                                                <div class="col-5"><input type="text" name="columns[{{ $ci }}][links][{{ $li }}][url]" class="form-control form-control-sm" list="link-suggestions" value="{{ $link['url'] ?? '' }}" placeholder="URL" required></div>
                                                <div class="col-2">
                                                    <select name="columns[{{ $ci }}][links][{{ $li }}][target]" class="form-control form-control-sm">
                                                        <option value="">Same tab</option>
                                                        <option value="_blank" {{ ($link['target'] ?? '') === '_blank' ? 'selected' : '' }}>New tab</option>
                                                    </select>
                                                </div>
                                                <div class="col-1"><button type="button" class="btn btn-xs btn-outline-danger" onclick="this.closest('.footer-link-row').remove()"><i class="fas fa-times"></i></button></div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-secondary add-footer-link"><i class="fas fa-plus"></i> Add link</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="add-footer-column"><i class="fas fa-plus"></i> Add Column</button>
                    <hr>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Footer</button>
                </form>
            </div>

            {{-- TAB 3: APPEARANCE SETTINGS --}}
            <div class="tab-pane fade" id="content-settings" role="tabpanel" aria-labelledby="tab-settings">
                <form action="{{ route('superadmin.menu.settings.update') }}" method="POST">
                    @csrf

                    @php
                        $brandColor = $settings['front_primary_color'] ?? '#f26a0f';
                        // Curated header presets — each sets style/bg/text/sticky as a coherent group.
                        $headerPresets = [
                            'classic' => ['label' => 'Classic Light', 'style' => 'glass', 'bg' => '#ffffff', 'text' => '#333333', 'sticky' => 1, 'desc' => 'White glass blur — safe default'],
                            'soft' => ['label' => 'Warm Solid', 'style' => 'solid', 'bg' => '#fcf9f7', 'text' => '#1a1a2e', 'sticky' => 1, 'desc' => 'Warm off-white, matches section backgrounds'],
                            'brand' => ['label' => 'Solid Brand', 'style' => 'solid', 'bg' => $brandColor, 'text' => '#ffffff', 'sticky' => 1, 'desc' => 'Your brand color as the navbar'],
                            'midnight' => ['label' => 'Midnight', 'style' => 'solid', 'bg' => '#1a1a2e', 'text' => '#ffffff', 'sticky' => 1, 'desc' => 'Dark navbar for dark-styled pages'],
                        ];
                        $currentStyle = $settings['front_nav_style'] ?? 'glass';
                        $currentBg = strtolower($settings['front_nav_bg_color'] ?? '#ffffff');
                        $currentText = strtolower($settings['front_nav_text_color'] ?? '#333333');
                    @endphp
                    <h4 class="mb-3 text-secondary border-bottom pb-2"><i class="fas fa-magic mr-2"></i> Header Presets</h4>
                    <p class="text-muted small mb-3">One click sets the navbar style, colors and sticky mode as a matched set. Fine-tune below afterwards if needed.</p>
                    <div class="row mb-4">
                        @foreach($headerPresets as $presetKey => $preset)
                            @php
                                $isActive = $currentStyle === $preset['style']
                                    && $currentBg === strtolower($preset['bg'])
                                    && $currentText === strtolower($preset['text']);
                            @endphp
                            <div class="col-lg-3 col-md-6 mb-2">
                                <div class="hp-card {{ $isActive ? 'active' : '' }}" data-style="{{ $preset['style'] }}" data-bg="{{ $preset['bg'] }}" data-text="{{ $preset['text'] }}" data-sticky="{{ $preset['sticky'] }}" role="button">
                                    {{-- mini navbar strip preview --}}
                                    <div class="hp-strip" style="background: {{ $preset['style'] === 'transparent' ? 'repeating-linear-gradient(45deg,#f3f4f6,#f3f4f6 6px,#fff 6px,#fff 12px)' : $preset['bg'] }};">
                                        <span class="hp-dot" style="background: {{ $preset['text'] }};"></span>
                                        <span class="hp-line" style="background: {{ $preset['text'] }}; opacity: .7;"></span>
                                        <span class="hp-line" style="background: {{ $preset['text'] }}; opacity: .7;"></span>
                                        <span class="hp-pill" style="background: {{ $brandColor }};"></span>
                                    </div>
                                    <div class="px-2 py-2">
                                        <div class="hp-name">{{ $preset['label'] }} @if($isActive)<i class="fas fa-check-circle text-primary ml-1"></i>@endif</div>
                                        <div class="hp-desc">{{ $preset['desc'] }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <h4 class="mb-3 text-secondary border-bottom pb-2"><i class="fas fa-sliders-h mr-2"></i> Advanced (fine-tune)</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Navbar Style</label>
                                <select name="front_nav_style" class="form-control">
                                    <option value="glass" {{ ($settings['front_nav_style'] ?? '') == 'glass' ? 'selected' : '' }}>Glassmorphism (Blur)</option>
                                    <option value="solid" {{ ($settings['front_nav_style'] ?? '') == 'solid' ? 'selected' : '' }}>Solid Color</option>
                                    <option value="transparent" {{ ($settings['front_nav_style'] ?? '') == 'transparent' ? 'selected' : '' }}>Transparent (Overlay)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Background Color (for Solid/Glass tint)</label>
                                <input type="color" name="front_nav_bg_color" class="form-control" value="{{ $settings['front_nav_bg_color'] ?? '#ffffff' }}" style="height: 50px;">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Text/Link Color</label>
                                <input type="color" name="front_nav_text_color" class="form-control" value="{{ $settings['front_nav_text_color'] ?? '#333333' }}" style="height: 50px;">
                            </div>
                            <div class="form-group">
                                <div class="custom-control custom-switch mt-4">
                                    <input type="checkbox" class="custom-control-input" id="navSticky" name="front_nav_sticky" value="1" {{ ($settings['front_nav_sticky'] ?? 0) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="navSticky">Sticky Header (Stays on scroll)</label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Branding / Logo Style</label>
                                <select name="front_nav_logo_type" class="form-control">
                                    <option value="both" {{ ($settings['front_nav_logo_type'] ?? 'both') == 'both' ? 'selected' : '' }}>Logo Icon + School Name</option>
                                    <option value="logo" {{ ($settings['front_nav_logo_type'] ?? '') == 'logo' ? 'selected' : '' }}>Logo Icon Only</option>
                                    <option value="name" {{ ($settings['front_nav_logo_type'] ?? '') == 'name' ? 'selected' : '' }}>School Name Only</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <h4 class="mt-4 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-font mr-2"></i> Typography &amp; Effects</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Font Pair (headings + body)</label>
                                <select name="front_font_pair" class="form-control">
                                    @foreach(\App\Landing\FontPairs::all() as $pairKey => $pair)
                                        <option value="{{ $pairKey }}" {{ ($settings['front_font_pair'] ?? \App\Landing\FontPairs::DEFAULT) === $pairKey ? 'selected' : '' }}>{{ $pair['label'] }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">One curated pair for the whole public site — sections, blog and pages.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="d-block">Page Effects</label>
                            <input type="hidden" name="front_fx_progress" value="0">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="fxProgress" name="front_fx_progress" value="1" {{ ($settings['front_fx_progress'] ?? 0) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="fxProgress">Scroll progress bar (brand gradient, top of page)</label>
                            </div>
                            <input type="hidden" name="front_fx_reveal" value="0">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="fxReveal" name="front_fx_reveal" value="1" {{ ($settings['front_fx_reveal'] ?? 0) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="fxReveal">Reveal sections on scroll (subtle fade-up)</label>
                            </div>
                            <small class="text-muted">Both effects automatically switch off for visitors who prefer reduced motion.</small>
                        </div>
                    </div>

                    <h4 class="mt-4 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-shoe-prints mr-2"></i> Footer Styling</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Footer Background Color</label>
                                <input type="color" name="front_footer_bg_color" class="form-control" value="{{ $settings['front_footer_bg_color'] ?? '#1a1a2e' }}" style="height: 50px;">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Footer Text Color</label>
                                <input type="color" name="front_footer_text_color" class="form-control" value="{{ $settings['front_footer_text_color'] ?? '#cbd5e0' }}" style="height: 50px;">
                            </div>
                        </div>
                    </div>
                    
                    <h4 class="mt-4 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-paragraph mr-2"></i> Footer Content (Dynamic)</h4>
                    <div class="alert alert-light border">
                        <i class="fas fa-info-circle text-info"></i> Leave fields empty to hide them. Icons will automatically disappear if no link is provided.
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Company / School Name (Overrides App Name)</label>
                                <input type="text" name="front_footer_company_name" class="form-control" value="{{ $settings['front_footer_company_name'] ?? '' }}" placeholder="e.g. Projectworlds School">
                            </div>
                            <div class="form-group">
                                <label>Footer Description (About Us)</label>
                                <textarea name="front_footer_description" class="form-control" rows="3" placeholder="A short description about your school...">{{ $settings['front_footer_description'] ?? '' }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fab fa-facebook text-primary"></i> Facebook URL</label>
                                <input type="url" name="front_footer_social_facebook" class="form-control" value="{{ $settings['front_footer_social_facebook'] ?? '' }}">
                            </div>
                            <div class="form-group">
                                <label><i class="fab fa-twitter text-info"></i> Twitter URL</label>
                                <input type="url" name="front_footer_social_twitter" class="form-control" value="{{ $settings['front_footer_social_twitter'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fab fa-linkedin text-primary"></i> LinkedIn URL</label>
                                <input type="url" name="front_footer_social_linkedin" class="form-control" value="{{ $settings['front_footer_social_linkedin'] ?? '' }}">
                            </div>
                            <div class="form-group">
                                <label><i class="fab fa-instagram text-danger"></i> Instagram URL</label>
                                <input type="url" name="front_footer_social_instagram" class="form-control" value="{{ $settings['front_footer_social_instagram'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fab fa-youtube text-danger"></i> YouTube URL</label>
                                <input type="url" name="front_footer_social_youtube" class="form-control" value="{{ $settings['front_footer_social_youtube'] ?? '' }}">
                            </div>
                            <div class="form-group">
                                <label><i class="fab fa-github text-dark"></i> GitHub URL</label>
                                <input type="url" name="front_footer_social_github" class="form-control" value="{{ $settings['front_footer_social_github'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fab fa-whatsapp text-success"></i> WhatsApp Link (wa.me/…)</label>
                                <input type="url" name="front_footer_social_whatsapp" class="form-control" value="{{ $settings['front_footer_social_whatsapp'] ?? '' }}" placeholder="https://wa.me/916263056779">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Footer Copyright Text</label>
                                <input type="text" name="front_footer_copyright" class="form-control" value="{{ $settings['front_footer_copyright'] ?? '' }}" placeholder="© 2024 School Name. All Rights Reserved.">
                            </div>
                        </div>
                    </div>

                    <h4 class="mt-4 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-search mr-2"></i> SEO (Homepage Meta Tags)</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>SEO Title</label>
                                <input type="text" name="front_seo_title" class="form-control" maxlength="120" value="{{ $settings['front_seo_title'] ?? '' }}" placeholder="Defaults to your App Name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>SEO Title Suffix (Tagline)</label>
                                <input type="text" name="front_seo_title_suffix" class="form-control" maxlength="120" value="{{ $settings['front_seo_title_suffix'] ?? '' }}" placeholder="The All-in-One School Management Solution">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Meta Description</label>
                                <textarea name="front_seo_description" class="form-control" rows="2" maxlength="300" placeholder="Shown in Google search results (~160 characters is ideal).">{{ $settings['front_seo_description'] ?? '' }}</textarea>
                            </div>
                            <div class="form-group">
                                <label>Meta Keywords</label>
                                <input type="text" name="front_seo_keywords" class="form-control" maxlength="300" value="{{ $settings['front_seo_keywords'] ?? '' }}" placeholder="school ERP, school management software, …">
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .hp-card {
        border: 2px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
        cursor: pointer;
        background: #fff;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .hp-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 4px 14px rgba(17, 24, 39, .08); }
    .hp-card.active { border-color: var(--tpl-primary); }
    .hp-strip {
        height: 34px;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 0 10px;
        border-bottom: 1px solid #f3f4f6;
    }
    .hp-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .hp-line { width: 22px; height: 4px; border-radius: 2px; }
    .hp-pill { width: 26px; height: 10px; border-radius: 999px; margin-left: auto; }
    .hp-name { font-size: .85rem; font-weight: 600; color: #111827; }
    .hp-desc { font-size: .72rem; color: #6b7280; }
</style>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/code-jquery-com-jquery-ui.js') }}"></script>
<script>
    $(function() {
        $("#sortable-menu").sortable({
            update: function(event, ui) {
                var order = $(this).sortable('toArray', { attribute: 'data-id' });
                $.post("{{ route('superadmin.menu.reorder') }}", { _token: '{{ csrf_token() }}', order: order });
            }
        }).disableSelection();

        // ── Footer columns repeater ──
        var colIdx = 100; // fresh indexes; server re-numbers on save

        function linkRow(ci, li) {
            return '<div class="form-row align-items-center mb-2 footer-link-row">' +
                '<div class="col-4"><input type="text" name="columns[' + ci + '][links][' + li + '][label]" class="form-control form-control-sm" placeholder="Label" required></div>' +
                '<div class="col-5"><input type="text" name="columns[' + ci + '][links][' + li + '][url]" class="form-control form-control-sm" list="link-suggestions" placeholder="URL" required></div>' +
                '<div class="col-2"><select name="columns[' + ci + '][links][' + li + '][target]" class="form-control form-control-sm"><option value="">Same tab</option><option value="_blank">New tab</option></select></div>' +
                '<div class="col-1"><button type="button" class="btn btn-xs btn-outline-danger" onclick="this.closest(\'.footer-link-row\').remove()"><i class="fas fa-times"></i></button></div>' +
                '</div>';
        }

        $('#add-footer-column').on('click', function() {
            var ci = colIdx++;
            $('#footer-columns').append(
                '<div class="card footer-column-card" data-ci="' + ci + '" data-li="1">' +
                '<div class="card-header d-flex justify-content-between align-items-center py-2">' +
                '<input type="text" name="columns[' + ci + '][title]" class="form-control form-control-sm w-50" placeholder="Column title" required>' +
                '<button type="button" class="btn btn-xs btn-outline-danger" onclick="this.closest(\'.footer-column-card\').remove()"><i class="fas fa-trash"></i> Remove column</button>' +
                '</div>' +
                '<div class="card-body py-2"><div class="footer-links">' + linkRow(ci, 0) + '</div>' +
                '<button type="button" class="btn btn-xs btn-outline-secondary add-footer-link"><i class="fas fa-plus"></i> Add link</button></div>' +
                '</div>'
            );
        });

        // ── Header presets: fill the Advanced fields as a matched set ──
        $('.hp-card').on('click', function() {
            $('.hp-card').removeClass('active');
            $(this).addClass('active');
            $('select[name="front_nav_style"]').val($(this).data('style'));
            $('input[name="front_nav_bg_color"]').val($(this).data('bg'));
            $('input[name="front_nav_text_color"]').val($(this).data('text'));
            $('#navSticky').prop('checked', !!$(this).data('sticky'));
        });

        $('#footer-columns').on('click', '.add-footer-link', function() {
            var card = $(this).closest('.footer-column-card');
            var ci = card.data('ci');
            if (ci === undefined) {
                // Server-rendered card: recover its index from an existing input name
                var name = card.find('input[name^="columns["]').first().attr('name') || 'columns[0]';
                ci = name.match(/columns\[(\d+)\]/)[1];
                card.data('ci', ci);
            }
            var li = card.data('li') || (card.find('.footer-link-row').length + 50);
            card.data('li', li + 1);
            card.find('.footer-links').append(linkRow(ci, li));
        });
    });
</script>
@stop