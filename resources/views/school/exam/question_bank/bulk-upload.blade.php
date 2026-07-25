@extends('adminlte::page')

@section('title', 'Bulk Question Upload')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Bulk Question Upload</h3>
    <small class="text-muted">Import many questions from a CSV or Excel file</small>
</div>
@stop

@section('content')
    {{-- Success/Error Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            @if(session('success_count'))
                Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.
            @endif
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <p><strong><i class="fas fa-exclamation-triangle"></i> Oops! There were some errors with your upload request.</strong></p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('bulk_errors'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <p><strong><i class="fas fa-exclamation-triangle"></i> Some questions could not be uploaded.</strong></p>
            <p>Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.</p>
            <p>Details for failed rows:</p>
            <ul class="list-unstyled">
                @foreach(session('bulk_errors') as $error)
                    <li>
                        <strong>Line {{ $error['line'] }}:</strong>
                        <ul>
                            @foreach($error['messages'] as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="tpl-card no-hover tpl-form">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-upload"></i> Upload Question Data</h5>
        </div>
        <form action="{{ route('school.online-exam.question-bank.bulk-upload.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="tpl-card-body">
                <div class="form-group mb-0">
                    <label for="file">Upload CSV or Excel File <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input type="file" name="file" class="custom-file-input @error('file') is-invalid @enderror" id="file" required>
                            <label class="custom-file-label" for="file">Choose file</label>
                        </div>
                        @error('file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                    <small class="form-text text-muted">Supported formats: .csv, .xls, .xlsx</small>
                </div>
            </div>
            <div class="tpl-card-foot">
                <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                <button type="submit" class="btn tpl-btn-primary">
                    <i class="fas fa-check mr-1"></i> Process Upload
                </button>
            </div>
        </form>
    </div>

    <div class="tpl-card no-hover mt-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Instructions &amp; Template</h5>
        </div>
        <div class="tpl-card-body">
            <p>Please download the template file below to ensure your data is in the correct format. The template includes all required fields marked with an asterisk (*).</p>
            <p>
                <a href="{{ route('school.online-exam.question-bank.bulk-upload.template') }}" class="btn tpl-btn-ghost">
                    <i class="fas fa-download mr-1"></i> Download CSV Template
                </a>
            </p>
            <h6>Important Notes for Upload:</h6>
            <ul>
                <li>**Required Fields (Template):** `class_name*`, `subject_name*`, `question*`, `option_a*`, `option_b*`, `correct_answer*(A/B/C/D)`, `marks*`.</li>
                <li>**Options:** You must provide at least two options (A and B). Options C and D are optional.</li>
                <li>**Correct Answer:** Must be a single letter (e.g., A, B, C, D) corresponding to one of the provided options.</li>
                <li>**@term('class') & @term('subject') Names:** `class_name` and `subject_name` must **exactly match** existing {{ term('class', lower: true) }} and {{ term('subject', lower: true) }} names in your system (case-sensitive).</li>
                <li>**Marks:** Must be a positive integer.</li>
                <li>**Question Content:** Basic HTML tags are supported for questions and options, but keep them concise for CSV readability. For complex formatting, prefer individual question creation.</li>
                <li>**No Duplicate Questions:** The system will attempt to detect and skip questions that are exact duplicates (same class, subject, question text, and options) to prevent accidental double entry.</li>
            </ul>
        </div>
    </div>
@stop

@section('js')
<script>
    $(document).ready(function () {
        // Update the custom file input label when a file is selected
        $('#file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>
@stop
