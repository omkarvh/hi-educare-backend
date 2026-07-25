@extends('adminlte::page')

@section('title', 'Student Houses')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Student Houses</h3>
        <small class="text-muted">Group students into houses for sports &amp; activities</small>
    </div>
    <a href="{{ route('school.student-houses.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New House
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-home"></i> All Houses</h5>
        <span class="hs-count">{{ $houses->count() }} {{ Str::plural('house', $houses->count()) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th class="tpl-td-num tpl-hide-sm">#</th>
                    <th>Name</th>
                    <th>Students</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($houses as $house)
                <tr>
                    <td class="tpl-td-num tpl-hide-sm">{{ $loop->iteration }}</td>
                    <td class="tpl-cell-primary hs-name">{{ $house->name }}</td>
                    <td data-th="Students"><span class="tpl-chip is-indigo">{{ $house->students_count }}</span></td>
                    <td class="tpl-cell-actions text-right text-nowrap">
                        <a href="{{ route('school.student-houses.edit', $house->id) }}" class="tpl-icon-btn" title="Edit house">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('school.student-houses.destroy', $house->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this house?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete house">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-home"></i></div>
                            <div class="tpl-empty-title">No houses yet</div>
                            <div class="tpl-empty-sub">Create a house to start grouping students for sports and activities.</div>
                            <a href="{{ route('school.student-houses.create') }}" class="btn tpl-btn-primary mt-3">
                                <i class="fas fa-plus mr-1"></i> Add New House
                            </a>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    /* Layout only — colors come from the global tpl theme (css/tpl-theme.css). */
    .hs-count { font-size: 12px; font-weight: 500; color: var(--tpl-text-3); }
    .hs-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
