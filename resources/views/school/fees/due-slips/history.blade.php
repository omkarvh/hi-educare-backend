@extends('adminlte::page')
@section('title', 'Due Slip History')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'due-slip-history'])
@include('school.partials._alerts')

{{-- Filters --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <div class="row">
            <div class="col-md-3 col-6 form-group">
                <label for="filter_sel_month">Month</label>
                <select id="filter_sel_month" class="form-control">
                    <option value="">-- All --</option>
                    @foreach(['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June','07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'] as $num => $name)
                    <option value="{{ $num }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group">
                <label for="filter_sel_year">Year</label>
                <select id="filter_sel_year" class="form-control">
                    <option value="">-- All --</option>
                    @for($y = now()->year; $y >= now()->year - 5; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="filter_class">@term('class')</label>
                <select name="filter_class" id="filter_class" class="form-control">
                    <option value="">-- All @terms('class') --</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="filter_section">@term('section')</label>
                <select name="filter_section" id="filter_section" class="form-control">
                    <option value="">-- All @terms('section') --</option>
                </select>
            </div>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <button type="button" class="btn tpl-btn-primary" id="btn-filter">
                <i class="fas fa-search mr-1"></i> Filter
            </button>
            <button type="button" class="btn tpl-btn-ghost" id="btn-reset">
                <i class="fas fa-undo mr-1"></i> Reset
            </button>
        </div>
    </div>
</div>

{{-- Results --}}
<table id="history-table" class="table tpl-table w-100">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Slip Code</th>
            <th>Student</th>
            <th>Admission No</th>
            <th>@term('class') & @term('section')</th>
            <th>Month</th>
            <th class="text-right">Previous Due</th>
            <th class="text-right">Current Due</th>
            <th class="text-right">Total Due</th>
            <th>Generated On</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        let historyTable = tplDataTable('#history-table', {
            tplTitle: '<i class="fas fa-history"></i> Generated Due Slips',
            tplView: { key: 'school-due-slip-history' },
            ajax: {
                url: '{{ route("school.due-slips.history-data") }}',
                data: function(d) {
                    var fm = $('#filter_sel_month').val();
                    var fy = $('#filter_sel_year').val();
                    d.month = (fm && fy) ? fy + '-' + fm : '';
                    d.class_id = $('#filter_class').val();
                    d.section_id = $('#filter_section').val();
                }
            },
            columns: [
                { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
                { data: 'slip_code' },
                { data: 'student_name' },
                { data: 'admission_no' },
                { data: 'class_section' },
                { data: 'month' },
                { data: 'previous_due', className: 'text-right text-nowrap' },
                { data: 'current_month_total', className: 'text-right text-nowrap' },
                { data: 'total_balance_due', className: 'text-right text-nowrap font-weight-bold' },
                { data: 'generated_on', className: 'text-nowrap' }
            ],
            order: [[9, 'desc']],
            language: { searchPlaceholder: 'Search due slips…' }
        });

        // Filter button
        $('#btn-filter').click(function() {
            historyTable.ajax.reload();
        });

        // Reset button
        $('#btn-reset').click(function() {
            $('#filter_sel_month').val('');
            $('#filter_sel_year').val('');
            $('#filter_class').val('');
            $('#filter_section').html('<option value="">-- All @terms('section') --</option>');
            historyTable.ajax.reload();
        });

        // Dynamic section loading
        $('#filter_class').change(function() {
            let classId = $(this).val();
            let sectionSelect = $('#filter_section');
            sectionSelect.html('<option value="">-- All @terms('section') --</option>');

            if (classId) {
                $.getJSON('/school/get-sections/' + classId, function(data) {
                    $.each(data, function(index, section) {
                        sectionSelect.append('<option value="' + section.id + '">' + section.name + '</option>');
                    });
                });
            }
        });
    });
</script>
@stop
