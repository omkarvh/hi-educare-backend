@extends('adminlte::page')

@section('title', 'PTM — Attendance & Remarks')

@section('content_header')@stop

@php
    $statusBadge = [
        'draft'=>'secondary','scheduled'=>'info','notified'=>'primary',
        'in_progress'=>'warning','completed'=>'success','cancelled'=>'danger',
    ];
@endphp

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'record'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Meetings you can record</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th class="pl-3">Meeting</th>
                        <th>Date</th>
                        <th>Scope</th>
                        <th class="text-center">Invited</th>
                        <th class="text-center">Present</th>
                        <th>Status</th>
                        <th class="text-right pr-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($meetings as $m)
                        <tr>
                            <td class="pl-3" style="font-weight:600;color:#0f172a;">{{ $m->title }}</td>
                            <td>{{ $m->meeting_date?->format('d M Y') }}</td>
                            <td style="font-size:0.82rem;">
                                @if($m->scope === 'school')<span class="badge badge-light">Whole school</span>
                                @else {{ $m->schoolClass->name ?? '—' }}@if($m->section) / {{ $m->section->name }}@endif @endif
                            </td>
                            <td class="text-center">{{ $m->invitations_count }}</td>
                            <td class="text-center">{{ $m->present_count }}</td>
                            <td><span class="badge badge-{{ $statusBadge[$m->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_',' ',$m->status)) }}</span></td>
                            <td class="text-right pr-3">
                                <a href="{{ route('school.ptm.record.show', $m) }}" class="btn btn-xs btn-primary"><i class="fas fa-clipboard-check mr-1"></i> Record</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-clipboard fa-2x d-block mb-2" style="opacity:.25;"></i>
                            No meetings to record yet.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($meetings->hasPages())<div class="card-footer bg-white">{{ $meetings->links() }}</div>@endif
</div>
@stop
