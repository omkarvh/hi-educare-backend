@extends('adminlte::page')

@section('title', 'Academic Sessions')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'sessions'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap: 8px;">
    <a href="{{ route('school.academic-sessions.rollover.create') }}" class="btn tpl-btn-ghost"><i class="fas fa-people-arrows mr-1"></i> Year-End Rollover</a>
    <a href="{{ route('school.academic-sessions.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add New Session</a>
</div>

<table id="sessions-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Period</th>
            <th>Students Enrolled</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sessions as $session)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>
                <span class="ses-name">{{ $session->name }}</span>
                @if($session->short_label)<span class="text-muted small">({{ $session->short_label }})</span>@endif
            </td>
            <td>
                @if($session->start_date && $session->end_date)
                    {{ $session->start_date->format('d M Y') }} <span class="text-muted">→</span> {{ $session->end_date->format('d M Y') }}
                @else
                    <span class="text-muted" title="Add dates via Edit">— not set —</span>
                @endif
            </td>
            <td>{{ number_format($session->students_count ?? 0) }}</td>
            <td>
                @if($session->is_current)
                    <span class="tpl-chip is-green">Current</span>
                @endif
                @if($session->is_locked)
                    <span class="tpl-chip is-muted"><i class="fas fa-lock"></i> Locked</span>
                @endif
                @php
                    $statusChip = [
                        'active' => 'is-blue', 'upcoming' => 'is-muted',
                        'archived' => 'is-muted', 'draft' => 'is-muted', 'locked' => 'is-muted',
                    ][$session->status] ?? 'is-muted';
                @endphp
                @unless($session->is_current && $session->status === 'active')
                    <span class="tpl-chip {{ $statusChip }}">{{ ucfirst($session->status ?? 'active') }}</span>
                @endunless
            </td>
            <td class="text-right">
                <div class="ses-actions justify-content-end">
                    <a href="{{ route('school.academic-sessions.edit', $session->id) }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-pen mr-1"></i> Edit</a>
                    @unless($session->is_current)
                        <form action="{{ route('school.academic-sessions.set-current', $session->id) }}" method="POST" class="d-inline m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm tpl-btn-ghost" onclick="return confirm('Make “{{ $session->name }}” the current session? This switches the whole school into this academic year.')"><i class="fas fa-check mr-1"></i> Set Current</button>
                        </form>
                        @if(($session->status ?? 'active') !== 'archived')
                        <form action="{{ route('school.academic-sessions.archive', $session->id) }}" method="POST" class="d-inline m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm tpl-btn-ghost" onclick="return confirm('Archive “{{ $session->name }}”? It stays in history but is marked finished.')"><i class="fas fa-archive mr-1"></i> Archive</button>
                        </form>
                        @endif
                        <form action="{{ route('school.academic-sessions.destroy', $session->id) }}" method="POST" class="d-inline m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm tpl-btn-ghost ses-del" onclick="return confirm('Delete this session? This cannot be undone.')"><i class="fas fa-trash"></i></button>
                        </form>
                    @endunless
                </div>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@stop

@section('css')
<style>
    .ses-name { font-weight: 600; color: var(--tpl-text); }
    .ses-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .ses-actions .btn { font-size: 12px; padding: 4px 10px; }
    .ses-del { color: var(--tpl-red) !important; border-color: var(--tpl-red-soft) !important; }
    .ses-del:hover { background: var(--tpl-red-soft) !important; border-color: var(--tpl-red) !important; }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#sessions-table', {
            tplTitle: '<i class="fas fa-calendar-alt"></i> All Sessions',
            tplView: { key: 'school-academic-sessions' },
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: -1, orderable: false, searchable: false }
            ],
            order: [[1, 'asc']],
            language: { searchPlaceholder: 'Search sessions…' }
        });
    });
</script>
@stop
