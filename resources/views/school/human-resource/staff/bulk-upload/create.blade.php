@extends('adminlte::page')

@section('title', 'Bulk Staff Upload')

@section('content_header')
<h1>Bulk Staff Upload</h1>
@stop

@section('content')
@include('school.partials._alerts')

@if(session('import_errors'))
<div class="tpl-banner is-warning mb-3">
    <h5 class="mb-1"><i class="fas fa-exclamation-triangle"></i> Import Issues</h5>
    <ul class="mb-0">
        @foreach(session('import_errors') as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="row">
    <div class="col-lg-5">
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-upload"></i> Upload Staff Data</div>
            </div>
            <form action="{{ route('school.staff.bulk-upload.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body tpl-form">
                    <div class="form-group">
                        <label for="csv_file">Upload CSV File <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" name="csv_file" class="custom-file-input @error('csv_file') is-invalid @enderror" id="csv_file" required>
                                <label class="custom-file-label" for="csv_file">Choose file</label>
                            </div>
                            @error('csv_file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <small class="form-text text-muted">Please ensure the file follows the required format.</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.staff.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-cloud-upload-alt mr-1"></i> Start Bulk Import
                    </button>
                </div>
            </form>
        </div>

        <div class="tpl-banner">
            <p class="mb-0"><strong>Note:</strong> User accounts will be automatically created with a temporary password (format: <code>staffXXXXX</code>) and the specified role. All permissions associated with the role will be automatically assigned.</p>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-info-circle"></i> Instructions &amp; Template</div>
            </div>
            <div class="tpl-card-body">
                <p>Download the official template to prepare your staff data for bulk import. All fields marked with (*) are mandatory.</p>
                <p>
                    <a href="{{ route('school.staff.bulk-upload.template') }}" class="btn tpl-btn-ghost">
                        <i class="fas fa-download mr-1"></i> Download CSV Template
                    </a>
                    <a href="{{ route('school.staff.bulk-upload.export') }}" class="btn tpl-btn-ghost ml-2" target="_blank">
                        <i class="fas fa-file-export mr-1"></i> Export Existing Staff Data
                    </a>
                </p>
                <hr>
                <h6>Field Requirements:</h6>
                <table class="table table-sm tpl-table tpl-table-stack" style="width:100%">
                    <thead>
                        <tr>
                            <th>Field Name</th>
                            <th>Required</th>
                            <th>Format / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">staff_id_card</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">Unique Employee ID or Card Number</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">name</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">Full name of the staff member</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">email</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">Unique login email address</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">role</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">
                                Exact Role name (case-insensitive). Available roles:
                                @foreach($roles as $role)
                                    <span class="tpl-chip is-indigo">{{ $role }}</span>
                                @endforeach
                            </td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">designation</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">Employee designation (e.g., Senior Teacher). Must match an existing designation.</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">department</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Department name (e.g., Academic, Finance). Must match an existing department if provided.</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">gender</td>
                            <td data-th="Required"><span class="tpl-chip is-red">Yes</span></td>
                            <td data-th="Notes">Must be <strong>Male</strong>, <strong>Female</strong>, or <strong>Other</strong></td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">phone</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Contact phone number</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">date_of_birth</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Format: <strong>YYYY-MM-DD</strong> (e.g., 1990-12-31)</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">date_of_joining</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Format: <strong>YYYY-MM-DD</strong></td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">address</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Full address of the staff member</td>
                        </tr>
                        <tr>
                            <td class="tpl-cell-primary" data-th="Field">biometric_id</td>
                            <td data-th="Required"><span class="tpl-chip is-muted">No</span></td>
                            <td data-th="Notes">Device mapping ID for attendance (Max 50 chars)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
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
