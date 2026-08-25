@extends('adminlte::page')
@section('title', 'Question Paper Generator')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-file-alt mr-2"></i>Question Paper Generator</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Question Paper Generator</li>
        </ol>
    </div>
</div>
@stop

@section('content')

<a href="{{ route('school.apps.index') }}" class="btn btn-outline-secondary btn-sm mb-3">
    <i class="fas fa-arrow-left mr-1"></i> Back to Apps Center
</a>

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ $stats['total_questions'] }}</h3><p>Questions in Bank</p></div>
            <div class="icon"><i class="fas fa-database"></i></div>
            <a href="{{ route('school.apps.qpg.questions.index') }}" class="small-box-footer">Manage <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $stats['generated_papers'] }}</h3><p>Papers Generated</p></div>
            <div class="icon"><i class="fas fa-file-pdf"></i></div>
            <a href="{{ route('school.apps.qpg.papers.index') }}" class="small-box-footer">View Archive <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $stats['draft_papers'] }}</h3><p>Draft Papers</p></div>
            <div class="icon"><i class="fas fa-edit"></i></div>
            <a href="{{ route('school.apps.qpg.papers.index') }}" class="small-box-footer">View &amp; edit drafts <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3>{{ $stats['recent_imports'] }}</h3><p>Excel Imports</p></div>
            <div class="icon"><i class="fas fa-file-excel"></i></div>
            <a href="{{ route('school.apps.qpg.import.form') }}" class="small-box-footer">Import Questions <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-bolt mr-1"></i> Quick Actions</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.questions.create') }}" class="btn btn-outline-primary btn-block"><i class="fas fa-plus mr-1"></i> Add Question</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.import.form') }}" class="btn btn-outline-success btn-block"><i class="fas fa-file-upload mr-1"></i> Import Excel</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.papers.create') }}" class="btn btn-outline-warning btn-block"><i class="fas fa-magic mr-1"></i> Create Paper</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.templates.index') }}" class="btn btn-outline-danger btn-block"><i class="fas fa-palette mr-1"></i> Manage Templates</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.import.template') }}" class="btn btn-outline-info btn-block"><i class="fas fa-download mr-1"></i> Download Excel Template</a></div>
                    <div class="col-6 mb-2"><a href="{{ route('school.apps.qpg.papers.index') }}" class="btn btn-outline-secondary btn-block"><i class="fas fa-archive mr-1"></i> Paper Archive</a></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-1"></i> Recent Papers</h3></div>
            <div class="card-body p-0">
                @if($recentPapers->isEmpty())
                    <div class="p-3 text-muted text-center"><i class="fas fa-inbox mr-1"></i> No papers created yet.</div>
                @else
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                        <tbody>
                        @foreach($recentPapers as $p)
                            <tr>
                                <td>
                                    {{-- A draft opens in the editor; a generated paper opens its preview. --}}
                                    <a href="{{ $p->isGenerated() ? route('school.apps.qpg.papers.show', $p) : route('school.apps.qpg.papers.edit', $p) }}">{{ Str::limit($p->title, 28) }}</a>
                                </td>
                                <td>{{ $p->schoolClass?->name ?? '-' }}</td>
                                <td>{{ $p->subject?->name ?? '-' }}</td>
                                <td>@if($p->isGenerated())<span class="badge badge-success">Generated</span>@else<span class="badge badge-warning">Draft</span>@endif</td>
                                <td class="text-right text-nowrap">
                                    {{-- Every paper is editable — a generated one can be tweaked and re-generated. --}}
                                    <a href="{{ route('school.apps.qpg.papers.edit', $p) }}" class="btn btn-xs btn-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                    @if($p->isGenerated())
                                        <a href="{{ route('school.apps.qpg.papers.show', $p) }}" class="btn btn-xs btn-info" title="View / download"><i class="fas fa-eye"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@stop
