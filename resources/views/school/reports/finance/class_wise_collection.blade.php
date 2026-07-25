@extends('adminlte::page')
@section('title', term('class') . ' Wise Collection Report')

@section('content_header')
<x-reports.quick-menu />
<h3>@term('class') Wise Collection Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.class-wise-collection') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="academic_session_id" label="Select Academic Session">
                        @foreach($sessions as $session)
                        <option value="{{ $session->id }}" {{ request('academic_session_id', $current_session->id) == $session->id ? 'selected' : '' }}>
                            {{ $session->name }}
                        </option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Collection Summary for Session: {{ $sessions->find(request('academic_session_id'))->name }}</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.class-wise-collection') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ request('academic_session_id') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.class-wise-collection') }}" method="POST">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ request('academic_session_id') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>@term('class') (@term('section'))</th>
                    <th class="text-right">Total Assigned</th>
                    <th class="text-right">Total Collected</th>
                    <th class="text-right">Total Dues</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['summary'] as $item)
                <tr>
                    <td>{{ $item->class_name }} ({{ $item->section_name }})</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_assigned, 2) }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_collected, 2) }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->total_due, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center">No data found for the selected session.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th class="text-right">Grand Totals:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['assigned'], 2) }}</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['collected'], 2) }}</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['totals']['due'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif
@stop