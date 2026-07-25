@extends('adminlte::page')
@section('title', 'Student Fee Ledger')
@section('plugins.Select2', true)

@section('content_header')
<x-reports.quick-menu />
<h3>Student Fee Ledger</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Select Student</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.student-fee-ledger') }}" method="GET">
            <div class="row">
                <div class="col-md-6">
                    {{-- ▼▼▼ THIS ENTIRE BLOCK IS REPLACED ▼▼▼ --}}
                    <div class="form-group">
                        <label for="student_id">Search Student by Name or Admission No.</label>
                        <select name="student_id" id="student_id" class="form-control" data-placeholder="Select a student..." required>
                            @if($selectedStudent)
                            <option value="{{ $selectedStudent->id }}" selected>
                                {{ $selectedStudent->fullName }} ({{$selectedStudent->admission_no}})
                            </option>
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate Ledger</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
@php
    $student = $reportData['student'];
    $currentSession = $student->sessions->first();
    $totalCharges = $reportData['ledger']->sum('charge');
    $totalPayments = $reportData['ledger']->sum('payment');
    $finalBalance = $reportData['ledger']->last()->balance ?? 0;
@endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Fee Ledger for {{ $student->fullName }}</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.student-fee-ledger') }}" method="POST">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.student-fee-ledger') }}" method="POST">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export Statement</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        {{-- Student Details Strip --}}
        <div class="row mb-3 p-2" style="background-color: #f8f9fa; border-radius: 4px; border: 1px solid #dee2e6;">
            <div class="col-md-3">
                <small class="text-muted d-block">Admission No</small>
                <strong>{{ $student->admission_no }}</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">@term('class') / @term('section')</small>
                <strong>{{ $currentSession->schoolClass->name ?? '-' }} ({{ $currentSession->section->name ?? '-' }})</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Father's Name</small>
                <strong>{{ $student->father_name ?? '-' }}</strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Phone</small>
                <strong>{{ $student->father_phone ?? $student->student_phone ?? '-' }}</strong>
            </div>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th>Mode</th>
                    <th class="text-right">Charges (Dr.)</th>
                    <th class="text-right">Payments (Cr.)</th>
                    <th class="text-right">Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['ledger'] as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->particulars }}</td>
                    <td>{{ $item->payment_mode ?? '' }}</td>
                    <td class="text-right">{{ $item->charge > 0 ? config('school.currency_symbol') . number_format($item->charge, 2) : '-' }}</td>
                    <td class="text-right">{{ $item->payment > 0 ?  config('school.currency_symbol')  . number_format($item->payment, 2) : '-' }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->balance, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-weight-bold" style="background-color: #f0f0f0; border-top: 2px solid #333;">
                    <td colspan="3" class="text-right"><strong>Total</strong></td>
                    <td class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($totalCharges, 2) }}</strong></td>
                    <td class="text-right"><strong>{{ config('school.currency_symbol') }}{{ number_format($totalPayments, 2) }}</strong></td>
                    <td class="text-right"><strong class="text-{{ $finalBalance > 0 ? 'danger' : 'success' }}">{{ config('school.currency_symbol') }}{{ number_format($finalBalance, 2) }}</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif
@stop

@push('js')
<script>
    // This JavaScript now works perfectly with the standard <select> tag
    $('#student_id').select2({
        ajax: {
            url: '{{ route("school.select2.search.students") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    term: params.term
                };
            },
            processResults: function(data) {
                return {
                    results: data.results
                };
            },
            cache: true
        },
        minimumInputLength: 1 // Start searching after 1 character is typed
    });
</script>
@endpush