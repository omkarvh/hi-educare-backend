@extends('adminlte::page')
@section('title', 'Expiry Report')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'reports'])

<div class="card card-outline card-warning">
    <div class="card-header"><h3 class="card-title">Expiry Report &mdash; Filters</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row align-items-end">
            <input type="hidden" name="filter" value="1">
            <div class="form-group col-md-3">
                <label>Mode</label>
                <select name="mode" class="form-control">
                    <option value="both" @selected(request('mode', 'both') == 'both')>Expired + Expiring</option>
                    <option value="expired" @selected(request('mode') == 'expired')>Expired only</option>
                    <option value="expiring" @selected(request('mode') == 'expiring')>Expiring only</option>
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Window (days ahead)</label>
                <input type="number" name="days" min="1" class="form-control" value="{{ request('days', $defaultDays) }}">
            </div>
            <div class="form-group col-md-3">
                <label>Category</label>
                <select name="category_id" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <button class="btn btn-warning btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
            </div>
        </form>
    </div>
</div>

@isset($data)
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ $data['items']->count() }} item(s)</h3>
        @include('school.inventory.reports.partials._export_buttons', ['pdf' => 'school.inventory.reports.expiry.pdf', 'excel' => 'school.inventory.reports.expiry.excel'])
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr><th>Item</th><th>Category</th><th class="text-right">Qty</th><th>Expiry Date</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($data['items'] as $i)
                    <tr>
                        <td>{{ $i->name }}</td>
                        <td>{{ $i->category->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ $i->stock_quantity }}</td>
                        <td>{{ optional($i->expiry_date)->format('d M Y') }}</td>
                        <td>
                            @if($i->is_expired)
                                <span class="badge badge-danger">Expired</span>
                            @else
                                <span class="badge badge-warning">Expiring</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No items match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endisset
@stop
