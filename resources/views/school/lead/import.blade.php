@extends('adminlte::page')

@section('title', 'Import Leads')

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'list'])
    @include('school.partials._alerts')

    <div class="mb-3">
        <a href="{{ route('school.leads.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to leads</a>
    </div>

    @if(session('import_errors'))
        <div class="alert alert-danger">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i> {{ count(session('import_errors')) }} row(s) need fixing — nothing was imported:</strong>
            <ul class="mb-0 mt-2" style="max-height:220px;overflow:auto;font-size:.85rem">
                @foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <h5 style="font-weight:700" class="mb-3"><i class="fas fa-file-upload mr-2" style="color:#4f46e5"></i> Upload a CSV of leads</h5>
                    <form action="{{ route('school.leads.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label class="small text-muted mb-1">CSV file</label>
                            <input type="file" name="csv_file" accept=".csv,text/csv" class="form-control-file" required>
                            @error('csv_file')<div class="text-danger" style="font-size:.8rem">{{ $message }}</div>@enderror
                            <small class="text-muted d-block mt-1">Max 5 MB. First row must be the column headers.</small>
                        </div>
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-upload mr-1"></i> Import leads</button>
                        <a href="{{ route('school.leads.import.template') }}" class="btn tpl-btn-ghost"><i class="fas fa-download mr-1"></i> Download template</a>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-2"><i class="fas fa-info-circle mr-1 text-muted"></i> How it works</h6>
                    <ul class="text-muted pl-3 mb-2" style="font-size:.85rem;line-height:1.7">
                        <li><strong>Student Name</strong> is the only required column.</li>
                        <li><strong>Class</strong> and <strong>Source</strong> are matched by name to your configured records — a match links the structured record, an unmatched name is still kept as text.</li>
                        <li>Every imported lead starts on the <strong>entry stage</strong> in the current session.</li>
                        <li>Dates use <code>YYYY-MM-DD</code>.</li>
                        <li>If any row is invalid the whole file is rejected so you can fix and re-upload — nothing partial is saved.</li>
                    </ul>
                    <p class="text-muted mb-0" style="font-size:.8rem">Manage classes and sources under <a href="{{ route('school.leads.settings.index') }}">Sources &amp; Stages</a>.</p>
                </div>
            </div>
        </div>
    </div>
@stop
