@extends('adminlte::page')

@section('title', 'Bulk Staff Document Upload')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'staff'])

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 font-weight-bold"><i class="fas fa-file-alt mr-1"></i> Bulk Staff Document Upload</h4>
    <a href="{{ route('school.staff.index') }}" class="btn tpl-btn-ghost btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Staff Directory
    </a>
</div>

{{-- ============================================================
     ROW 1: UPLOAD + SERVER INFO
     ============================================================ --}}
<div class="row">
    {{-- LEFT: Upload Card --}}
    <div class="col-lg-8">
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-file-alt"></i> Upload Staff Documents (ZIP)</div>
            </div>
            <div class="tpl-card-body tpl-form">
                {{-- Flash Messages --}}
                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif
                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                @endif
                @if ($errors->any())
                <div class="alert alert-danger">
                    <p><strong><i class="fas fa-exclamation-triangle"></i> Validation errors:</strong></p>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                {{-- Server Limit Warning --}}
                @if($serverLimits['effective_max_bytes'] < 209715200)
                <div class="tpl-banner is-warning mb-3">
                    <i class="fas fa-server"></i>
                    <strong>Server Upload Limit:</strong> Your hosting server allows a maximum file upload of
                    <strong>{{ $serverLimits['effective_max_human'] }}</strong>.
                    Please ensure your ZIP file is smaller than this limit.
                </div>
                @endif

                <form action="{{ route('school.staff.bulk-document-upload.store') }}" method="POST" enctype="multipart/form-data" id="docUploadForm">
                    @csrf
                    <div class="form-group">
                        <label for="zip_file">Upload ZIP File <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" name="zip_file" class="custom-file-input @error('zip_file') is-invalid @enderror" id="zip_file" accept=".zip" required>
                                <label class="custom-file-label" for="zip_file">Choose ZIP file...</label>
                            </div>
                        </div>
                        <small class="form-text text-muted">
                            Accepted: <code>.zip</code> (max {{ $serverLimits['effective_max_human'] }}).
                            Must contain <code>document_mapping.csv</code> and document files.
                        </small>
                    </div>

                    {{-- Client-side file size check --}}
                    <div id="fileSizeWarning" class="alert alert-danger d-none py-2">
                        <i class="fas fa-ban"></i>
                        <strong>File too large!</strong> The selected file exceeds the server limit of {{ $serverLimits['effective_max_human'] }}.
                        Please reduce the file size before uploading.
                    </div>

                    <button type="submit" class="btn tpl-btn-primary btn-lg" id="submitBtn">
                        <i class="fas fa-upload"></i> Process Upload
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- RIGHT: Quick Actions + Info --}}
    <div class="col-lg-4">
        {{-- Quick Actions --}}
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-bolt"></i> Quick Actions</div>
            </div>
            <div class="tpl-card-body">
                <a href="{{ route('school.staff.bulk-document-upload.template') }}" class="btn tpl-btn-ghost btn-block mb-2">
                    <i class="fas fa-download"></i> Download CSV Template
                </a>
                <a href="{{ route('school.staff.bulk-document-upload.sample-zip') }}" class="btn tpl-btn-ghost btn-block mb-2">
                    <i class="fas fa-file-archive"></i> Download Sample ZIP
                </a>
                <a href="{{ route('school.staff.index') }}" class="btn tpl-btn-ghost btn-block">
                    <i class="fas fa-arrow-left"></i> Back to Staff Directory
                </a>
            </div>
        </div>

        {{-- Server Info --}}
        <div class="tpl-card mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-server"></i> Server Limits</div>
            </div>
            <div class="tpl-card-body p-0">
                <table class="table table-sm mb-0">
                    <tr>
                        <td class="text-muted">Max Upload Size</td>
                        <td class="text-right"><strong>{{ $serverLimits['upload_max_filesize_human'] }}</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Max POST Size</td>
                        <td class="text-right"><strong>{{ $serverLimits['post_max_size_human'] }}</strong></td>
                    </tr>
                    <tr class="table-active">
                        <td class="text-muted"><strong>Effective Limit</strong></td>
                        <td class="text-right"><strong class="text-primary">{{ $serverLimits['effective_max_human'] }}</strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     ROW 2: INSTRUCTIONS
     ============================================================ --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-book-open"></i> How It Works</div>
    </div>
    <div class="tpl-card-body">
        <div class="row">
            <div class="col-md-6">
                <h5><i class="fas fa-file-archive text-primary"></i> ZIP File Structure</h5>
                <pre class="bg-dark text-light p-3 rounded"><code>staff_documents.zip
