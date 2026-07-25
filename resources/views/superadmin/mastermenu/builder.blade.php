@extends('adminlte::page')

@section('title', 'Ultimate Menu Builder')

@section('plugins.Sweetalert2', true)
@section('plugins.Nestable2', true)

@section('content_header')
    <h1>Ultimate Menu Builder</h1>
@stop

@section('content')

<div class="row">
    <div class="col-md-4">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-puzzle-piece mr-1"></i> Available Items</h3>
            </div>
            <div class="card-body" style="height: 70vh; overflow-y: auto;">
                <p class="text-muted small">Drag items to the structure on the right.</p>
                <div class="dd" id="nestable-palette">
                    <ol class="dd-list">
                        @foreach($paletteItems as $item)
                            <li class="dd-item" data-id="{{ $item->id }}">
                                <div class="dd-handle">
                                    <i class="{{ $item->icon ?? 'fas fa-fw fa-bars' }} mr-2"></i><strong>{{ $item->name }}</strong>
                                    @if($item->is_header)
                                        <span class="badge bg-info ml-2">Header</span>
                                    @elseif(!$item->route)
                                        <span class="badge bg-secondary ml-2">Group</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card card-outline card-success">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="fas fa-sitemap mr-1"></i> Active Menu Structure</h3>
                    <div class="d-flex align-items-center">
                        <select id="roleSelector" class="form-control form-control-sm mr-2" style="width: 250px;">
                            <option value="">-- Select a Role to Edit --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button id="saveMenuBtn" class="btn btn-sm btn-success" disabled>
                            <i class="fas fa-save"></i> Save Menu
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <p id="builder-placeholder" class="text-muted">Please select a role to begin building its menu.</p>
                <div class="dd" id="menu-builder" style="display: none;">
                    <ol class="dd-list"></ol>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .dd-item { position: relative; }
    .dd-handle { 
        height: auto; 
        padding: 10px; 
        border-radius: 3px; 
        border: 1px solid #ddd; 
        background: #fafafa; 
        cursor: grab; 
        padding-right: 40px; 
    }
    .dd-placeholder { background: #f2fbff; border: 1px dashed #b6bcbf; }
    .item-remove-btn {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        cursor: pointer;
        color: #dc3545;
        font-weight: bold;
        z-index: 10;
    }
    .item-remove-btn:hover { color: #a71d2a; }
</style>
@endpush

@push('js')
<script>
$(function () {
    let currentRoleId = null;

    $('#nestable-palette, #menu-builder').nestable({ group: 'menu', maxDepth: 3 });

    $('#roleSelector').on('change', function() {
        currentRoleId = $(this).val();
        const $builder = $('#menu-builder');
        const $placeholder = $('#builder-placeholder');
        const $saveBtn = $('#saveMenuBtn');
        
        if (!currentRoleId) {
            $builder.hide();
            $placeholder.show().text('Please select a role to begin building its menu.');
            $saveBtn.prop('disabled', true);
            return;
        }

        $builder.hide();
        $placeholder.show().html('<i class="fas fa-spinner fa-spin"></i> Loading menu...');
        $saveBtn.prop('disabled', true);
        
        let url = `{{ url('superadmin/master-menu/structure') }}/${currentRoleId}`;

        $.get(url, function(data) {
            let html = buildNestableHtml(data);
            $builder.find('.dd-list').html(html);
            $placeholder.hide();
            $builder.show();
            $saveBtn.prop('disabled', false);
        });
    });

    function buildNestableHtml(items) {
        if (!items || items.length === 0) return '';
        let html = '';
        items.forEach(function(item) {
            let menuItem = item.menu_item;
            if (!menuItem) return;
            html += `<li class="dd-item" data-id="${menuItem.id}">`;
            html += `  <i class="fas fa-times item-remove-btn" title="Remove Item"></i>`;
            html += `  <div class="dd-handle"><i class="${menuItem.icon || 'fas fa-fw fa-bars'} mr-2"></i><strong>${menuItem.name}</strong></div>`;
            if (item.children && item.children.length > 0) {
                html += '<ol class="dd-list">' + buildNestableHtml(item.children) + '</ol>';
            }
            html += `</li>`;
        });
        return html;
    }
    
    $('#menu-builder').on('mousedown', '.item-remove-btn', function(e) { e.stopPropagation(); });

    $('#menu-builder').on('click', '.item-remove-btn', function(e) {
        e.preventDefault();
        const itemToRemove = $(this).closest('li.dd-item');
        Swal.fire({
            title: 'Remove this item?',
            text: "This will remove the item and all its children.",
            type: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.value) {
                itemToRemove.remove();
            }
        });
    });

    // --- *** THE CORRECT RECURSIVE FUNCTION *** ---
    function buildStructureManually($list) {
        let structure = [];
        // Find only the direct children 'li' elements of the current list
        $list.children('li.dd-item').each(function() {
            let $item = $(this);
            let currentItem = { id: $item.data('id') };
            
            // Check if this item has a nested <ol> list
            let $childrenList = $item.children('ol.dd-list');
            
            // If a nested list exists AND it has items, call this function again on that list
            if ($childrenList.length > 0 && $childrenList.children('li.dd-item').length > 0) {
                currentItem.children = buildStructureManually($childrenList); // RECURSION HAPPENS HERE
            }
            
            structure.push(currentItem);
        });
        return structure;
    }

    // --- SAVE BUTTON LOGIC ---
    $('#saveMenuBtn').on('click', function() {
        if (!currentRoleId) {
            Swal.fire('Error!', 'Please select a role first.', 'error');
            return;
        }
        
        let structure = buildStructureManually($('#menu-builder > .dd-list'));
        
        console.log('CRITICAL LOG: Manually built structure:', structure);
        
        let button = $(this);
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        let url = `{{ url('superadmin/master-menu/structure') }}/${currentRoleId}`;

        $.ajax({
            url: url,
            type: 'POST',
            data: { 
                _token: '{{ csrf_token() }}', 
                structure: JSON.stringify(structure) 
            },
            success: function(response) { 
                Swal.fire('Success!', response.message, 'success'); 
            },
            error: function(xhr) {
                Swal.fire('Error!', 'An unknown error occurred.', 'error');
                console.error('Save failed:', xhr.responseText);
            },
            complete: function() { 
                button.prop('disabled', false).html('<i class="fas fa-save"></i> Save Menu'); 
            }
        });
    });
});
</script>
@endpush