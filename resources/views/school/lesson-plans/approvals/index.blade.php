@extends('adminlte::page')

@section('title', 'Lesson Plan Approvals')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'approvals'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Plans awaiting final approval</strong>
        <form method="GET" class="form-inline">
            <select name="class_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">All classes</option>
                @foreach($classes as $c)
                    <option value="{{ $c->id }}" @selected((string)request('class_id')===(string)$c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <form action="{{ route('school.lesson-plans.approvals.bulk') }}" method="POST" id="lp-bulk-form">
        @csrf
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.4px;">
                        <tr>
                            <th style="width:36px;"><input type="checkbox" id="lp-check-all"></th>
                            <th>Plan</th>
                            <th>Teacher</th>
                            <th>@term('class') / @term('subject')</th>
                            <th>Week</th>
                            <th class="text-center">Topics</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $p)
                            <tr>
                                <td><input type="checkbox" name="plan_ids[]" value="{{ $p->id }}" class="lp-check"></td>
                                <td><a href="{{ route('school.lesson-plans.approvals.show', $p) }}" style="font-weight:600;color:#0f172a;">{{ $p->title }}</a></td>
                                <td style="font-size:0.82rem;">{{ $p->staff->user->name ?? '—' }}</td>
                                <td style="font-size:0.82rem;">{{ $p->schoolClass->name ?? '—' }}@if($p->section)/{{ $p->section->name }}@endif<div class="text-muted" style="font-size:0.74rem;">{{ $p->subject->name ?? '' }}</div></td>
                                <td style="font-size:0.82rem;">{{ $p->week_start_date?->format('d M') }} – {{ $p->week_end_date?->format('d M') }}</td>
                                <td class="text-center">{{ $p->topics_count }}</td>
                                <td class="text-right"><a href="{{ route('school.lesson-plans.approvals.show', $p) }}" class="btn btn-sm btn-primary"><i class="fas fa-stamp mr-1"></i> Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-check-circle fa-2x d-block mb-2" style="opacity:.25;"></i>No plans are awaiting approval.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($plans->count())
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <button type="submit" class="btn btn-success" onclick="return confirm('Approve all selected plans?');">
                    <i class="fas fa-check-double mr-1"></i> Approve selected
                </button>
                <div>{{ $plans->links() }}</div>
            </div>
        @endif
    </form>
</div>

@push('js')
<script>
$(function () {
    $('#lp-check-all').on('change', function () { $('.lp-check').prop('checked', this.checked); });
    $('#lp-bulk-form').on('submit', function (e) {
        if ($('.lp-check:checked').length === 0) { e.preventDefault(); alert('Select at least one plan to approve.'); }
    });
});
</script>
@endpush
@stop
