@extends('adminlte::page')

@section('title', 'Visitor Details')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Visitor Details: {{ $visitorLog->visitor_name }}</h3>
    <small class="text-muted">Full visitor log entry</small>
</div>
@stop

@section('content')
<div class="tpl-card no-hover">
    <div class="tpl-card-body">
        <div class="row">

            {{-- Column for Text Details --}}
            <div class="col-md-8">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Visitor Name</dt>
                    <dd class="col-sm-8">{{ $visitorLog->visitor_name }}</dd>

                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8">{{ $visitorLog->phone }}</dd>

                    <dt class="col-sm-4">Purpose</dt>
                    <dd class="col-sm-8">{{ $visitorLog->purpose }}</dd>

                    <dt class="col-sm-4">Person to Meet</dt>
                    <dd class="col-sm-8">{{ $visitorLog->person_to_meet }}</dd>

                    <dt class="col-sm-4">ID Card Number</dt>
                    <dd class="col-sm-8">{{ $visitorLog->id_card_number ?? 'N/A' }}</dd>

                    <dt class="col-sm-4">Check-In Time</dt>
                    <dd class="col-sm-8">{{ $visitorLog->in_time ? $visitorLog->in_time->format('d F Y, h:i A') : 'N/A (Scheduled)' }}</dd>

                    <dt class="col-sm-4">Check-Out Time</dt>
                    <dd class="col-sm-8">{{ $visitorLog->out_time ? $visitorLog->out_time->format('d F Y, h:i A') : 'Still on campus' }}</dd>

                    <dt class="col-sm-4">Notes</dt>
                    <dd class="col-sm-8">{{ $visitorLog->notes ?? 'N/A' }}</dd>
                </dl>
            </div>

            {{-- Column for the Visitor's Photo --}}
            <div class="col-md-4 text-center mt-3 mt-md-0">
                @if($visitorLog->photo)
                    <img src="{{ \App\Support\Media::url($visitorLog->photo) }}" alt="Visitor Photo" class="img-thumbnail img-fluid" style="width: 100%; height: 100%; object-fit: cover;">
                @else
                    <div class="border bg-light d-flex align-items-center justify-content-center" style="height: 150px; border-radius: var(--tpl-radius-sm);">
                        <span class="text-muted">No Photo Available</span>
                    </div>
                @endif
            </div>

        </div>
    </div>
    <div class="tpl-card-foot" style="justify-content: flex-start;">
        <a href="{{ route('school.front-office.visitor-logs.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to List
        </a>
        <a href="{{ route('school.front-office.visitor-logs.visitor-card', $visitorLog) }}" target="_blank" class="btn tpl-btn-primary">
            <i class="fas fa-print mr-1"></i> Print Visitor Card
        </a>
    </div>
</div>
@stop
