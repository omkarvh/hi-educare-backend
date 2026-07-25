@extends('adminlte::page')

@section('title', 'OSM — Sessions')

@section('content_header')@stop

@php
    $statusBadge = [
        'draft'=>'secondary','uploading'=>'info','ready'=>'info',
        'evaluating'=>'warning','moderation'=>'primary','completed'=>'success','archived'=>'secondary',
    ];
@endphp

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'sessions'])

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
                    @foreach(['draft','uploading','ready','evaluating','moderation','completed','archived'] as $s)
                        <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>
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
                <button class="btn btn-sm btn-dark btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th>Session</th>
                        <th>@term('class') / @term('subject')</th>
                        <th class="text-center">Sheets</th>
                        <th class="text-center">Progress</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $s)
                        @php $pct = $s->answer_sheets_count > 0 ? (int) round($s->evaluated_sheets_count / $s->answer_sheets_count * 100) : 0; @endphp
                        <tr>
                            <td>
                                <a href="{{ route('school.osm.sessions.show', $s) }}" style="font-weight:600;color:#0f172a;">{{ $s->title }}</a>
                                <div class="text-muted" style="font-size:0.74rem;">
                                    @if($s->anonymous_mode)<span class="badge badge-dark">Anonymous</span>@endif
                                    Max {{ rtrim(rtrim(number_format($s->total_marks,2),'0'),'.') }}
                                </div>
                            </td>
                            <td style="font-size:0.85rem;">
                                {{ $s->schoolClass->name ?? '—' }}@if($s->section) / {{ $s->section->name }}@endif
                                <div class="text-muted" style="font-size:0.74rem;">{{ $s->subject->name ?? '—' }}</div>
                            </td>
                            <td class="text-center">{{ $s->answer_sheets_count }}</td>
                            <td class="text-center" style="min-width:120px;">
                                <div class="progress" style="height:7px;border-radius:5px;">
                                    <div class="progress-bar" style="width:{{ $pct }}%;background:#7c3aed;"></div>
                                </div>
                                <span class="text-muted" style="font-size:0.72rem;">{{ $s->evaluated_sheets_count }}/{{ $s->answer_sheets_count }}</span>
                            </td>
                            <td><span class="badge badge-{{ $statusBadge[$s->status] ?? 'secondary' }}">{{ ucfirst($s->status) }}</span></td>
                            <td class="text-right">
                                <a href="{{ route('school.osm.sessions.show', $s) }}" class="btn btn-xs btn-outline-secondary" title="Open"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('school.osm.sessions.edit', $s) }}" class="btn btn-xs btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('school.osm.sessions.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this session, its sheets and all marks?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-layer-group fa-2x d-block mb-2" style="opacity:.25;"></i>No sessions yet. <a href="{{ route('school.osm.sessions.create') }}">Create your first evaluation session</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sessions->links() }}
    </div>
</div>
@stop
