@extends('adminlte::page')

@section('title', 'Approve Lesson Plan')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'approvals'])

@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="mb-3">
    <a href="{{ route('school.lesson-plans.approvals.index') }}" class="text-muted small"><i class="fas fa-arrow-left mr-1"></i> Back to approvals</a>
    <h4 class="mb-1 mt-2" style="font-weight:700;color:#0f172a;">{{ $plan->title }}</h4>
    <div class="text-muted">
        {{ $plan->schoolClass->name ?? '—' }}@if($plan->section)/{{ $plan->section->name }}@endif
        · {{ $plan->subject->name ?? '' }}
        · {{ $plan->week_start_date?->format('d M') }} – {{ $plan->week_end_date?->format('d M Y') }}
        · {{ $plan->staff->user->name ?? '' }}
        @if($plan->hod)<span class="badge badge-info ml-1">HOD-approved: {{ $plan->hod->user->name ?? '' }}</span>@endif
        @if($plan->revision_count > 0)<span class="badge badge-light ml-1">Revision {{ $plan->revision_count }}</span>@endif
    </div>
</div>

<div class="row">
    <div class="col-lg-7">
        @include('school.lesson-plans.plans._detail')
    </div>
    <div class="col-lg-5">
        @include('school.lesson-plans.plans._decision', ['mode' => 'approval'])
        <div class="mt-3">@include('school.lesson-plans.plans._history')</div>
    </div>
</div>
@stop
