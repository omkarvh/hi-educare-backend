@extends('adminlte::page')

@section('title', 'Manage Library Books')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.library.partials.header', ['activeTab' => 'books'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap:8px;">
    <a href="{{ route('school.library.books.barcodes') }}" class="btn tpl-btn-ghost" target="_blank">
        <i class="fas fa-barcode mr-1"></i> Download Barcodes
    </a>
    <a href="{{ route('school.library.books.bulk') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-file-upload mr-1"></i> Bulk Upload
    </a>
    <a href="{{ route('school.library.books.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Book
    </a>
</div>

<table id="books-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th style="width: 60px;">Cover</th>
            <th>Title</th>
            <th>Author</th>
            <th>Category</th>
            <th class="text-center">Qty</th>
            <th class="text-center">Available</th>
            <th class="text-right" style="width: 120px;">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('css')
<style>
    .lib-cover {
        height: 50px;
        width: 35px;
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid var(--tpl-border);
        background: var(--tpl-bg-soft);
    }
    .book-title { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#books-table', {
            tplTitle: '<i class="fas fa-book"></i> All Library Books',
            tplView: {
                key: 'school-library-books',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.title || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Author</span><div class="tpl-gc-value">' + (d.author || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Category</span><div class="tpl-gc-value">' + (d.category_name || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Available</span><div class="tpl-gc-value">' + (d.available_quantity || '') + ' of ' + (d.quantity || '') + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.library.books.data') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
                { data: 'cover', name: 'cover', orderable: false, searchable: false },
                { data: 'title', name: 'title', className: 'book-title' },
                { data: 'author', name: 'author' },
                { data: 'category_name', name: 'category.name' },
                { data: 'quantity', name: 'quantity', className: 'text-center' },
                { data: 'available_quantity', name: 'available_quantity', className: 'text-center' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[2, 'asc']],
            language: { searchPlaceholder: 'Search books…' }
        });
    });
</script>
@stop
