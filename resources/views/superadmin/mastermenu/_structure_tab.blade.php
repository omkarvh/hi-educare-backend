<div class="d-flex justify-content-between mb-3">
    <span>Drag and drop to set the default hierarchy. Use the "Edit" modal to control role visibility.</span>
    <div>
        <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#addMenuItemModal">
            <i class="fas fa-plus"></i> Add New Item
        </button>
        <button id="saveMenuOrderBtn" class="btn btn-sm btn-primary">
            <i class="fas fa-save"></i> Save Structure
        </button>
    </div>
</div>
<div class="dd" id="nestable-menu">
    <ol class="dd-list">
        @forelse ($menuItems as $item)
            @include('superadmin.mastermenu._item', ['item' => $item])
        @empty
            <div class="dd-empty"></div>
        @endforelse
    </ol>
</div>

{{-- Include CSS and JS specific to this tab --}}
@include('superadmin.mastermenu._structure_js_css')