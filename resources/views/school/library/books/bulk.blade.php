@extends('adminlte::page')

@section('title', 'Bulk Book Upload')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Bulk Book Upload</h3>
    <small class="text-muted">Import many books at once from a CSV or Excel file</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-upload"></i> Upload Library Book Data</h5>
            </div>
            <form action="{{ route('school.library.books.bulk.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group mb-0">
                        <label for="file">Upload CSV or Excel File <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" name="file" class="custom-file-input @error('file') is-invalid @enderror"
                                       id="file" accept=".csv,.xls,.xlsx" required>
                                <label class="custom-file-label" for="file">Choose file</label>
                            </div>
                            @error('file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <small class="form-text text-muted">Supported formats: .csv, .xls, .xlsx</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.library.books.index') }}" class="btn tpl-btn-ghost">Back to List</a>
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-check mr-1"></i> Process Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Instructions &amp; Template</h5>
                <a href="{{ route('school.library.books.bulk.template') }}" class="btn tpl-btn-ghost btn-sm">
                    <i class="fas fa-download mr-1"></i> CSV Template
                </a>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted" style="font-size: 13px;">
                    Download the template to be sure your columns are in the expected format. Required fields
                    are marked with an asterisk.
                </p>
                <ul class="tpl-tips">
                    <li><strong>Required fields</strong> &mdash; <code>title</code>, <code>category_name</code>, <code>quantity</code>.</li>
                    <li><strong>Category name</strong> must <strong>exactly match</strong> an existing book category.</li>
                    <li><strong>@term('class') name</strong> &mdash; optional, but must match an existing {{ term('class', lower: true) }} if given.</li>
                    <li><strong>Quantity</strong> &mdash; a positive integer. It also becomes the initial available quantity.</li>
                    <li><strong>Book type</strong> &mdash; optional: <code>physical</code>, <code>ebook</code> or <code>both</code>.</li>
                    <li><strong>Also supported</strong> &mdash; <code>author</code>, <code>publisher</code>, <code>isbn</code>, <code>rack_number</code>, <code>description</code>, <code>page_count</code>, <code>language</code>, <code>publication_year</code>, <code>edition</code>, <code>cover_image_url</code>, <code>ebook_url</code>, <code>subject</code>.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tpl-tips code {
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 11.5px;
    }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Update the custom file input label when a file is selected
        $('#file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>
@stop
