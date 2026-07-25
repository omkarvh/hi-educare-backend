@extends('adminlte::page')
@section('title', 'Issue & Return Register')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Issue &amp; Return Register &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-2"><label>From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
            <div class="form-group col-md-2"><label>To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
            <div class="form-group col-md-3">
                <label>Item</label>
                <select name="item_id" class="form-control">
                    <option value="">All Items</option>
                    @foreach($items as $i)<option value="{{ $i->id }}" @selected(request('item_id') == $i->id)>{{ $i->name }}</option>@endforeach
                </select>
            </div>
            <div class="form-group col-md-2">
                <label>Recipient Type</label>
                <select name="recipient_type" class="form-control">
                    <option value="">All</option>
                    <option value="staff" @selected(request('recipient_type') == 'staff')>Staff</option>
                    <option value="student" @selected(request('recipient_type') == 'student')>Student</option>
                    <option value="department" @selected(request('recipient_type') == 'department')>Department</option>
                </select>
            </div>
            <div class="form-group col-md-2">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    <option value="issued" @selected(request('status') == 'issued')>Issued</option>
                    <option value="returned" @selected(request('status') == 'returned')>Returned</option>
                </select>
            </div>
            <div class="form-group col-md-1"><button class="btn btn-warning btn-block"><i class="fas fa-search"></i></button></div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['rows']->count() }} record(s) &mdash; Total Qty {{ $data['totalQty'] }}</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.issues.pdf', 'excel' => 'school.inventory.reports.issues.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light"><tr><th>Issue Date</th><th>Item</th><th>Recipient</th><th>Type</th><th class="text-right">Qty</th><th>Return Date</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($data['rows'] as $r)
                    <tr>
                        <td>{{ optional($r->issue_date)->format('d M Y') }}</td>
                        <td>{{ $r->item->name ?? 'Deleted item' }}</td>
                        <td>{{ $r->issued_to_name }}</td>
                        <td>{{ ucfirst($r->issued_to_type) }}</td>
                        <td class="text-right">{{ $r->quantity }}</td>
                        <td>{{ optional($r->return_date)->format('d M Y') ?? '—' }}</td>
                        <td>@if($r->status === 'returned')<span class="badge badge-info">Returned</span>@else<span class="badge badge-warning">Issued</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No issue records in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@stop
