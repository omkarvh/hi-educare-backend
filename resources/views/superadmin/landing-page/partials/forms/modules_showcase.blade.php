@php
    $content = is_array($section->content) ? $section->content : [];
    $categories = $content['categories'] ?? [];
    $modules = $content['modules'] ?? [];
@endphp

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> <strong>Modules Showcase</strong> — Display all your ERP modules in a filterable dark-themed grid.
    <br><small class="text-muted"><strong>Tip:</strong> Use <code>{curly braces}</code> in the Title for gradient text.</small>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title">Section Settings</h3></div>
    <div class="card-body">
        <div class="form-group">
            <label>Subtitle</label>
            <textarea name="subtitle" class="form-control" rows="2">{{ old('subtitle', $section->subtitle) }}</textarea>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-tags mr-1"></i> Categories</h3></div>
    <div class="card-body">
        <div id="ms_cats_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ms-cat"><i class="fas fa-plus"></i> Add Category</button>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-cubes mr-1"></i> Modules</h3></div>
    <div class="card-body">
        <div id="ms_modules_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ms-module"><i class="fas fa-plus"></i> Add Module</button>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    let idx = 1000;

    // Categories
    const existingCats = @json($categories);
    function addCat(val) {
        const i = idx++;
        val = (val || '').replace(/"/g, '&quot;');
        $('#ms_cats_container').append(`
            <div class="ms-cat-item d-flex align-items-center mb-2 gap-2">
                <input type="text" name="content[categories][${i}]" class="form-control form-control-sm" placeholder="e.g. Finance" value="${val}">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ms-cat-item').remove();"><i class="fas fa-trash"></i></button>
            </div>
        `);
    }
    (Array.isArray(existingCats) ? existingCats : Object.values(existingCats || {})).forEach(c => addCat(c));
    if (!existingCats || (Array.isArray(existingCats) && existingCats.length === 0)) {
        ['Core', 'Academic', 'Finance', 'Communication'].forEach(c => addCat(c));
    }
    $('#add-ms-cat').click(() => addCat());

    // Modules
    const existingMods = @json($modules);
    function addModule(data) {
        data = data || {};
        const i = idx++;
        const name = (data.name || '').replace(/"/g, '&quot;');
        const icon = (data.icon || 'fas fa-cube').replace(/"/g, '&quot;');
        const category = (data.category || '').replace(/"/g, '&quot;');
        const desc = (data.desc || '').replace(/"/g, '&quot;');
        $('#ms_modules_container').append(`
            <div class="ms-mod-item card border mb-2">
                <div class="card-body p-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3"><input type="text" name="content[modules][${i}][name]" class="form-control form-control-sm" placeholder="Module Name" value="${name}"></div>
                        <div class="col-md-2"><input type="text" name="content[modules][${i}][icon]" class="form-control form-control-sm" placeholder="fas fa-icon" value="${icon}"></div>
                        <div class="col-md-2"><input type="text" name="content[modules][${i}][category]" class="form-control form-control-sm" placeholder="Category" value="${category}"></div>
                        <div class="col-md-3"><input type="text" name="content[modules][${i}][desc]" class="form-control form-control-sm" placeholder="Short description" value="${desc}"></div>
                        <div class="col-md-2 text-right"><button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ms-mod-item').remove();"><i class="fas fa-trash"></i></button></div>
                    </div>
                </div>
            </div>
        `);
    }
    (Array.isArray(existingMods) ? existingMods : Object.values(existingMods || {})).forEach(m => addModule(m));
    if (!existingMods || (Array.isArray(existingMods) && existingMods.length === 0)) addModule();
    $('#add-ms-module').click(() => addModule());
});
</script>
@endpush
