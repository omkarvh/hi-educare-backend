@extends('adminlte::page')
@section('title', 'All Transactions')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('css')
<style>
    .tx-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .tx-filters .form-group { margin-bottom: 0; }
    @media (max-width: 575.98px) {
        .tx-filters .form-group { width: 100%; }
        .tx-filters .form-control { width: 100%; }
        .tx-filters .btn { flex: 1 1 auto; }
    }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'transactions'])
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <form class="tx-filters" onsubmit="return false;">
            <div class="form-group">
                <label for="start_date">From</label>
                <input type="date" id="start_date" class="form-control">
            </div>
            <div class="form-group">
                <label for="end_date">To</label>
                <input type="date" id="end_date" class="form-control">
            </div>
            <div class="form-group">
                <button type="button" class="btn tpl-btn-primary" id="apply_filter_btn"><i class="fas fa-filter mr-1"></i> Filter</button>
                <button type="button" class="btn tpl-btn-ghost" id="clear_filter_btn"><i class="fas fa-times-circle mr-1"></i> Clear</button>
            </div>
        </form>
    </div>
</div>

<table id="transactions-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Order ID / Receipt #</th>
            <th>Student</th>
            <th>Payment Mode</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Gateway Charge</th>
            <th class="text-right">Total Paid</th>
            <th class="text-center">Status</th>
            <th>Date</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
</table>
@stop

@push('js')
<script>
    $(document).ready(function() {
        // Initialize DataTable
        var table = tplDataTable('#transactions-table', {
            tplTitle: '<i class="fas fa-exchange-alt"></i> All Fee Transactions',
            tplView: { key: 'school-fee-transactions' },
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.transactions.index') }}",
                data: function(d) {
                    // Pass individual From / To dates to the server
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                }
            },
            columns: [
                { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
                { data: 'order_id', name: 'order_id' },
                { data: 'student', name: 'student_name' }, // Maps to the CONCAT alias in the union query
                { data: 'payment_mode', name: 'payment_mode' },
                { data: 'amount_formatted', name: 'amount', className: 'text-right text-nowrap' },
                { data: 'gateway_charge_formatted', name: 'gateway_charge', className: 'text-right text-nowrap' },
                { data: 'total_paid_formatted', name: 'total_amount', className: 'text-right text-nowrap font-weight-bold' },
                { data: 'status', name: 'status', className: 'text-center' },
                { data: 'created_at', name: 'created_at', className: 'text-nowrap' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
            ],
            order: [[8, 'desc']], // Order by date descending
            language: { searchPlaceholder: 'Search transactions…' }
        });

        // Apply filter
        $('#apply_filter_btn').on('click', function() {
            table.draw();
        });

        // Re-filter automatically when either date changes
        $('#start_date, #end_date').on('change', function() {
            table.draw();
        });

        // Clear filter
        $('#clear_filter_btn').on('click', function() {
            $('#start_date').val('');
            $('#end_date').val('');
            table.draw();
        });
    });
</script>
@endpush
