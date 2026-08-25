@extends('adminlte::page')
@section('title', 'Search Due Fees')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('css')
<style>
    /* Expand/collapse toggle recoloured to the tpl accent */
    td.details-control { cursor: pointer; }
    td.details-control .fa-plus-circle { color: var(--tpl-primary) !important; }

    /* Compact summary cards (JS fills the values by id) */
    .df-sum {
        display: flex; align-items: center; justify-content: space-between;
        padding: 12px 14px; border-radius: var(--tpl-radius); color: #fff;
        box-shadow: 0 4px 12px rgba(17, 24, 39, .12);
    }
    .df-sum-label { font-size: .68rem; letter-spacing: .03em; text-transform: uppercase; opacity: .9; }
    .df-sum-value { font-size: 1.2rem; font-weight: 800; line-height: 1.2; }
    .df-sum-pct { font-size: .7rem; font-weight: 600; opacity: .9; }
    .df-sum i { opacity: .4; }

    /* Collapsed "why don't these match?" explainer inside the scope banner */
    .df-why { margin-top: 6px; }
    .df-why > summary {
        cursor: pointer; font-weight: 600; font-size: 12.5px;
        display: inline-block; text-decoration: underline dotted;
    }
    .df-why > summary::marker { font-size: .8em; }
    .df-why[open] > summary { margin-bottom: 6px; }
    .df-why-body {
        color: var(--tpl-text-2);
        border-top: 1px solid var(--tpl-primary-border);
        padding-top: 8px;
    }
    .df-why-body p { font-size: 13px; }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'due-fees'])
@include('school.partials._alerts')

<h3 class="mb-3 text-dark font-weight-bold">Search Due Fees Report</h3>

{{-- Search Filter --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <form method="GET" action="{{ route('school.due-fees.index') }}">
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-3 col-6 form-group">
                    <label for="class_id">@term('class')</label>
                    <select name="class_id" id="class_id" class="form-control">
                        <option value="">-- Select @term('class') --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-6 form-group">
                    <label for="section_id">@term('section') <small class="text-muted">(Optional)</small></label>
                    <select name="section_id" id="section_id" class="form-control">
                        <option value="">-- All @terms('section') --</option>
                    </select>
                </div>
                <div class="col-md-3 col-6 form-group">
                    <label>Filter Due Date</label>
                    <select name="filter_type" id="filter_type" class="form-control">
                        <option value="all" {{ request('filter_type') == 'all' ? 'selected' : '' }}>Full Due (All Time)</option>
                        <option value="this_month" {{ request('filter_type') == 'this_month' ? 'selected' : '' }}>Due This Month</option>
                        <option value="this_quarter" {{ request('filter_type') == 'this_quarter' ? 'selected' : '' }}>Due This Quarter</option>
                        <option value="next_6_months" {{ request('filter_type') == 'next_6_months' ? 'selected' : '' }}>Due Next 6 Months</option>
                        <option value="custom" {{ request('filter_type') == 'custom' ? 'selected' : '' }}>Custom Demand Date</option>
                    </select>
                </div>
                <div class="col-md-2 col-6 form-group" id="custom_date_div" style="display: {{ request('filter_type') == 'custom' ? 'block' : 'none' }};">
                    <label>Due By (Demand Date)</label>
                    <input type="date" name="due_date" class="form-control" value="{{ request('due_date') }}">
                </div>
                <div class="col-md-2 form-group">
                    <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-search mr-1"></i> Search</button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- Scope caption. Sits ABOVE the cards on purpose: these totals cover only the
     students in the table, so anyone comparing them with the Fees Dashboard
     (whole school) reads the "why" before they read the numbers. --}}
