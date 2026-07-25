@csrf
<div class="form-group">
    <label>Role Name</label>
    @if(!empty($isProtected))
        {{-- Protected role: name is read-only --}}
        <input type="text" class="form-control bg-light" value="{{ $role->name }}" readonly disabled>
        <small class="text-muted"><i class="fas fa-lock mr-1"></i>System role name cannot be changed.</small>
    @else
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $role->name ?? '') }}" required>
        @error('name')
            <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
        @enderror
    @endif
</div>

@php
    $uiIcons   = config('permissions_ui.icons', []);
    $uiLabels  = config('permissions_ui.labels', []);
    $uiDefIcon = config('permissions_ui.default_icon', 'fas fa-folder');
    $selected  = $rolePermissions ?? [];

    // Pretty module name: override map, else title-case the key.
    $moduleLabel = function ($module) use ($uiLabels) {
        return $uiLabels[$module] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', $module));
    };
    // Human-readable label for a single permission (everything after the module).
    $permLabel = function ($name, $module) {
        $rest = trim(\Illuminate\Support\Str::after($name, $module), '.');
        $rest = $rest === '' ? 'manage' : $rest;
        return \Illuminate\Support\Str::title(str_replace(['.', '_'], ' ', $rest));
    };

    $totalCount    = collect($permissions)->flatMap(fn ($g) => $g)->count();
    $selectedCount = count($selected);
@endphp

<div class="form-group">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong>Permissions:</strong>
    </div>
    @error('permissions')
        <div class="text-danger mb-2"><strong>{{ $message }}</strong></div>
    @enderror

    {{-- Toolbar: live filter, running total, collapse-all --}}
    <div class="py-2 px-3 mb-3" style="background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm);">
        <div class="row align-items-center">
            <div class="col-md-6 mb-2 mb-md-0">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    </div>
                    <input type="text" id="permFilter" class="form-control" placeholder="Filter permissions…" autocomplete="off">
                </div>
            </div>
            <div class="col-md-6 text-md-right">
                <span class="text-muted small mr-3">
                    <strong id="permSelectedCount">{{ $selectedCount }}</strong> of {{ $totalCount }} selected
                </span>
                <button type="button" id="permCollapseAll" class="btn btn-sm tpl-btn-ghost">
                    <i class="fas fa-chevron-up mr-1"></i> Collapse all
                </button>
            </div>
        </div>
        <div id="permNoResults" class="text-muted small mt-2" style="display:none;">
            <i class="fas fa-info-circle mr-1"></i> No permissions match your filter.
        </div>
    </div>

    @foreach($permissions as $module => $permissionGroup)
        @php
            $icon         = $uiIcons[$module] ?? $uiDefIcon;
            $moduleTotal  = $permissionGroup->count();
            $moduleChosen = $permissionGroup->filter(fn ($p) => in_array($p->name, $selected))->count();
        @endphp
        <div class="tpl-card permission-module mb-2" data-module-card="{{ $module }}">
            <div class="py-2 px-3 permission-module-header" style="cursor:pointer; border-bottom: 1px solid var(--tpl-border);">
                <div class="d-flex align-items-center">
                    <label class="mb-0 mr-2" onclick="event.stopPropagation();" title="Select / deselect all in this module">
                        <input type="checkbox" class="module-toggle" data-module="{{ $module }}">
                    </label>
                    <i class="{{ $icon }} mr-2" style="color: var(--tpl-primary);"></i>
                    <span class="font-weight-bold" style="color: var(--tpl-text);">{{ $moduleLabel($module) }}</span>
                    <span class="badge badge-pill badge-info ml-2 module-count" data-module="{{ $module }}" data-total="{{ $moduleTotal }}">
                        {{ $moduleChosen }} / {{ $moduleTotal }}
                    </span>
                    <i class="fas fa-chevron-up ml-auto text-muted permission-module-caret"></i>
                </div>
            </div>
            <div class="py-2 px-3 permission-module-body">
                <div class="row">
                @foreach($permissionGroup as $permission)
                    <div class="col-md-4 col-sm-6 permission-item mb-2"
                         data-perm="{{ $permission->name }}"
                         data-label="{{ \Illuminate\Support\Str::lower($permLabel($permission->name, $module)) }}">
                        <label class="mb-0 d-flex align-items-start">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                   class="permission-checkbox module-{{ $module }} mt-1 mr-2"
                                   {{ in_array($permission->name, $selected) ? 'checked' : '' }}>
                            <span>
                                {{ $permLabel($permission->name, $module) }}
                                <small class="text-muted d-block" style="font-family:monospace; font-size:11px;">{{ $permission->name }}</small>
                            </span>
                        </label>
                    </div>
                @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Role</button>

