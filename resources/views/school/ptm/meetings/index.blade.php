@extends('adminlte::page')

@section('title', 'PTM — Schedule Meetings')

@section('content_header')@stop

@php
    $statusBadge = [
        'draft'=>'secondary','scheduled'=>'info','notified'=>'primary',
        'in_progress'=>'warning','completed'=>'success','cancelled'=>'danger',
    ];
@endphp

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'meetings'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end mb-3">
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">All statuses</option>
                    @foreach(['draft','scheduled','notified','in_progress','completed','cancelled'] as $s)
                        <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">@term('class')</label>
                <select name="class_id" class="form-control form-control-sm">
                    <option value="">All classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected((string)request('class_id')===(string)$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2">
                <label class="small text-muted mb-1">From</label>
                <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 mb-2">
                <label class="small text-muted mb-1">To</label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 mb-2">
                <button class="btn btn-sm btn-dark btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th>Meeting</th>
                        <th>Date / Time</th>
                        <th>Scope</th>
                        <th class="text-center">Invited</th>
                        <th class="text-center">Present</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($meetings as $m)
                        <tr>
                            <td>
                                <a href="{{ route('school.ptm.meetings.show', $m) }}" style="font-weight:600;color:#0f172a;">{{ $m->title }}</a>
                                <div class="text-muted" style="font-size:0.74rem;">{{ ucfirst($m->mode) }}@if($m->venue) · {{ $m->venue }}@endif</div>
                            </td>
                            <td>
                                {{ $m->meeting_date?->format('d M Y') }}
                                @if($m->start_time)<div class="text-muted" style="font-size:0.74rem;">{{ \Illuminate\Support\Carbon::parse($m->start_time)->format('h:i A') }}@if($m->end_time) – {{ \Illuminate\Support\Carbon::parse($m->end_time)->format('h:i A') }}@endif</div>@endif
                            </td>
                            <td style="font-size:0.82rem;">
                                @if($m->scope === 'school') <span class="badge badge-light">Whole school</span>
                                @else {{ $m->schoolClass->name ?? '—' }}@if($m->section) / {{ $m->section->name }}@endif
                                @endif
                            </td>
                            <td class="text-center">{{ $m->invitations_count }}</td>
                            <td class="text-center">{{ $m->present_count }}</td>
                            <td><span class="badge badge-{{ $statusBadge[$m->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_',' ',$m->status)) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('school.ptm.meetings.show', $m) }}" class="btn btn-xs btn-outline-secondary" title="View"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('school.ptm.meetings.edit', $m) }}" class="btn btn-xs btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('school.ptm.meetings.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this meeting and its roster?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-handshake fa-2x d-block mb-2" style="opacity:.25;"></i>No meetings yet. <a href="{{ route('school.ptm.meetings.create') }}">Schedule your first PTM</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $meetings->links() }}
    </div>
</div>
@stop
