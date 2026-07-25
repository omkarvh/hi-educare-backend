@extends('adminlte::page')

@section('title', 'Bulk ' . term('subject') . ' Upload')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Bulk @term('subject') Upload</h3>
    <small class="text-muted">Import your @terms('subject', lower: true) from a CSV file</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if(session('import_errors'))
<div class="tpl-banner is-warning mb-3">
    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Import Issues</strong>
    <ul class="mb-0 mt-1">
        @foreach(session('import_errors') as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="row">
    {{-- Upload --}}
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-upload"></i> Upload @term('subject') Data</h5>
            </div>
            <form action="{{ route('school.subjects.bulk.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group mb-0">
                        <label for="csv_file">Upload CSV File <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" name="csv_file" class="custom-file-input @error('csv_file') is-invalid @enderror" id="csv_file" required>
                            <label class="custom-file-label" for="csv_file">Choose file</label>
                            @error('csv_file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <small class="form-text text-muted">Please ensure the file follows the required format shown alongside.</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.subjects.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-cloud-upload-alt mr-1"></i> Start Bulk Import</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Instructions & Template --}}
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Instructions &amp; Template</h5>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted" style="font-size: 13.5px;">Download the official template to prepare your @term('subject', lower: true) data. Fields marked (*) are mandatory.</p>
                <a href="{{ route('school.subjects.bulk.template') }}" class="btn tpl-btn-ghost">
                    <i class="fas fa-download mr-1"></i> Download CSV Template
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Field Requirements --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-list-check"></i> Field Requirements</h5>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th>Field Name</th>
                    <th>Required</th>
                    <th>Format / Notes</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="tpl-cell-primary">Name</td>
                    <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                    <td data-th="Format / Notes">Name of the @term('subject', lower: true) (e.g., Mathematics, Art)</td>
                </tr>
                <tr>
                    <td class="tpl-cell-primary">@term('subject') Code</td>
                    <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                    <td data-th="Format / Notes">Optional code (e.g., MATH101)</td>
                </tr>
                <tr>
                    <td class="tpl-cell-primary">Type</td>
                    <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                    <td data-th="Format / Notes">Must be exactly <strong>compulsory</strong> or <strong>elective</strong></td>
                </tr>
                <tr>
                    <td class="tpl-cell-primary">Elective Group Name</td>
                    <td data-th="Required"><span class="tpl-chip is-amber">Conditional</span></td>
                    <td data-th="Format / Notes">Required ONLY if Type is 'elective' (e.g., Science, Humanities)</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#csv_file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>
@stop
