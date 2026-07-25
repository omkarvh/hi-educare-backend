@extends('adminlte::page')

@section('title', 'Lesson Plan')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'plans'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-start mb-3">
    <div>
        <h4 class="mb-1" style="font-weight:700;color:#0f172a;">{{ $plan->title }}</h4>
        <div class="text-muted">
            {{ $plan->schoolClass->name ?? '—' }}@if($plan->section) / {{ $plan->section->name }}@endif
            · {{ $plan->subject->name ?? '' }}
            · {{ $plan->week_start_date?->format('d M') }} – {{ $plan->week_end_date?->format('d M Y') }}
            · {{ $plan->staff->user->name ?? '' }}
        </div>
        <div class="mt-2">
            @include('school.lesson-plans.plans._status', ['status' => $plan->status])
            @if($plan->revision_count > 0)<span class="badge badge-light ml-1">Revision {{ $plan->revision_count }}</span>@endif
        </div>
    </div>
    <div class="text-right" style="white-space:nowrap;">
        @if($editable)
            <a href="{{ route('school.lesson-plans.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit mr-1"></i> Edit</a>
        @endif
        @if(in_array($plan->status, ['draft','rejected']))
            <form action="{{ route('school.lesson-plans.plans.submit', $plan) }}" method="POST" class="d-inline">
                @csrf
                <button class="btn btn-sm btn-primary"><i class="fas fa-paper-plane mr-1"></i> Submit for review</button>
            </form>
        @endif
        <form action="{{ route('school.lesson-plans.plans.clone', $plan) }}" method="POST" class="d-inline">
            @csrf
            <button class="btn btn-sm btn-outline-info"><i class="fas fa-copy mr-1"></i> Clone to next week</button>
        </form>
    </div>
</div>

@if($plan->status === 'rejected' && $plan->comments->where('is_resolved', false)->count())
    <div class="card border-danger shadow-sm mb-3">
        <div class="card-header bg-danger text-white py-2"><strong><i class="fas fa-comment-dots mr-1"></i> Reviewer comments to address</strong></div>
        <div class="card-body py-2">
            @foreach($plan->comments->where('is_resolved', false) as $c)
                <div class="mb-2">
                    <span class="badge badge-secondary">{{ ucfirst($c->section) }}</span>
                    {{ $c->comment }}
                    <span class="text-muted small">— {{ $c->reviewer->user->name ?? 'Reviewer' }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="row">
    <div class="col-lg-8">
        @include('school.lesson-plans.plans._detail')
    </div>

    <div class="col-lg-4">
        @include('school.lesson-plans.plans._history')
    </div>
</div>
@push('js')
<script>
$(function () {
    // Double-submit protection (Bug 7).
    $('form').on('submit', function () {
        var $form = $(this);
        setTimeout(function () {
            $form.find('button[type="submit"], button.btn').prop('disabled', true).addClass('disabled');
        }, 50);
    });
});
</script>
@endpush
@stop
