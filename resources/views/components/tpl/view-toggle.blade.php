{{--
    storageKey: unique per page, e.g. "school-backups"
    target: selector of the wrapper holding .tpl-view-list / .tpl-view-grid
--}}
@props([
    'storageKey',
    'target',
    'default' => 'list',
])

{{--
    List/grid view toggle (tpl design system).
    The target wrapper must contain a `.tpl-view-list` child and a `.tpl-view-grid`
    child; the toggle switches d-none between them and persists the choice in
    localStorage under "tpl-view:{storageKey}".
    Hidden on mobile — there the list view's .tpl-table-stack takes over.
--}}
<div class="tpl-view-toggle d-none d-md-inline-flex"
     data-tpl-view-key="{{ $storageKey }}"
     data-tpl-view-target="{{ $target }}"
     data-tpl-view-default="{{ $default }}">
    <button type="button" class="tpl-vt-btn" data-view="list" title="List view" aria-label="List view">
        <i class="fas fa-list"></i>
    </button>
    <button type="button" class="tpl-vt-btn" data-view="grid" title="Grid view" aria-label="Grid view">
        <i class="fas fa-th-large"></i>
    </button>
</div>

@once
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.tpl-view-toggle[data-tpl-view-key]').forEach(function (toggle) {
            var key = 'tpl-view:' + toggle.dataset.tplViewKey;
            var target = document.querySelector(toggle.dataset.tplViewTarget);
            if (!target) return;
            var listPane = target.querySelector('.tpl-view-list');
            var gridPane = target.querySelector('.tpl-view-grid');
            if (!listPane || !gridPane) return;

            function apply(view) {
                listPane.classList.toggle('d-none', view !== 'list');
                gridPane.classList.toggle('d-none', view !== 'grid');
                toggle.querySelectorAll('.tpl-vt-btn').forEach(function (btn) {
                    btn.classList.toggle('active', btn.dataset.view === view);
                });
            }

            var saved;
            try { saved = localStorage.getItem(key); } catch (e) { saved = null; }
            apply(saved === 'grid' || saved === 'list' ? saved : (toggle.dataset.tplViewDefault || 'list'));

            toggle.querySelectorAll('.tpl-vt-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    apply(btn.dataset.view);
                    try { localStorage.setItem(key, btn.dataset.view); } catch (e) {}
                });
            });
        });
    });
</script>
@endpush
@endonce