@push('css')
<style>
    /* The JS toggles badge-info (has selections) / badge-secondary (none) — re-tint both to tpl */
    .permission-module .module-count.badge-info { background: var(--tpl-primary); color: #fff; }
    .permission-module .module-count.badge-secondary { background: var(--tpl-divider); color: var(--tpl-text-2); }
</style>
@endpush

@push('js')
<script>
(function () {
    var allBoxes = Array.prototype.slice.call(document.querySelectorAll('.permission-checkbox'));

    // ---- Running total + per-module count badges ----
    function refreshCounts() {
        var selected = allBoxes.filter(function (cb) { return cb.checked; }).length;
        var totalEl = document.getElementById('permSelectedCount');
        if (totalEl) totalEl.textContent = selected;

        document.querySelectorAll('.module-count').forEach(function (badge) {
            var module = badge.dataset.module;
            var total = badge.dataset.total;
            var boxes = document.querySelectorAll('.module-' + CSS.escape(module));
            var chosen = Array.prototype.filter.call(boxes, function (cb) { return cb.checked; }).length;
            badge.textContent = chosen + ' / ' + total;
            badge.classList.toggle('badge-info', chosen > 0);
            badge.classList.toggle('badge-secondary', chosen === 0);

            // keep the module master toggle in sync
            var toggle = document.querySelector('.module-toggle[data-module="' + module + '"]');
            if (toggle) toggle.checked = (chosen > 0 && chosen === boxes.length);
        });
    }

    allBoxes.forEach(function (cb) { cb.addEventListener('change', refreshCounts); });

    // ---- Module master toggle ----
    document.querySelectorAll('.module-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            document.querySelectorAll('.module-' + CSS.escape(toggle.dataset.module)).forEach(function (cb) {
                cb.checked = toggle.checked;
            });
            refreshCounts();
        });
    });

    // ---- Collapse / expand a module ----
    function setCollapsed(card, collapsed) {
        var body = card.querySelector('.permission-module-body');
        var caret = card.querySelector('.permission-module-caret');
        if (body) body.style.display = collapsed ? 'none' : '';
        if (caret) {
            caret.classList.toggle('fa-chevron-up', !collapsed);
            caret.classList.toggle('fa-chevron-down', collapsed);
        }
    }
    document.querySelectorAll('.permission-module-header').forEach(function (header) {
        header.addEventListener('click', function () {
            var card = header.closest('.permission-module');
            var body = card.querySelector('.permission-module-body');
            setCollapsed(card, body.style.display !== 'none');
        });
    });

    // ---- Collapse all / expand all ----
    var collapseBtn = document.getElementById('permCollapseAll');
    if (collapseBtn) {
        collapseBtn.addEventListener('click', function () {
            var anyOpen = Array.prototype.some.call(
                document.querySelectorAll('.permission-module-body'),
                function (b) { return b.style.display !== 'none'; }
            );
            document.querySelectorAll('.permission-module').forEach(function (card) {
                setCollapsed(card, anyOpen);
            });
            collapseBtn.innerHTML = anyOpen
                ? '<i class="fas fa-chevron-down mr-1"></i> Expand all'
                : '<i class="fas fa-chevron-up mr-1"></i> Collapse all';
        });
    }

    // ---- Live filter ----
    var filter = document.getElementById('permFilter');
    if (filter) {
        filter.addEventListener('input', function () {
            var q = filter.value.trim().toLowerCase();
            var anyVisible = false;

            document.querySelectorAll('.permission-module').forEach(function (card) {
                var visibleInModule = 0;
                card.querySelectorAll('.permission-item').forEach(function (item) {
                    var hay = (item.dataset.perm + ' ' + item.dataset.label).toLowerCase();
                    var match = q === '' || hay.indexOf(q) !== -1;
                    item.style.display = match ? '' : 'none';
                    if (match) visibleInModule++;
                });
                card.style.display = visibleInModule ? '' : 'none';
                if (visibleInModule) anyVisible = true;
                // auto-expand while filtering so matches are visible
                if (q !== '') setCollapsed(card, false);
            });

            var noRes = document.getElementById('permNoResults');
            if (noRes) noRes.style.display = (q !== '' && !anyVisible) ? '' : 'none';
        });
    }

    refreshCounts();
})();
</script>
@endpush
