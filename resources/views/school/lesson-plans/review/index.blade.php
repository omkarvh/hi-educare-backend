@extends('adminlte::page')

@section('title', 'Lesson Plan Review')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'review'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Plans awaiting your review (HOD)</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th>Plan</th>
                        <th>Teacher</th>
                        <th>@term('class') / @term('subject')</th>
                        <th>Week</th>
                        <th class="text-center">Topics</th>
                        <th>Submitted</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $p)
                        <tr>
                            <td><a href="{{ route('school.lesson-plans.review.show', $p) }}" style="font-weight:600;color:#0f172a;">{{ $p->title }}</a></td>
                            <td style="font-size:0.82rem;">{{ $p->staff->user->name ?? '—' }}</td>
                            <td style="font-size:0.82rem;">{{ $p->schoolClass->name ?? '—' }}@if($p->section)/{{ $p->section->name }}@endif<div class="text-muted" style="font-size:0.74rem;">{{ $p->subject->name ?? '' }}</div></td>
                            <td style="font-size:0.82rem;">{{ $p->week_start_date?->format('d M') }} – {{ $p->week_end_date?->format('d M') }}</td>
                            <td class="text-center">{{ $p->topics_count }}</td>
                            <td style="font-size:0.78rem;" class="text-muted">{{ $p->submitted_at?->diffForHumans() }}</td>
                            <td class="text-right"><a href="{{ route('school.lesson-plans.review.show', $p) }}" class="btn btn-sm btn-primary"><i class="fas fa-user-check mr-1"></i> Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-check-circle fa-2x d-block mb-2" style="opacity:.25;"></i>Nothing awaiting your review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($plans->hasPages())<div class="card-footer bg-white">{{ $plans->links() }}</div>@endif
</div>
@stop
