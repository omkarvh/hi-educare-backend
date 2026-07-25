@extends('adminlte::page')

@section('title', 'Parent–Teacher Meetings')

@section('content_header')
    <h1 class="m-0" style="font-weight:700;font-size:1.5rem;color:#0f172a;">Parent–Teacher Meetings</h1>
    <p class="text-muted mb-0" style="font-size:0.9rem;">For {{ $student->first_name }} {{ $student->last_name }}</p>
@stop

@php
    $attBadge = ['pending'=>'secondary','present'=>'success','absent'=>'danger','rescheduled'=>'warning'];
    $attLabel = ['pending'=>'Awaiting','present'=>'You attended','absent'=>'Marked absent','rescheduled'=>'Rescheduled'];
@endphp

@section('content')
<div class="row">
    @forelse($invitations as $inv)
        @php $m = $inv->meeting; @endphp
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card h-100 shadow-sm" style="border-radius:12px;">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="badge badge-light" style="font-size:0.72rem;">{{ ucfirst(str_replace('_',' ',$m->status)) }}</span>
                        <span class="badge badge-{{ $attBadge[$inv->attendance_status] ?? 'secondary' }}" style="font-size:0.72rem;">{{ $attLabel[$inv->attendance_status] ?? ucfirst($inv->attendance_status) }}</span>
                    </div>
                    <h5 style="font-weight:700;color:#0f172a;">{{ $m->title }}</h5>
                    <div class="text-muted mb-2" style="font-size:0.85rem;">
                        <div><i class="far fa-calendar mr-2"></i>{{ $m->meeting_date?->format('l, d M Y') }}</div>
                        @if($m->start_time)<div><i class="far fa-clock mr-2"></i>{{ \Illuminate\Support\Carbon::parse($m->start_time)->format('h:i A') }}</div>@endif
                        <div><i class="fas fa-map-marker-alt mr-2"></i>{{ $m->mode === 'online' ? 'Online' : ($m->venue ?: 'School campus') }}</div>
                    </div>
                    <a href="{{ route('parent.ptm.show', $m) }}" class="btn btn-sm btn-primary mt-auto"><i class="fas fa-eye mr-1"></i> View details &amp; remarks</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body text-center text-muted py-5">
                    <i class="fas fa-handshake fa-3x mb-3" style="opacity:.2;"></i>
                    <h5>No meetings yet</h5>
                    <p class="mb-0">When the school schedules a Parent–Teacher Meeting for {{ $student->first_name }}, it will appear here.</p>
                </div>
            </div>
        </div>
    @endforelse
</div>
@stop
