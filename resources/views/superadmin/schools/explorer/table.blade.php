@extends('adminlte::page')

@section('title', $table . ' - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1 class="text-truncate" style="font-size:1.6rem;">
        <i class="fas fa-table text-success"></i> {{ $table }}
        @if($category === \App\Services\Tenancy\SchoolDataMap::CATEGORY_TENANT)
            <span class="badge badge-secondary" style="font-size: 0.8rem; vertical-align: middle;">tenant</span>
        @else
            <span class="badge badge-warning" style="font-size: 0.8rem; vertical-align: middle;">dependent</span>
        @endif
        <small class="text-muted" style="font-size:.85rem; vertical-align: middle;">{{ number_format($rows->total()) }} rows · {{ $school->name }}</small>
    </h1>
    <a href="{{ route('superadmin.schools.explorer.index', $school->id) }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> All tables</a>
</div>
@stop

@section('content')
@include('superadmin.schools.explorer._styles')
<div class="dx-explorer">
@include('superadmin.schools.explorer._editbar')

<div class="dx-layout">
    <aside class="dx-sidebar">
        @include('superadmin.schools.explorer._tablenav', ['active' => $table])
    </aside>

    <main class="dx-main">
        @if($filterLabel)
        <div class="alert alert-info py-1 px-2 mb-2">
            <a href="{{ route('superadmin.schools.explorer.table', [$school->id, $table]) }}" class="close">&times;</a>
            <i class="fas fa-filter"></i> Filtered by <strong>{{ $filterLabel }}</strong>
        </div>
        @endif

        <div class="card card-success card-outline mb-2">
            <div class="card-header dx-toolbar py-2">
                <form method="GET" class="form-inline">
                    @foreach(request()->except(['q', 'page']) as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <div class="input-group input-group-sm" style="max-width:320px;">
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search text columns…">
                        <div class="input-group-append">
                            <button class="btn btn-success" type="submit"><i class="fas fa-search"></i></button>
                            @if($q !== '')
                                <a href="{{ route('superadmin.schools.explorer.table', array_merge([$school->id, $table], request()->except(['q', 'page']))) }}" class="btn btn-default">Clear</a>
                            @endif
                        </div>
                    </div>
                </form>

                <div class="d-flex align-items-center" style="gap:10px;">
                    @if(session('explorer_edit_' . $school->id, false) && !in_array($table, \App\Http\Controllers\SuperAdmin\SchoolDataEditorController::UNEDITABLE_TABLES, true))
                        <a href="{{ route('superadmin.schools.explorer.create', [$school->id, $table]) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New row
                        </a>
                    @endif
                    <span class="text-muted small">Rows/page:</span>
                    <div class="btn-group btn-group-sm">
                        @foreach([25, 50, 100, 200] as $n)
                            <a href="{{ request()->fullUrlWithQuery(['per' => $n, 'page' => 1]) }}"
                               class="btn btn-outline-secondary {{ $perPage === $n ? 'active' : '' }}">{{ $n }}</a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="dx-scroll">
                <table class="table table-bordered dx-table">
                    <thead>
                        <tr>
                            @foreach($columns as $col)
                                @php
                                    $isSorted = $sort === $col;
                                    $nextDir = ($isSorted && $dir === 'asc') ? 'desc' : 'asc';
                                    $sortUrl = request()->fullUrlWithQuery(['sort' => $col, 'dir' => $nextDir, 'page' => 1]);
                                @endphp
                                <th>
                                    <a href="{{ $sortUrl }}" class="text-decoration-none">
                                        {{ $col }}
                                        @if($isSorted)
                                            <i class="fas fa-sort-{{ $dir === 'asc' ? 'up' : 'down' }} text-success"></i>
                                        @else
                                            <i class="fas fa-sort text-muted" style="opacity:.25"></i>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php $row = (array) $row; @endphp
                            <tr>
                                @foreach($columns as $col)
                                    @php $value = $row[$col] ?? null; @endphp
                                    <td title="{{ $value }}">
                                        @if($col === 'id')
                                            <span class="dx-pk"><a href="{{ route('superadmin.schools.explorer.record', [$school->id, $table, $value]) }}">{{ $value }}</a></span>
                                        @elseif(isset($fkLabels[$col][$value]) && $value !== null)
                                            {{ \Illuminate\Support\Str::limit($fkLabels[$col][$value], 40) }}
                                            <small class="text-muted">#{{ $value }}</small>
                                        @elseif($value === null)
                                            <span class="dx-null">NULL</span>
                                        @else
                                            {{ \Illuminate\Support\Str::limit((string) $value, 80) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) }}" class="text-center py-4 text-muted">No rows.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer py-2">
                {{ $rows->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </main>
</div>
</div>
@stop
