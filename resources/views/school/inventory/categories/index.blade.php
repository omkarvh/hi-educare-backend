@extends('adminlte::page')

@section('title', 'Item Categories')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'categories'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addModal">
        <i class="fas fa-plus mr-1"></i> Add Category
    </button>
</div>

<table id="categories-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Category</th>
            <th>Type</th>
            <th>Description</th>
            <th class="text-center">Items</th>
            <th class="text-right" style="width: 110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($categories as $category)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>
                <span class="ic-name">
                    @if($category->icon)<i class="{{ $category->icon }} ic-icon"></i>@endif
                    {{ $category->name }}
                </span>
            </td>
            <td>
                <span class="tpl-chip {{ $category->type === 'saleable' ? 'is-green' : 'is-muted' }}">
                    {{ ucfirst($category->type ?? 'consumable') }}
                </span>
            </td>
            <td>{{ $category->description ?: '—' }}</td>
            <td class="text-center">{{ $category->items_count }}</td>
            <td class="text-right text-nowrap">
                <button type="button" class="tpl-icon-btn edit-btn" title="Edit category"
                    data-action="{{ route('school.inventory.categories.update', $category) }}"
                    data-name="{{ $category->name }}"
                    data-type="{{ $category->type ?? 'consumable' }}"
                    data-description="{{ $category->description }}"
                    data-icon="{{ $category->icon }}">
                    <i class="fas fa-pen"></i>
                </button>
                <form action="{{ route('school.inventory.categories.destroy', $category) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Delete this category?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete category">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($categories->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-tags"></i></div>
            <div class="tpl-empty-title">No categories yet</div>
            <div class="tpl-empty-sub mb-3">Categories group your stock items and decide whether they can be sold.</div>
            <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addModal">
                <i class="fas fa-plus mr-1"></i> Add Category
            </button>
        </div>
    </div>
@endif

{{-- Add Modal --}}
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tags mr-2"></i>Add Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.inventory.categories.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" required>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="type">Type <span class="text-danger">*</span></label>
                        <select name="type" id="type" class="form-control" required>
                            <option value="consumable" @selected(old('type') === 'consumable')>Consumable</option>
                            <option value="saleable" @selected(old('type') === 'saleable')>Saleable</option>
                        </select>
                        <small class="form-text text-muted">Saleable items can be sold through Point of Sale.</small>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <input type="text" name="description" id="description" class="form-control" value="{{ old('description') }}">
                    </div>
                    <div class="form-group mb-0">
                        <label for="icon">Icon <span class="text-muted">(FontAwesome class)</span></label>
                        <input type="text" name="icon" id="icon" class="form-control" value="{{ old('icon') }}" placeholder="e.g. fas fa-pills">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen mr-2"></i>Edit Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="editForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_type">Type <span class="text-danger">*</span></label>
                        <select id="edit_type" name="type" class="form-control" required>
                            <option value="consumable">Consumable</option>
                            <option value="saleable">Saleable</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <input type="text" id="edit_description" name="description" class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <label for="edit_icon">Icon <span class="text-muted">(FontAwesome class)</span></label>
                        <input type="text" id="edit_icon" name="icon" class="form-control" placeholder="e.g. fas fa-pills">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .ic-name { font-weight: 600; color: var(--tpl-text); }
    .ic-icon { color: var(--tpl-primary); margin-right: 6px; width: 16px; text-align: center; }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#categories-table', {
        tplTitle: '<i class="fas fa-tags"></i> All Item Categories',
        tplView: { key: 'school-inventory-categories' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search categories…' }
    });

    // Delegated: DataTables detaches rows on other pages, so a direct bind
    // would only ever reach the rows visible when the page loaded.
    $(document).on('click', '.edit-btn', function() {
        $('#editForm').attr('action', $(this).data('action'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_type').val($(this).data('type'));
        $('#edit_description').val($(this).data('description'));
        $('#edit_icon').val($(this).data('icon'));
        $('#editModal').modal('show');
    });
});
</script>
@stop
