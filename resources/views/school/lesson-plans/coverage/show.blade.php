@extends('adminlte::page')

@section('title', 'Mark Coverage')

@section('content_header')@stop

@section('content')
@include('school.lesson-plans.partials.header', ['activeTab' => 'coverage'])

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="mb-3">
    <a href="{{ route('school.lesson-plans.coverage.index') }}" class="text-muted small"><i class="fas fa-arrow-left mr-1"></i> Back to coverage</a>
    <h4 class="mb-1 mt-2" style="font-weight:700;color:#0f172a;">{{ $plan->title }}</h4>
    <div class="text-muted">
        {{ $plan->schoolClass->name ?? '—' }}@if($plan->section)/{{ $plan->section->name }}@endif
        · {{ $plan->subject->name ?? '' }}
        · {{ $plan->week_start_date?->format('d M') }} – {{ $plan->week_end_date?->format('d M Y') }}
    </div>
</div>

<form action="{{ route('school.lesson-plans.coverage.save', $plan) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Topic coverage</strong>
            <button type="button" class="btn btn-sm btn-outline-success" id="lp-mark-all-covered"><i class="fas fa-check-double mr-1"></i> Mark all covered</button>
        </div>
        <div class="card-body p-0">
            <table class="table mb-0 align-middle">
                <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;">
                    <tr><th style="width:40%">Topic</th><th style="width:170px">Status</th><th>Reason / date</th></tr>
                </thead>
                <tbody>
                    @forelse($plan->topics as $t)
                        @php
                            $covStatus = old("topics.{$t->id}.coverage_status", $t->coverage_status);
                            $covReason = old("topics.{$t->id}.coverage_reason", $t->coverage_reason);
                            $covDate   = old("topics.{$t->id}.covered_on", $t->covered_on?->format('Y-m-d'));
                        @endphp
                        <tr class="lp-cov-row">
                            <td>
                                {{ $t->topic_text }}
                                @if($t->syllabus_id)<span class="badge badge-light ml-1">Syllabus</span>@endif
                                @if($t->classwork_id)<div class="text-success" style="font-size:0.72rem;"><i class="fas fa-link"></i> Logged to Classwork</div>@endif
                            </td>
                            <td>
                                <select name="topics[{{ $t->id }}][coverage_status]" class="form-control form-control-sm lp-cov-status">
                                    @foreach(['pending'=>'Pending','covered'=>'Covered','partial'=>'Partial','not_covered'=>'Not covered'] as $k=>$label)
                                        <option value="{{ $k }}" @selected($covStatus===$k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" name="topics[{{ $t->id }}][coverage_reason]" class="form-control form-control-sm mb-1 lp-cov-reason" value="{{ $covReason }}" placeholder="Reason (for partial / not covered)">
                                <input type="date" name="topics[{{ $t->id }}][covered_on]" class="form-control form-control-sm lp-cov-date" value="{{ $covDate }}" title="Date covered">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted text-center py-3">This plan has no topics.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save coverage</button>
            <span class="text-muted small ml-2">Covered / partial topics are auto-logged to Classwork &amp; Logbook.</span>
        </div>
    </div>
</form>

@push('js')
<script>
$(function () {
    function sync($row) {
        var status = $row.find('.lp-cov-status').val();
        $row.find('.lp-cov-reason').toggle(status === 'partial' || status === 'not_covered');
        $row.find('.lp-cov-date').toggle(status === 'covered' || status === 'partial');
    }
    $('.lp-cov-row').each(function () { sync($(this)); });
    $('.lp-cov-status').on('change', function () { sync($(this).closest('.lp-cov-row')); });
    $('#lp-mark-all-covered').on('click', function () {
        $('.lp-cov-status').val('covered').trigger('change');
    });

    // Double-submit protection.
    $('form').on('submit', function () {
        var $form = $(this);
        setTimeout(function () {
            $form.find('button[type="submit"]').prop('disabled', true).addClass('disabled');
        }, 50);
    });
});
</script>
@endpush
@stop
