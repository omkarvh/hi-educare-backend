@extends('adminlte::page')
@section('title', 'Generate Due Slip')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'due-slips'])

{{-- Month Selector --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-calendar-alt"></i> Select Month</h5>
    </div>
    <form method="GET" action="{{ route('school.due-slips.index') }}" id="dueSlipForm">
        <input type="hidden" name="month" id="month_combined">
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-4 col-6 form-group">
                    <label for="sel_month">Month</label>
                    <select id="sel_month" class="form-control" required>
                        <option value="">-- Select Month --</option>
                        @foreach(['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June','07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'] as $num => $name)
                        <option value="{{ $num }}" {{ $selectedMonth && $selectedMonth->format('m') == $num ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-6 form-group">
                    <label for="sel_year">Year</label>
                    <select id="sel_year" class="form-control" required>
                        <option value="">-- Select Year --</option>
                        @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ $selectedMonth && $selectedMonth->format('Y') == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-search mr-1"></i> Generate
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@if($classSections && $classSections->isNotEmpty())
{{-- Results --}}
<table id="due-slips-table" class="table tpl-table w-100">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Month</th>
            <th>@term('class') & @term('section')</th>
            <th>Students</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($classSections as $index => $cs)
        <tr>
            <td class="tpl-td-num">{{ $index + 1 }}</td>
            <td class="text-nowrap">{{ $selectedMonth->format('F Y') }}</td>
            <td><span class="acc-name">{{ $cs->class_name }}</span> - {{ $cs->section_name }}</td>
            <td><span class="tpl-chip is-blue">{{ $cs->student_count }}</span></td>
            <td class="text-right">
                <div class="ds-actions">
                    <a href="{{ route('school.due-slips.download', ['class_id' => $cs->class_id, 'section_id' => $cs->section_id, 'month' => $selectedMonth->format('Y-m')]) }}"
                        class="btn tpl-btn-ghost ds-act-btn">
                        <i class="fas fa-file-pdf ds-pdf-ico mr-1"></i> Download PDF
                    </a>
                    <form action="{{ route('school.due-slips.send') }}" method="POST" class="d-inline m-0">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $cs->class_id }}">
                        <input type="hidden" name="section_id" value="{{ $cs->section_id }}">
                        <input type="hidden" name="month" value="{{ $selectedMonth->format('Y-m') }}">
                        <button type="submit" class="btn tpl-btn-primary ds-act-btn"
                            onclick="return confirm('Send due slip notifications to all parents in {{ $cs->class_name }} - {{ $cs->section_name }}?')">
                            <i class="fas fa-paper-plane mr-1"></i> Send to Parents
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@elseif($selectedMonth)
<div class="tpl-banner">
    <i class="fas fa-info-circle"></i> No active students found for {{ $selectedMonth->format('F Y') }}.
</div>
@endif
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }
    .ds-actions { display: inline-flex; flex-direction: column; align-items: stretch; gap: 6px; }
    .ds-act-btn { padding: 6px 12px; font-size: 13px; white-space: nowrap; }
    .ds-actions .btn { width: 100%; }
    .ds-pdf-ico { color: #dc2626; }
    .tpl-btn-ghost:hover .ds-pdf-ico { color: #dc2626; }
</style>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
<script>
    $(document).ready(function() {
        var flashSuccess = "{!! session('success') !!}";
        var flashError = "{!! session('error') !!}";
        var flashInfo = "{!! session('info') !!}";

        if (flashSuccess) toastr.success(flashSuccess);
        if (flashError) toastr.error(flashError);
        if (flashInfo) toastr.info(flashInfo);

        // Init DataTable on results
        if ($('#due-slips-table').length) {
            tplDataTable('#due-slips-table', {
                tplTitle: '<i class="fas fa-file-invoice"></i> Due Slips for {{ $selectedMonth ? $selectedMonth->format('F Y') : '' }}',
                tplView: { key: 'school-generate-due-slips' },
                columnDefs: [
                    { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                    { targets: -1, orderable: false, searchable: false }
                ],
                order: [],
                language: { searchPlaceholder: 'Search…' }
            });
        }

        // Combine Month + Year selects into hidden input
        $('#dueSlipForm').on('submit', function(e) {
            var m = $('#sel_month').val();
            var y = $('#sel_year').val();
            if (!m || !y) {
                e.preventDefault();
                alert('Please select both Month and Year.');
                return false;
            }
            $('#month_combined').val(y + '-' + m);
        });
    });
</script>
@stop
