@extends('adminlte::page')

@section('title', 'Document Vault')

@php
    $chip = [
        'expired'   => 'is-red',
        'expiring'  => 'is-amber',
        'valid'     => 'is-green',
        'no_expiry' => 'is-muted',
    ];
@endphp

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-folder-open mr-2"></i>Document Vault</h3>
            <small class="text-muted">Statutory documents with expiry tracking. Files are stored privately.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.documents.create', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add Document</a>
        </div>
    </div>

    {{-- Owner tabs --}}
    <div class="tpl-toolbar mb-3">
        @foreach($ownerTypes as $key => $label)
            <a class="tpl-pill {{ $ownerType === $key ? 'active' : '' }}"
               href="{{ route('school.compliance.documents.index', ['owner_type' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- Status summary — each tile filters the list below. --}}
    <div class="cmp-stat-row mb-3">
        @foreach([
            ['expired',  'Expired',  'var(--tpl-red)',     'fa-times-circle',       'is-red'],
            ['expiring', 'Expiring', 'var(--tpl-amber)',   'fa-exclamation-circle', 'is-amber'],
            ['valid',    'Valid',    'var(--tpl-green-2)', 'fa-check-circle',       'is-green'],
        ] as [$k, $label, $color, $icon, $tone])
            <a class="tpl-card no-hover cmp-stat-card {{ $status === $k ? 'is-selected' : '' }}"
               href="{{ route('school.compliance.documents.index', array_filter(['owner_type' => $ownerType, 'category' => $category, 'q' => $search, 'status' => $status === $k ? null : $k])) }}">
                <div class="tpl-card-body cmp-stat">
                    <span class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></span>
                    <div>
                        <div class="cmp-stat-num" style="color:{{ $color }}">{{ $counts[$k] }}</div>
                        <div class="cmp-stat-lbl">{{ $label }}</div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="tpl-form mb-3">
        <input type="hidden" name="owner_type" value="{{ $ownerType }}">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="d-flex flex-wrap align-items-end" style="gap:.6rem;">
            <div style="flex:1 1 240px;max-width:340px;">
                <label class="small mb-1">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Title, document no. or authority…" value="{{ $search }}">
            </div>
            <div style="flex:0 0 220px;">
                <label class="small mb-1">Category</label>
                <select name="category" class="form-control" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                @if($search || $category || $status)
                    <a href="{{ route('school.compliance.documents.index', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost"><i class="fas fa-times mr-1"></i> Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-file-alt"></i> {{ $ownerTypes[$ownerType] }} Documents</h5>
            <span class="text-muted" style="font-size:12px;">{{ $documents->total() }} document(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        @if($ownerType === 'staff')<th>Staff</th>@endif
                        <th>Doc No.</th>
                        <th>Issue</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        <tr>
                            <td>{{ $doc->title }}</td>
                            <td><span class="text-muted small">{{ $categories[$doc->category] ?? $doc->category }}</span></td>
                            @if($ownerType === 'staff')<td>{{ $staffNames[$doc->owner_id] ?? '—' }}</td>@endif
                            <td>{{ $doc->doc_number ?: '—' }}</td>
                            <td>{{ optional($doc->issue_date)->format('d M Y') ?: '—' }}</td>
                            <td>{{ optional($doc->expiry_date)->format('d M Y') ?: '—' }}</td>
                            <td><span class="tpl-chip {{ $chip[$doc->status] ?? 'is-muted' }}">{{ ucfirst(str_replace('_',' ',$doc->status)) }}</span></td>
                            <td>@if($doc->isVerified())<i class="fas fa-check-circle text-success"></i>@else<span class="text-muted">—</span>@endif</td>
                            <td class="text-right text-nowrap">
                                @if($doc->file_path)
                                    <a href="{{ route('school.compliance.documents.download', $doc) }}" class="tpl-icon-btn" title="Download"><i class="fas fa-download"></i></a>
                                @endif
                                <a href="{{ route('school.compliance.documents.edit', $doc) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                <form method="POST" action="{{ route('school.compliance.documents.destroy', $doc) }}" class="d-inline" onsubmit="return confirm('Delete this document?');">
                                    @csrf @method('DELETE')
                                    <button class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
                                @if($search || $category || $status)
                                    <div class="tpl-empty-title">No documents match these filters</div>
                                    <div class="tpl-empty-sub">Try a different search, category or status.</div>
                                    <a href="{{ route('school.compliance.documents.index', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost mt-3">Clear filters</a>
                                @else
                                    <div class="tpl-empty-title">No documents yet</div>
                                    <div class="tpl-empty-sub">Add your first {{ strtolower($ownerTypes[$ownerType]) }} document to start tracking expiry.</div>
                                    <a href="{{ route('school.compliance.documents.create', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-primary mt-3">Add Document</a>
                                @endif
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $documents->links() }}</div>
@stop