<div class="tpl-banner mb-2">
    <i class="fas fa-info-circle"></i>
    <strong>These totals cover only the students listed below</strong> — the ones who still owe.
    Students who have already cleared their fees are not counted here, so this page reads lower
    than the Fees Dashboard. That is expected, not an error.
    <details class="df-why">
        <summary>Why don't these match the Fees Dashboard?</summary>
        <div class="df-why-body">
            <p class="mb-2">The two pages answer two different questions, so only one figure is meant to agree:</p>
            <ul class="tpl-tips mb-2">
                <li><strong>Fees Dashboard</strong> — the whole school, all academic years, <em>including</em> students who have paid in full. It is your overall ledger.</li>
                <li><strong>This report</strong> — a defaulter list. It counts only students with a balance, so <strong>Total Demand</strong>, <strong>Collected</strong> and <strong>Discount</strong> are always lower. Money collected from students who fully paid cannot appear here, because those students are not on the list.</li>
                <li><strong>Outstanding</strong> is the one figure that should equal the Dashboard's <strong>Total Due</strong> — but only in this default view. Pick a @term('class'), @term('section') or demand date and it narrows to that selection.</li>
            </ul>
            <p class="mb-0">So a smaller <strong>Collected</strong> here does not mean money is missing — it means those payers are not defaulters.</p>
        </div>
    </details>
</div>

{{-- Compact summary cards (reflect the current filter) --}}
<div class="row mb-2">
    @php
        // Labels name the population explicitly ("With Dues" / "From Them"): the
        // bare words "Collected" and "Discount" were being read as school-wide.
        $sumCards = [
            ['id' => 'students', 'label' => 'Students With Dues', 'bg' => 'linear-gradient(135deg,#4098d7,#3c8dbc)', 'icon' => 'fa-user-graduate', 'pct' => false],
            ['id' => 'total',    'label' => 'Demand From Them',   'bg' => 'linear-gradient(135deg,#1cb5cc,#17a2b8)', 'icon' => 'fa-file-invoice',   'pct' => false],
            ['id' => 'paid',     'label' => 'Paid So Far',        'bg' => 'linear-gradient(135deg,#2fbd52,#28a745)', 'icon' => 'fa-hand-holding-usd', 'pct' => true],
            ['id' => 'discount', 'label' => 'Discount Given',     'bg' => 'linear-gradient(135deg,#7d4fd1,#6f42c1)', 'icon' => 'fa-tags',           'pct' => true],
            ['id' => 'due',      'label' => 'Still Outstanding',  'bg' => 'linear-gradient(135deg,#e5495a,#dc3545)', 'icon' => 'fa-exclamation-circle', 'pct' => true],
        ];
    @endphp
    @foreach($sumCards as $c)
    <div class="col-6 col-md mb-2">
        <div class="df-sum" style="background: {{ $c['bg'] }};">
            <div>
                <div class="df-sum-label">{{ $c['label'] }}</div>
                <div style="line-height:1.2;">
                    <span class="df-sum-value" id="sum-{{ $c['id'] }}">—</span>
                    @if($c['pct'])
                    <span class="df-sum-pct" id="sum-{{ $c['id'] }}-pct"></span>
                    @endif
                </div>
            </div>
            <i class="fas {{ $c['icon'] }} fa-lg"></i>
        </div>
    </div>
    @endforeach
</div>

