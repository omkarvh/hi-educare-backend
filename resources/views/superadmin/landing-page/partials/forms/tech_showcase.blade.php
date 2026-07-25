@php
    $content = is_array($section->content) ? $section->content : [];
    $techStack = $content['tech_stack'] ?? [];
    $included = $content['whats_included'] ?? [];
    $demoLinks = $content['demo_links'] ?? [];
    $requirements = $content['server_requirements'] ?? [];
    $highlights = $content['highlights'] ?? [];
@endphp

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> <strong>Script Seller Section</strong> — Showcase your tech stack, included items, demo links, and server requirements. Your SaaS clients can hide this via the Visibility toggle.
    <br><small class="text-muted"><strong>Tip:</strong> Use <code>{curly braces}</code> in the Title for gradient text. E.g. <code>Built for {Developers}</code></small>
</div>

{{-- SUBTITLE --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title">Section Settings</h3></div>
    <div class="card-body">
        <div class="form-group">
            <label>Subtitle / Tagline</label>
            <textarea name="subtitle" class="form-control" rows="2" placeholder="Complete source code with full ownership...">{{ old('subtitle', $section->subtitle) }}</textarea>
        </div>
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Version Number</label>
                    <input type="text" name="content[version]" class="form-control" value="{{ $content['version'] ?? '2.0' }}" placeholder="e.g. 2.0">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Last Updated</label>
                    <input type="text" name="content[last_updated]" class="form-control" value="{{ $content['last_updated'] ?? date('M Y') }}" placeholder="e.g. Apr 2026">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- HIGHLIGHTS STRIP --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-star mr-1"></i> Highlight Numbers</h3></div>
    <div class="card-body">
        <div id="ts_highlights_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ts-highlight"><i class="fas fa-plus"></i> Add Highlight</button>
    </div>
</div>

{{-- TECH STACK --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-microchip mr-1"></i> Tech Stack</h3></div>
    <div class="card-body">
        <div id="ts_stack_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ts-stack"><i class="fas fa-plus"></i> Add Technology</button>
    </div>
</div>

{{-- WHAT'S INCLUDED --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-box-open mr-1"></i> What's Included</h3></div>
    <div class="card-body">
        <div id="ts_included_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ts-included"><i class="fas fa-plus"></i> Add Item</button>
    </div>
</div>

{{-- DEMO LINKS --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-rocket mr-1"></i> Demo Links</h3></div>
    <div class="card-body">
        <div id="ts_demos_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ts-demo"><i class="fas fa-plus"></i> Add Demo Link</button>
    </div>
</div>

{{-- SERVER REQUIREMENTS --}}
<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-server mr-1"></i> Server Requirements</h3></div>
    <div class="card-body">
        <div id="ts_reqs_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ts-req"><i class="fas fa-plus"></i> Add Requirement</button>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    let idx = 1000;

    // ======== HIGHLIGHTS ========
    const existingHL = @json($highlights);
    function addHighlight(data) {
        data = data || {};
        const i = idx++;
        const num = (data.number || '').replace(/"/g, '&quot;');
        const label = (data.label || '').replace(/"/g, '&quot;');
        $('#ts_highlights_container').append(`
            <div class="ts-hl-item d-flex align-items-center mb-2 gap-2">
                <input type="text" name="content[highlights][${i}][number]" class="form-control form-control-sm" style="width:100px" placeholder="50+" value="${num}">
                <input type="text" name="content[highlights][${i}][label]" class="form-control form-control-sm" placeholder="Label (e.g. Modules)" value="${label}">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ts-hl-item').remove();"><i class="fas fa-trash"></i></button>
            </div>
        `);
    }
    (Array.isArray(existingHL) ? existingHL : Object.values(existingHL || {})).forEach(h => addHighlight(h));
    if (!existingHL || (Array.isArray(existingHL) && existingHL.length === 0)) { addHighlight({number:'50+',label:'Modules'}); addHighlight({number:'3',label:'Mobile Apps'}); }
    $('#add-ts-highlight').click(() => addHighlight());

    // ======== TECH STACK ========
    const existingStack = @json($techStack);
    function addStack(data) {
        data = data || {};
        const i = idx++;
        const name = (data.name || '').replace(/"/g, '&quot;');
        const icon = (data.icon || 'fas fa-code').replace(/"/g, '&quot;');
        const color = (data.color || '#6366f1').replace(/"/g, '&quot;');
        const desc = (data.desc || '').replace(/"/g, '&quot;');
        $('#ts_stack_container').append(`
            <div class="ts-stack-item card border mb-2">
                <div class="card-body p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3"><input type="text" name="content[tech_stack][${i}][name]" class="form-control form-control-sm" placeholder="Laravel 12" value="${name}"></div>
                        <div class="col-md-2"><input type="text" name="content[tech_stack][${i}][icon]" class="form-control form-control-sm" placeholder="fab fa-laravel" value="${icon}"></div>
                        <div class="col-md-2"><input type="color" name="content[tech_stack][${i}][color]" class="form-control form-control-sm form-control-color" value="${color}" style="height:31px"></div>
                        <div class="col-md-3"><input type="text" name="content[tech_stack][${i}][desc]" class="form-control form-control-sm" placeholder="Backend Framework" value="${desc}"></div>
                        <div class="col-md-2 text-right"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ts-stack-item').remove();"><i class="fas fa-trash"></i></button></div>
                    </div>
                </div>
            </div>
        `);
    }
    (Array.isArray(existingStack) ? existingStack : Object.values(existingStack || {})).forEach(s => addStack(s));
    if (!existingStack || (Array.isArray(existingStack) && existingStack.length === 0)) addStack();
    $('#add-ts-stack').click(() => addStack());

    // ======== WHAT'S INCLUDED ========
    const existingInc = @json($included);
    function addIncluded(data) {
        data = data || {};
        const i = idx++;
        const icon = (data.icon || 'fas fa-check').replace(/"/g, '&quot;');
        const title = (data.title || '').replace(/"/g, '&quot;');
        const desc = (data.desc || '').replace(/"/g, '&quot;');
        $('#ts_included_container').append(`
            <div class="ts-inc-item card border mb-2">
                <div class="card-body p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-2"><input type="text" name="content[whats_included][${i}][icon]" class="form-control form-control-sm" placeholder="fas fa-code" value="${icon}"></div>
                        <div class="col-md-3"><input type="text" name="content[whats_included][${i}][title]" class="form-control form-control-sm" placeholder="Full Source Code" value="${title}"></div>
                        <div class="col-md-5"><input type="text" name="content[whats_included][${i}][desc]" class="form-control form-control-sm" placeholder="Description..." value="${desc}"></div>
                        <div class="col-md-2 text-right"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ts-inc-item').remove();"><i class="fas fa-trash"></i></button></div>
                    </div>
                </div>
            </div>
        `);
    }
    (Array.isArray(existingInc) ? existingInc : Object.values(existingInc || {})).forEach(i => addIncluded(i));
    if (!existingInc || (Array.isArray(existingInc) && existingInc.length === 0)) addIncluded();
    $('#add-ts-included').click(() => addIncluded());

    // ======== DEMO LINKS ========
    const existingDemos = @json($demoLinks);
    function addDemo(data) {
        data = data || {};
        const i = idx++;
        const label = (data.label || '').replace(/"/g, '&quot;');
        const url = (data.url || '').replace(/"/g, '&quot;');
        const icon = (data.icon || 'fas fa-link').replace(/"/g, '&quot;');
        const type = data.type || 'secondary';
        $('#ts_demos_container').append(`
            <div class="ts-demo-item card border mb-2">
                <div class="card-body p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3"><input type="text" name="content[demo_links][${i}][label]" class="form-control form-control-sm" placeholder="Live Admin Demo" value="${label}"></div>
                        <div class="col-md-3"><input type="text" name="content[demo_links][${i}][url]" class="form-control form-control-sm" placeholder="https://demo.example.com" value="${url}"></div>
                        <div class="col-md-2"><input type="text" name="content[demo_links][${i}][icon]" class="form-control form-control-sm" placeholder="fas fa-link" value="${icon}"></div>
                        <div class="col-md-2">
                            <select name="content[demo_links][${i}][type]" class="form-control form-control-sm">
                                <option value="primary" ${type==='primary'?'selected':''}>Primary (Green)</option>
                                <option value="success" ${type==='success'?'selected':''}>Success (Light Green)</option>
                                <option value="info" ${type==='info'?'selected':''}>Info (Cyan)</option>
                                <option value="secondary" ${type==='secondary'?'selected':''}>Secondary (Gray)</option>
                            </select>
                        </div>
                        <div class="col-md-2 text-right"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ts-demo-item').remove();"><i class="fas fa-trash"></i></button></div>
                    </div>
                </div>
            </div>
        `);
    }
    (Array.isArray(existingDemos) ? existingDemos : Object.values(existingDemos || {})).forEach(d => addDemo(d));
    if (!existingDemos || (Array.isArray(existingDemos) && existingDemos.length === 0)) addDemo();
    $('#add-ts-demo').click(() => addDemo());

    // ======== SERVER REQUIREMENTS ========
    const existingReqs = @json($requirements);
    function addReq(val) {
        val = val || '';
        const i = idx++;
        if (typeof val === 'object') val = val.toString();
        val = val.replace(/"/g, '&quot;');
        $('#ts_reqs_container').append(`
            <div class="ts-req-item d-flex align-items-center mb-2 gap-2">
                <input type="text" name="content[server_requirements][${i}]" class="form-control form-control-sm" placeholder="PHP 8.2+" value="${val}">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ts-req-item').remove();"><i class="fas fa-trash"></i></button>
            </div>
        `);
    }
    (Array.isArray(existingReqs) ? existingReqs : Object.values(existingReqs || {})).forEach(r => addReq(r));
    if (!existingReqs || (Array.isArray(existingReqs) && existingReqs.length === 0)) { addReq('PHP 8.2+'); addReq('MySQL 8.0+'); }
    $('#add-ts-req').click(() => addReq());
});
</script>
@endpush
