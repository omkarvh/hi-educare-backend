@extends('adminlte::page')

@section('title', 'Bulk Student Document Upload')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Bulk Student Document Upload</h3>
        <small class="text-muted">Upload a ZIP of certificates and records with a CSV that maps each file to a student</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.students.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to Students
        </a>
        <a href="{{ route('school.students.bulk-document-upload.template') }}" class="btn tpl-btn-ghost bu-act-download">
            <i class="fas fa-download mr-1"></i> Download CSV Template
        </a>
        <a href="{{ route('school.students.bulk-document-upload.sample-zip') }}" class="btn tpl-btn-ghost bu-act-zip">
            <i class="fas fa-file-archive mr-1"></i> Download Sample ZIP
        </a>
    </div>
</div>
@stop

@section('css')
@include('school.student.partials._bulk_theme')
@stop

@section('content')

{{-- ============================================================
     FLASH / VALIDATION
     ============================================================ --}}
@if(session('success'))
<div class="tpl-banner is-success mb-3">
    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="tpl-banner is-danger mb-3">
    <i class="fas fa-times-circle mr-1"></i> {{ session('error') }}
</div>
@endif

@if ($errors->any())
<div class="tpl-banner is-danger mb-3">
    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Please fix the following</strong>
    <ul class="mb-0 mt-1">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="row">
    {{-- ========================= UPLOAD ========================= --}}
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">
                    <span class="tpl-ico bu-hico"><i class="fas fa-file-alt"></i></span> Upload Student Documents (ZIP)
                </h5>
                <div class="tpl-card-chips">
                    <span class="tpl-chip is-muted">Max {{ $serverLimits['effective_max_human'] }}</span>
                </div>
            </div>

            <form action="{{ route('school.students.bulk-document-upload.store') }}" method="POST" enctype="multipart/form-data" id="docUploadForm">
                @csrf
                <div class="tpl-card-body">
                    @if($serverLimits['effective_max_bytes'] < 209715200)
                    <div class="tpl-banner is-warning mb-3">
                        <i class="fas fa-server mr-1"></i>
                        <strong>Server upload limit:</strong> this server accepts files up to
                        <strong>{{ $serverLimits['effective_max_human'] }}</strong>. Keep your ZIP below that size.
                    </div>
                    @endif

                    <div class="form-group mb-0">
                        <label for="zip_file">Upload ZIP File <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" name="zip_file" class="custom-file-input @error('zip_file') is-invalid @enderror" id="zip_file" accept=".zip" required>
                            <label class="custom-file-label" for="zip_file">Choose ZIP file...</label>
                            @error('zip_file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <small class="form-text text-muted">
                            Accepted: <code>.zip</code> (max {{ $serverLimits['effective_max_human'] }}).
                            Must contain <code>document_mapping.csv</code> plus the document files.
                        </small>
                    </div>

                    <div id="fileSizeWarning" class="tpl-banner is-danger d-none mt-3">
                        <i class="fas fa-ban mr-1"></i>
                        <strong>File too large.</strong> The selected file is over the server limit of
                        {{ $serverLimits['effective_max_human'] }}. Split the ZIP into smaller batches first.
                    </div>
                </div>

                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary" id="submitBtn">
                        <i class="fas fa-upload mr-1"></i> Process Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ========================= SIDE RAIL ========================= --}}
    <div class="col-lg-4 mb-3">
        {{-- Server limits --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">
                    <span class="tpl-ico bu-hico is-blue"><i class="fas fa-server"></i></span> Server Limits
                </h5>
            </div>
            <div class="tpl-card-body">
                <div class="bu-stat">
                    <span class="bu-stat-label">Max Upload Size</span>
                    <span class="bu-stat-value">{{ $serverLimits['upload_max_filesize_human'] }}</span>
                </div>
                <div class="bu-stat">
                    <span class="bu-stat-label">Max POST Size</span>
                    <span class="bu-stat-value">{{ $serverLimits['post_max_size_human'] }}</span>
                </div>
                <div class="bu-stat is-total">
                    <span class="bu-stat-label">Effective Limit</span>
                    <span class="bu-stat-value">{{ $serverLimits['effective_max_human'] }}</span>
                </div>
            </div>
        </div>

        {{-- Tips --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title">
                    <span class="tpl-ico bu-hico is-amber"><i class="fas fa-lightbulb"></i></span> Before you upload
                </div>
                <ul class="tpl-tips">
                    <li><strong>Start from the sample ZIP</strong> — it shows the exact folder and CSV layout.</li>
                    <li><strong>document_mapping.csv must sit at the ZIP root</strong>, not inside a subfolder.</li>
                    <li><strong>One student, many documents</strong> — repeat the admission number on extra rows.</li>
                    <li>Files may be <strong>PDF, image, DOC or DOCX</strong>, up to 10 MB each.</li>
                    <li><strong>Documents are added, never replaced</strong> — re-uploading creates duplicates.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     HOW IT WORKS
     ============================================================ --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <span class="tpl-ico bu-hico is-violet"><i class="fas fa-book-open"></i></span> How It Works
        </h5>
        <div class="tpl-card-chips">
            <span class="tpl-chip is-indigo">3 required columns</span>
        </div>
    </div>
    <div class="tpl-card-body">
        <div class="row">
            {{-- ZIP structure --}}
            <div class="col-lg-6 mb-3 mb-lg-0">
                <div class="bu-subtitle">
                    <span class="tpl-ico bu-hico is-gray"><i class="fas fa-file-archive"></i></span> ZIP File Structure
                </div>
                <pre class="bu-tree"><code>student_documents.zip
├── <span class="bu-tree-file">document_mapping.csv</span>       <span class="bu-tree-note">← Required CSV mapping</span>
├── <span class="bu-tree-file">ADM-1001_birth_cert.pdf</span>    <span class="bu-tree-note">← Document files</span>
├── <span class="bu-tree-file">ADM-1001_tc.pdf</span>
├── <span class="bu-tree-file">ADM-1002_birth_cert.pdf</span>
└── <span class="bu-tree-file">ADM-1002_aadhaar.jpg</span></code></pre>

                <div class="tpl-banner mt-3">
                    <i class="fas fa-lightbulb mr-1"></i>
                    <strong>Tip:</strong> one student can have several documents — just add more rows
                    with the same admission number.
                </div>
            </div>

            {{-- CSV format --}}
            <div class="col-lg-6">
                <div class="bu-subtitle">
                    <span class="tpl-ico bu-hico is-green"><i class="fas fa-file-csv"></i></span> CSV Format (document_mapping.csv)
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table tpl-table-stack">
                        <thead>
                            <tr>
                                <th>Column</th>
                                <th>Example</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="tpl-cell-primary"><code>admission_no</code></td>
                                <td data-th="Example">ADM-1001</td>
                                <td data-th="Notes"><span class="tpl-chip is-red mr-1">Required</span> Must match an existing student.</td>
                            </tr>
                            <tr>
                                <td class="tpl-cell-primary"><code>document_name</code></td>
                                <td data-th="Example">Birth Certificate</td>
                                <td data-th="Notes"><span class="tpl-chip is-red mr-1">Required</span> The label staff will see.</td>
                            </tr>
                            <tr>
                                <td class="tpl-cell-primary"><code>file_name</code></td>
                                <td data-th="Example">ADM-1001_bc.pdf</td>
                                <td data-th="Notes"><span class="tpl-chip is-red mr-1">Required</span> Filename inside the ZIP.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bu-subtitle mt-3">
                    <span class="tpl-ico bu-hico is-blue"><i class="fas fa-paperclip"></i></span> Supported Formats
                </div>
                <div class="bu-formats">
                    <span class="bu-format">PDF</span>
                    <span class="bu-format">JPG</span>
                    <span class="bu-format">JPEG</span>
                    <span class="bu-format">PNG</span>
                    <span class="bu-format">WebP</span>
                    <span class="bu-format">GIF</span>
                    <span class="bu-format">DOC</span>
                    <span class="bu-format">DOCX</span>
                </div>
                <small class="d-block text-muted mt-2">Max 10 MB per document. Documents are added, not replaced.</small>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     IMPORT HISTORY
     ============================================================ --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <span class="tpl-ico bu-hico is-violet"><i class="fas fa-history"></i></span> Recent Import History
        </h5>
        <span class="text-muted" style="font-size:12px;">Last {{ $recentImports->count() }} imports</span>
    </div>

    @if($recentImports->isEmpty())
    <div class="tpl-card-body">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
            <div class="tpl-empty-title">No document imports yet</div>
            <div class="tpl-empty-sub">Upload a ZIP file above and its progress will appear here.</div>
        </div>
    </div>
    @else
    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>File</th>
                    <th>Status</th>
                    <th style="width:16%">Progress</th>
                    <th class="text-center">Success</th>
                    <th class="text-center">Failed</th>
                    <th class="text-right">Errors</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentImports as $import)
                @php $pctImport = $import->total_rows > 0 ? min(100, round(($import->processed_rows / $import->total_rows) * 100)) : 0; @endphp
                <tr>
                    <td class="tpl-cell-primary">{{ $import->created_at->format('d M Y, H:i') }}</td>
                    <td data-th="File"><span class="bu-mono">{{ basename($import->file_path) }}</span></td>
                    <td data-th="Status">
                        @if($import->status == 'completed')
                        <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i>Completed</span>
                        @elseif($import->status == 'completed_with_errors')
                        <span class="tpl-chip is-amber"><i class="fas fa-exclamation-triangle mr-1"></i>With Errors</span>
                        @elseif($import->status == 'processing')
                        <span class="tpl-chip is-blue"><i class="fas fa-spinner fa-spin mr-1"></i>Processing</span>
                        @elseif($import->status == 'failed')
                        <span class="tpl-chip is-red"><i class="fas fa-times mr-1"></i>Failed</span>
                        @else
                        <span class="tpl-chip is-muted">{{ ucfirst($import->status) }}</span>
                        @endif
                    </td>
                    <td data-th="Progress">
                        <div style="min-width:90px;">
                            <div class="bu-progress"><span style="width: {{ $pctImport }}%"></span></div>
                            <small class="text-muted">{{ $import->processed_rows }}/{{ $import->total_rows }}</small>
                        </div>
                    </td>
                    <td data-th="Success" class="text-center"><strong style="color:var(--tpl-green);">{{ $import->success_count }}</strong></td>
                    <td data-th="Failed" class="text-center"><strong style="color:{{ $import->failed_count > 0 ? 'var(--tpl-red)' : 'var(--tpl-text-muted)' }};">{{ $import->failed_count }}</strong></td>
                    <td class="tpl-cell-actions text-right">
                        @if(!empty($import->errors))
                        <button type="button" class="tpl-icon-btn is-danger" data-toggle="collapse" data-target="#errors-{{ $import->id }}" title="View error log">
                            <i class="fas fa-eye"></i>
                        </button>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @if(!empty($import->errors))
                <tr class="collapse" id="errors-{{ $import->id }}">
                    <td colspan="7">
                        <div class="bu-errbox">
                            <strong style="font-size:12px;color:var(--tpl-text-2);">Error log</strong>
                            <ul class="mt-1">
                                @foreach($import->errors as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@stop

@section('js')
<script>
    $(function () {
        var maxBytes = {{ $serverLimits['effective_max_bytes'] }};

        $('#zip_file').on('change', function () {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName || 'Choose ZIP file...');

            // Client-side size check — the button styling comes from :disabled
            var file = this.files[0];
            var tooBig = file && file.size > maxBytes;
            $('#fileSizeWarning').toggleClass('d-none', !tooBig);
            $('#submitBtn').prop('disabled', !!tooBig);
        });

        // Prevent double-submit
        $('#docUploadForm').on('submit', function () {
            $('#submitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Uploading...');
        });
    });
</script>
@stop
