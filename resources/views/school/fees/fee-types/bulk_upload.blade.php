@extends('adminlte::page')

@section('title', 'Bulk Fee Type Upload')

@section('content_header')
<h1>Bulk Fee Type Upload</h1>
@stop

@section('content')
<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-upload"></i> Upload Fee Types Data</h3>
    </div>
    <div class="card-body">
        {{-- Flash Messages --}}
        @include('school.partials._alerts')

        @if(session('import_errors'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <h5><i class="icon fas fa-exclamation-triangle"></i> Import Issues</h5>
            <ul class="mb-0">
                @foreach(session('import_errors') as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <form action="{{ route('school.fee-types.bulk.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="csv_file">Upload CSV File <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="custom-file">
                        <input type="file" name="csv_file" class="custom-file-input @error('csv_file') is-invalid @enderror" id="csv_file" required>
                        <label class="custom-file-label" for="csv_file">Choose file</label>
                    </div>
                    @error('csv_file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                </div>
                <small class="form-text text-muted">Please ensure the file follows the required format below.</small>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-cloud-upload-alt"></i> Start Bulk Import
                </button>
                <a href="{{ route('school.fee-types.index') }}" class="btn btn-default">Cancel</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-secondary mt-4">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-info-circle"></i> Instructions & Template</h3>
    </div>
    <div class="card-body">
        <p>Download the official template to prepare your fee types data for bulk import. All fields marked with (*) are mandatory.</p>
        <p>
            <a href="{{ route('school.fee-types.bulk.template') }}" class="btn btn-success">
                <i class="fas fa-download"></i> Download CSV Template
            </a>
        </p>
        <hr>
        <h6>Field Requirements:</h6>
        <table class="table table-sm table-bordered">
            <thead class="bg-light">
                <tr>
                    <th>Field Name</th>
                    <th>Required</th>
                    <th>Format / Notes</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Name</td>
                    <td><span class="badge badge-danger">Yes</span></td>
                    <td>Name of the Fee Type (e.g., Admission Fee, Library Fee)</td>
                </tr>
                <tr>
                    <td>Fee Code</td>
                    <td>No</td>
                    <td>Optional code (e.g., AF, LIB-FEE)</td>
                </tr>
                <tr>
                    <td>Description</td>
                    <td>No</td>
                    <td>Details regarding the fee.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Update the custom file input label when a file is selected
        $('#csv_file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>
@stop