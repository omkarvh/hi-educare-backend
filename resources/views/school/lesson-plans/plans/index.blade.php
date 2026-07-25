@extends('adminlte::page')

@section('title', 'Lesson Plans')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'plans'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" class="form-row align-items-end mb-3">
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">All statuses</option>
                    @foreach(['draft'=>'Draft','pending_hod'=>'Pending HOD','pending_principal'=>'Pending Principal','approved'=>'Approved','rejected'=>'Needs revision'] as $k=>$label)
                        <option value="{{ $k }}" @selected(request('status')===$k)>{{ $label }}</option>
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
            <div class="col-md-3 mb-2">
                <label class="small text-muted mb-1">Week of</label>
                <input type="date" name="week" value="{{ request('week') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 mb-2">
                <button class="btn btn-sm btn-dark"><i class="fas fa-filter mr-1"></i> Filter</button>
                <a href="{{ route('school.lesson-plans.plans.index') }}" class="btn btn-sm btn-link text-muted">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th>Plan</th>
                        <th>@term('class') / @term('subject')</th>
                        <th>Week</th>
                        <th class="text-center">Topics</th>
                        <th class="text-center">Periods</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $p)
                        <tr>
                            <td>
                                <a href="{{ route('school.lesson-plans.plans.show', $p) }}" style="font-weight:600;color:#0f172a;">{{ $p->title }}</a>
                                @if($p->revision_count > 0)<span class="badge badge-light ml-1" title="Revisions">v{{ $p->revision_count + 1 }}</span>@endif
                            </td>
                            <td style="font-size:0.82rem;">
                                {{ $p->schoolClass->name ?? '—' }}@if($p->section) / {{ $p->section->name }}@endif
                                <div class="text-muted" style="font-size:0.74rem;">{{ $p->subject->name ?? '' }}</div>
                            </td>
                            <td style="font-size:0.82rem;">{{ $p->week_start_date?->format('d M') }} – {{ $p->week_end_date?->format('d M Y') }}</td>
                            <td class="text-center">{{ $p->topics_count }}</td>
                            <td class="text-center">{{ $p->planned_periods ?? '—' }}</td>
                            <td>@include('school.lesson-plans.plans._status', ['status' => $p->status])</td>
                            <td class="text-right" style="white-space:nowrap;">
                                <a href="{{ route('school.lesson-plans.plans.show', $p) }}" class="btn btn-xs btn-outline-secondary" title="View"><i class="fas fa-eye"></i></a>
                                @if(in_array($p->status, ['draft','rejected']))
                                    <a href="{{ route('school.lesson-plans.plans.edit', $p) }}" class="btn btn-xs btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                @endif
                                <form action="{{ route('school.lesson-plans.plans.clone', $p) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-xs btn-outline-info" title="Clone to next week"><i class="fas fa-copy"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-clipboard-list fa-2x d-block mb-2" style="opacity:.25;"></i>No lesson plans found. <a href="{{ route('school.lesson-plans.plans.create') }}">Create one</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $plans->links() }}
    </div>
</div>
@stop
