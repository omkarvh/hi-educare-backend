@extends('adminlte::page')
@section('title', 'Paper Archive')
@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-archive mr-2"></i>Paper Archive</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li>
            <li class="breadcrumb-item active">Papers</li>
        </ol>
    </div>
</div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to QPG</a>
@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-archive mr-1"></i> All Papers <span class="badge badge-secondary ml-1">{{ $papers->total() }}</span></h3>
        <div class="card-tools"><a href="{{ route('school.apps.qpg.papers.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> New Paper</a></div>
    </div>

    {{-- Server-side filter bar (scales past client-side DataTables) --}}
    <div class="card-body border-bottom py-2">
        <form method="GET" class="form-row align-items-end">
            <div class="col-md-4 mb-1">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search by title…">
            </div>
            <div class="col-md-2 mb-1">
                <select name="class_id" class="form-control form-control-sm">
                    <option value="">All classes</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 mb-1">
                <select name="subject_id" class="form-control form-control-sm">
                    <option value="">All subjects</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 mb-1">
                <select name="status" class="form-control form-control-sm">
                    <option value="">Any status</option>
                    <option value="generated" @selected(request('status') === 'generated')>Generated</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                </select>
            </div>
            <div class="col-md-2 mb-1">
                <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-filter mr-1"></i> Filter</button>
                @if(request()->hasAny(['q','class_id','subject_id','status']))
                    <a href="{{ route('school.apps.qpg.papers.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        @php
            $sortLink = fn($col) => route('school.apps.qpg.papers.index', array_merge(request()->query(), ['sort' => $col, 'dir' => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc']));
            $sortIcon = fn($col) => $sort === $col ? '<i class="fas fa-sort-' . ($dir === 'asc' ? 'up' : 'down') . ' ml-1"></i>' : '<i class="fas fa-sort ml-1 text-muted"></i>';
        @endphp
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:5%">#</th>
                    <th><a href="{{ $sortLink('title') }}" class="text-dark text-decoration-none">Title {!! $sortIcon('title') !!}</a></th>
                    <th>Class</th>
                    <th>Subject</th>
                    <th><a href="{{ $sortLink('total_marks') }}" class="text-dark text-decoration-none">Marks {!! $sortIcon('total_marks') !!}</a></th>
                    <th>Status</th>
                    <th><a href="{{ $sortLink('created_at') }}" class="text-dark text-decoration-none">Created {!! $sortIcon('created_at') !!}</a></th>
                    <th style="width:18%">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($papers as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td>{{ Str::limit($p->title, 40) }}</td>
                    <td>{{ $p->schoolClass?->name ?? '-' }}</td>
                    <td>{{ $p->subject?->name ?? '-' }}</td>
                    <td>{{ $p->total_marks }}</td>
                    <td>
                        @if($p->isGenerated())
                            <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Generated</span>
                        @else
                            <span class="badge badge-warning"><i class="fas fa-pencil-alt mr-1"></i>Draft</span>
                        @endif
                    </td>
                    <td>{{ $p->created_at->format('d M Y') }}</td>
                    <td>
                        {{-- Edit setup: title / class / subject / marks (Step 1) --}}
                        <a href="{{ route('school.apps.qpg.papers.edit', $p) }}" class="btn btn-xs btn-secondary" title="Edit setup (title, class, subject, marks)">
                            <i class="fas fa-cog"></i>
                        </a>

                        {{-- Edit sections & questions (Steps 2–3) --}}
                        <a href="{{ route('school.apps.qpg.papers.sections', $p) }}" class="btn btn-xs btn-warning" title="Edit sections & questions">
                            <i class="fas fa-edit"></i>
                        </a>

                        {{-- View / Preview --}}
                        <a href="{{ route('school.apps.qpg.papers.show', $p) }}" class="btn btn-xs btn-info" title="View / Preview">
                            <i class="fas fa-eye"></i>
                        </a>

                        {{-- Download (only if generated) --}}
                        @if($p->isGenerated())
                            <a href="{{ route('school.apps.qpg.papers.download', [$p, 'paper']) }}" class="btn btn-xs btn-success" title="Download PDF">
                                <i class="fas fa-download"></i>
                            </a>
                            <a href="{{ route('school.apps.qpg.papers.download-booklet', $p) }}" class="btn btn-xs btn-primary" title="Download Booklet PDF (fold & staple)">
                                <i class="fas fa-book-open"></i>
                            </a>
                        @endif

                        {{-- Delete --}}
                        <form method="POST" action="{{ route('school.apps.qpg.papers.destroy', $p) }}" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this paper?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-danger" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                    @if(request()->hasAny(['q','class_id','subject_id','status']))
                        No papers match these filters. <a href="{{ route('school.apps.qpg.papers.index') }}">Clear filters</a>.
                    @else
                        No papers created yet. Click "New Paper" to get started.
                    @endif
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($papers->hasPages())
        <div class="card-footer">{{ $papers->links() }}</div>
    @endif
</div>
@stop