{{-- Results --}}
<table id="due-fees-table" class="table tpl-table w-100">
    <thead>
        <tr>
            <th style="width:18px"></th>
            <th style="width:40px">#</th>
            <th>Admission No</th>
            <th>Student Name</th>
            <th>Parent Name</th>
            <th>Fee Groups</th>
            <th>Due Date</th>
            <th class="text-right">Total Amount</th>
            <th class="text-right">Paid Amount</th>
            <th class="text-right">Discount</th>
            <th class="text-right">Due Amount</th>
            <th class="text-center no-export">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#filter_type').change(function() {
            if ($(this).val() == 'custom') {
                $('#custom_date_div').show();
            } else {
                $('#custom_date_div').hide();
            }
        });

        let dueFeesTable = tplDataTable('#due-fees-table', {
            tplTitle: '<i class="fas fa-file-invoice-dollar"></i> Due Fees List',
            tplView: false,
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: {
                url: '{{ route("school.due-fees.data") }}',
                data: function(d) {
                    d.class_id = $('#class_id').val();
                    d.section_id = $('#section_id').val();
                    d.filter_type = $('#filter_type').val();
                    d.due_date = $('input[name="due_date"]').val();
                }
            },
            order: [[10, 'desc']],
            lengthMenu: [[10, 25, 50, 100, 200, -1], [10, 25, 50, 100, 200, 'All']],
            columns: [
                {
                    className: 'details-control text-center',
                    orderable: false,
                    searchable: false,
                    data: null,
                    defaultContent: '<i class="fas fa-plus-circle" style="cursor:pointer"></i>'
                },
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'admission_no', name: 'admission_no' },
                { data: 'student_name', name: 'student_name' },
                { data: 'parent_name', name: 'parent_name', orderable: false, searchable: true },
                { data: 'fee_group_name', name: 'fee_group_name', orderable: false, searchable: false },
                { data: 'due_date_formatted', name: 'due_date_formatted', searchable: false, className: 'text-nowrap' },
                { data: 'total_amount_formatted', name: 'total_amount', searchable: false, className: 'text-right text-nowrap' },
                { data: 'paid_amount_formatted', name: 'paid_amount', searchable: false, className: 'text-right text-nowrap' },
                { data: 'discount_amount_formatted', name: 'discount_amount', searchable: false, className: 'text-right text-nowrap' },
                { data: 'due_amount_formatted', name: 'due_amount', searchable: false, className: 'text-right text-nowrap font-weight-bold' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' }
            ],
            buttons: [
                { extend: 'copy',  text: '<i class="fas fa-copy"></i>', titleAttr: 'Copy to clipboard', exportOptions: { columns: ':not(.details-control, .no-export)' } },
                { extend: 'csv',   text: 'CSV',   titleAttr: 'Export CSV',   exportOptions: { columns: ':not(.details-control, .no-export)' } },
                { extend: 'excel', text: 'Excel', titleAttr: 'Export Excel', exportOptions: { columns: ':not(.details-control, .no-export)' } },
                { extend: 'pdf',   text: 'PDF',   titleAttr: 'Export PDF',   exportOptions: { columns: ':not(.details-control, .no-export)' } },
                { extend: 'print', text: '<i class="fas fa-print"></i>', titleAttr: 'Print', exportOptions: { columns: ':not(.details-control, .no-export)' } },
                { extend: 'colvis', text: '<i class="fas fa-columns mr-1"></i> Columns', titleAttr: 'Show / hide columns' }
            ],
            language: { searchPlaceholder: 'Search students…' }
        });

        // Expand / collapse a student's fee-group breakdown.
        $('#due-fees-table tbody').on('click', 'td.details-control', function () {
            var tr = $(this).closest('tr');
            var row = dueFeesTable.row(tr);
            var icon = $(this).find('i');

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                icon.removeClass('fa-minus-circle text-danger').addClass('fa-plus-circle');
            } else {
                row.child(row.data().details_html).show();
                tr.addClass('shown');
                icon.removeClass('fa-plus-circle').addClass('fa-minus-circle text-danger');
            }
        });

        // Load the compact summary cards for the current filter.
        function loadSummary() {
            $('#sum-students, #sum-total, #sum-paid, #sum-discount, #sum-due').text('…');
            $.get('{{ route("school.due-fees.summary") }}', {
                class_id: $('#class_id').val(),
                section_id: $('#section_id').val(),
                filter_type: $('#filter_type').val(),
                due_date: $('input[name="due_date"]').val()
            }).done(function(d) {
                $('#sum-students').text(d.students);
                $('#sum-total').text(d.total);
                $('#sum-paid').text(d.paid);
                $('#sum-discount').text(d.discount);
                $('#sum-due').text(d.due);
                $('#sum-paid-pct').text('(' + d.paid_pct + ')');
                $('#sum-discount-pct').text('(' + d.discount_pct + ')');
                $('#sum-due-pct').text('(' + d.due_pct + ')');
            });
        }
        loadSummary();

        // --- Section dropdown AJAX (load sections when class changes) ---
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
            if (classId) {
                $.ajax({
                    url: '{{ url("school/get-sections") }}/' + classId,
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
                        $.each(data, function(key, value) {
                            let currentSectionId = '{{ request("section_id") }}';
                            let isSelected = value.id == currentSectionId ? 'selected' : '';
                            sectionSelect.append(`<option value="${value.id}" ${isSelected}>${value.name}</option>`);
                        });
                    }
                });
            }
        });
        // Trigger on page load to populate sections if a class was already selected
        if ($('#class_id').val()) {
            $('#class_id').trigger('change');
        }

        // Handle form submission to reload table instead of full page refresh
        $('form').submit(function(e) {
            e.preventDefault();
            dueFeesTable.ajax.reload();
            loadSummary();
        });
    });
</script>
@stop
