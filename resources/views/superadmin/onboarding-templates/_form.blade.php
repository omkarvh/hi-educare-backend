{{-- Shared create/edit form. Vars: $template, $itemTypes, $action, $method --}}
@if ($errors->any())
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i> Please fix the following:
        <ul class="mb-0 mt-1 pl-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form action="{{ $action }}" method="POST" class="tpl-form">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif

    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <h3 class="tpl-card-title"><i class="fas fa-sliders-h"></i> Template Details</h3>
        </div>
        <div class="tpl-card-body">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $template->name) }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Region / Country Code</label>
                    <input type="text" name="country_code" class="form-control" value="{{ old('country_code', $template->country_code) }}" placeholder="IN (blank = global)" maxlength="8">
                </div>
                <div class="form-group col-md-3">
                    <label>Board</label>
                    <input type="text" name="board" class="form-control" value="{{ old('board', $template->board) }}" placeholder="CBSE / CBC / National">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" class="form-control">{{ old('description', $template->description) }}</textarea>
            </div>
            <div class="form-row align-items-center">
                <div class="form-group col-md-3">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $template->sort_order ?? 0) }}" min="0">
                </div>
                <div class="form-group col-md-3">
                    <label class="d-block">Status</label>
                    <label class="tpl-switch-row mt-1">
                        <span class="tpl-switch">
                            <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $template->is_active ?? true))>
                            <span class="slider"></span>
                        </span>
                        <span>Active</span>
                    </label>
                </div>
                <div class="form-group col-md-3">
                    <label class="d-block">Default</label>
                    <label class="tpl-switch-row mt-1">
                        <span class="tpl-switch">
                            <input type="checkbox" id="is_default" name="is_default" value="1" @checked(old('is_default', $template->is_default ?? false))>
                            <span class="slider"></span>
                        </span>
                        <span>Default for region</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <h3 class="tpl-card-title"><i class="fas fa-list-ul"></i> Preset Items</h3>
            <div class="btn-group">
                <button type="button" class="btn tpl-btn-primary btn-sm dropdown-toggle" data-toggle="dropdown">
                    <i class="fas fa-plus mr-1"></i> Add Item
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    @foreach($itemTypes as $typeKey => $typeLabel)
                        <a class="dropdown-item add-item-btn" href="#" data-type="{{ $typeKey }}">{{ $typeLabel }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="tpl-card-body">
            <div id="items-container">
                @foreach($template->items as $i => $item)
                    @include('superadmin.onboarding-templates._item_card', [
                        'i' => $i,
                        'type' => $item->type,
                        'data' => ['label' => $item->label, 'icon' => $item->icon, 'payload' => $item->payload],
                        'itemTypes' => $itemTypes,
                    ])
                @endforeach
            </div>
            <p class="text-muted small mb-0" id="no-items-hint" style="display:none;">No items yet — use “Add Item”.</p>
        </div>
    </div>

    <div class="mb-5 d-flex flex-wrap" style="gap: 8px;">
        @if($method === 'PUT' && config('app.demo_mode'))
        {{-- Editing an existing template is blocked in demo mode; creating is allowed. --}}
        <button type="button" class="btn tpl-btn-ghost" disabled title="Editing an existing template is disabled in demo mode for security"><i class="fas fa-lock mr-1"></i> Editing disabled in demo mode</button>
        @else
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Template</button>
        @endif
        <a href="{{ route('superadmin.onboarding-templates.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    </div>
</form>

{{-- Hidden JS templates: one blank card per item type, with __INDEX__ placeholder --}}
<div id="item-templates" style="display:none;">
    @foreach($itemTypes as $typeKey => $typeLabel)
        <div data-type="{{ $typeKey }}">
            @include('superadmin.onboarding-templates._item_card', ['i' => '__INDEX__', 'type' => $typeKey, 'data' => [], 'itemTypes' => $itemTypes])
        </div>
    @endforeach
</div>

@section('css')
<style>
    .tpl-switch-row { display: flex; align-items: center; gap: 10px; cursor: pointer; margin: 0; font-weight: 600; color: var(--tpl-text); }

    .tpl-item-card { border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); background: #fff; overflow: hidden; }
    .tpl-item-head {
        display: flex; align-items: center; justify-content: space-between;
        padding: 8px 12px; background: var(--tpl-bg-soft);
        border-bottom: 1px solid var(--tpl-line); font-size: 13.5px; color: var(--tpl-text);
    }
    .tpl-item-body { padding: 12px; }
    .tpl-item-remove {
        border: 1px solid var(--tpl-red-soft); background: var(--tpl-red-soft); color: var(--tpl-red);
        border-radius: 6px; font-size: 12px; padding: 3px 10px; cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .tpl-item-remove:hover { background: #fde0e0; border-color: var(--tpl-red); }
</style>
@stop

@push('js')
<script>
(function () {
    let idx = {{ $template->items->count() }};
    const container = document.getElementById('items-container');
    const templates = document.getElementById('item-templates');
    const hint = document.getElementById('no-items-hint');

    function refreshHint() {
        hint.style.display = container.querySelectorAll('.item-card').length ? 'none' : 'block';
    }

    document.querySelectorAll('.add-item-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const type = this.dataset.type;
            const tpl = templates.querySelector('[data-type="' + type + '"] .item-card');
            if (!tpl) return;
            const html = tpl.outerHTML.replace(/__INDEX__/g, idx++);
            container.insertAdjacentHTML('beforeend', html);
            refreshHint();
        });
    });

    container.addEventListener('click', function (e) {
        const rm = e.target.closest('.remove-item');
        if (rm) {
            rm.closest('.item-card').remove();
            refreshHint();
        }
    });

    refreshHint();
})();
</script>
@endpush