├── document_mapping.csv       ← Required CSV mapping
├── STF-001_offer.pdf          ← Document files
├── STF-001_aadhaar.pdf
├── STF-002_offer.pdf
└── STF-002_degree.jpg</code></pre>
                <div class="callout callout-info py-2">
                    <small><i class="fas fa-lightbulb"></i> <strong>Tip:</strong> One staff member can have multiple documents.
                    Just add multiple rows in the CSV with the same staff ID card.</small>
                </div>
            </div>
            <div class="col-md-6">
                <h5><i class="fas fa-file-csv text-info"></i> CSV Format (document_mapping.csv)</h5>
                <div class="table-responsive">
                    <table class="table table-sm tpl-table mb-0">
                        <thead>
                            <tr>
                                <th>Column</th>
                                <th>Example</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>staff_id_card</code></td>
                                <td>STF-001</td>
                                <td><span class="tpl-chip is-red">Required</span> Must match existing staff</td>
                            </tr>
                            <tr>
                                <td><code>document_name</code></td>
                                <td>Offer Letter</td>
                                <td><span class="tpl-chip is-red">Required</span> Label for the document</td>
                            </tr>
                            <tr>
                                <td><code>file_name</code></td>
                                <td>STF-001_offer.pdf</td>
                                <td><span class="tpl-chip is-red">Required</span> Filename inside ZIP</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <h6><i class="fas fa-info-circle text-info"></i> Supported Formats</h6>
                    <span class="badge badge-light border mr-1">PDF</span>
                    <span class="badge badge-light border mr-1">JPG</span>
                    <span class="badge badge-light border mr-1">JPEG</span>
                    <span class="badge badge-light border mr-1">PNG</span>
                    <span class="badge badge-light border mr-1">WebP</span>
                    <span class="badge badge-light border mr-1">GIF</span>
                    <span class="badge badge-light border mr-1">DOC</span>
                    <span class="badge badge-light border">DOCX</span>
                    <small class="d-block text-muted mt-1">Max 10 MB per document. Documents are added (not replaced).</small>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     ROW 3: IMPORT HISTORY
     ============================================================ --}}
<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-history"></i> Recent Import History</div>
    </div>
    <div class="tpl-card-body p-0">
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th class="text-center">Success</th>
                        <th class="text-center">Failed</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentImports as $import)
                    <tr>
                        <td><small>{{ $import->created_at->format('d M Y, H:i') }}</small></td>
                        <td><small class="text-monospace">{{ basename($import->file_path) }}</small></td>
                        <td>
                            @if($import->status == 'completed')
                            <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i> Completed</span>
                            @elseif($import->status == 'completed_with_errors')
                            <span class="tpl-chip is-amber"><i class="fas fa-exclamation-triangle mr-1"></i> With Errors</span>
                            @elseif($import->status == 'processing')
                            <span class="tpl-chip is-blue"><i class="fas fa-spinner fa-spin mr-1"></i> Processing</span>
                            @elseif($import->status == 'failed')
                            <span class="tpl-chip is-red"><i class="fas fa-times mr-1"></i> Failed</span>
                            @else
                            <span class="tpl-chip is-muted">{{ ucfirst($import->status) }}</span>
                            @endif
                        </td>
                        <td style="min-width: 120px;">
                            @php $pctImport = $import->total_rows > 0 ? round(($import->processed_rows / $import->total_rows) * 100) : 0; @endphp
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar" style="width: {{ $pctImport }}%; background: var(--tpl-primary);"></div>
                            </div>
                            <small class="text-muted">{{ $import->processed_rows }}/{{ $import->total_rows }}</small>
                        </td>
                        <td class="text-center"><span class="text-success font-weight-bold">{{ $import->success_count }}</span></td>
                        <td class="text-center"><span class="text-danger font-weight-bold">{{ $import->failed_count }}</span></td>
                        <td>
                            @if(!empty($import->errors))
                            <button type="button" class="btn btn-xs btn-outline-danger" data-toggle="collapse" data-target="#errors-{{ $import->id }}">
                                <i class="fas fa-eye"></i> Errors
                            </button>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @if(!empty($import->errors))
                    <tr class="collapse" id="errors-{{ $import->id }}">
                        <td colspan="7" class="bg-light">
                            <div class="p-2" style="max-height: 200px; overflow-y: auto;">
                                <h6 class="mb-2">Error Log:</h6>
                                <ul class="mb-0 small text-danger">
                                    @foreach($import->errors as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            No recent document imports. Upload a ZIP file to get started.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        var maxBytes = {{ $serverLimits['effective_max_bytes'] }};

        $('#zip_file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);

            // Client-side file size validation
            var file = this.files[0];
            if (file && file.size > maxBytes) {
                $('#fileSizeWarning').removeClass('d-none');
                $('#submitBtn').prop('disabled', true);
            } else {
                $('#fileSizeWarning').addClass('d-none');
                $('#submitBtn').prop('disabled', false);
            }
        });

        // Prevent double-submit
        $('#docUploadForm').on('submit', function() {
            var btn = $('#submitBtn');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Uploading...');
        });
    });
</script>
@stop
