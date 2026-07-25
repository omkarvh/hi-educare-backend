@extends('adminlte::page')

@section('title', 'Manage Book Categories')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.library.partials.header', ['activeTab' => 'categories'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addCategoryModal">
        <i class="fas fa-plus mr-1"></i> Add New Category
    </button>
</div>

<table id="categories-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Category Name</th>
            <th>Books</th>
            <th class="text-right" style="width: 120px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($categories as $category)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="cat-name">{{ $category->name }}</td>
            <td data-order="{{ $category->books_count }}">
                <span class="tpl-chip {{ $category->books_count ? 'is-indigo' : 'is-muted' }}">
                    {{ $category->books_count }} {{ Str::plural('book', $category->books_count) }}
                </span>
            </td>
            <td class="text-right text-nowrap">
                <button type="button" class="tpl-icon-btn edit-btn" title="Edit category"
                        data-id="{{ $category->id }}"
                        data-name="{{ $category->name }}"
                        data-action="{{ route('school.library.categories.update', $category) }}">
                    <i class="fas fa-pen"></i>
                </button>
                <form action="{{ route('school.library.categories.destroy', $category) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Are you sure you want to delete this category?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete category">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

{{-- Add --}}
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tag mr-2"></i>Add New Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.library.categories.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Science Fiction" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit --}}
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content tpl-form">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen mr-2"></i>Edit Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="editCategoryForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="edit_name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .cat-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#categories-table', {
        tplTitle: '<i class="fas fa-tags"></i> All Book Categories',
        tplView: { key: 'school-library-categories' },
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
        $('#editCategoryForm').attr('action', $(this).data('action'));
        $('#edit_name').val($(this).data('name'));
        $('#editCategoryModal').modal('show');
    });
});
</script>
@stop
