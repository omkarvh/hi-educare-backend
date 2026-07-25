@extends('adminlte::page')
@section('title', 'Payroll')
@section('content_header')@stop
@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'payroll'])
    @include('school.partials._alerts')

    <div class="row">
        <div class="col-lg-4 order-lg-2">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-bolt"></i> Generate New Payroll</div>
                </div>
                <form action="{{ route('school.payroll.generate') }}" method="POST">
                    @csrf
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label for="month">Month</label>
                            <select name="month" class="form-control" required>
                                @foreach (['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] as $month)
                                    <option value="{{ $month }}">{{ $month }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="year">Year</label>
                            <input type="number" name="year" class="form-control" value="{{ date('Y') }}" required>
                        </div>

                        {{-- Working-day breakdown, so a holiday filed as an "Event"
                             is caught before payslips are generated. --}}
                        <div id="wd_preview" class="mt-3" style="display:none;">
                            <div class="p-3" style="background:#f6f7fb;border:1px solid #e3e6ef;border-radius:.5rem;">
                                <div class="font-weight-bold mb-2" style="font-size:.85rem;">
                                    <i class="fas fa-calendar-check mr-1"></i> Working Days
                                </div>
                                <div id="wd_numbers" style="font-size:.82rem;"></div>
                                <div id="wd_holidays" class="mt-2" style="font-size:.78rem;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <button type="submit" id="wd_generate_btn" class="btn tpl-btn-primary"><i class="fas fa-bolt mr-1"></i> Generate Payroll</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-8 order-lg-1">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-file-invoice-dollar"></i> Generated Payroll List</div>
                </div>
                <div class="tpl-card-body">
                    @if($payrolls->isEmpty())
                        <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-file-invoice-dollar"></i></div>
                <div class="tpl-empty-title">No payrolls have been generated yet.</div>
                        </div>
                    @else
                    <table class="table tpl-table tpl-table-stack" style="width:100%">
                        <thead>
                            <tr>
                                <th class="tpl-td-num">#</th>
                                <th>Month &amp; Year</th>
                                <th>Status</th>
                                <th>Generated On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($payrolls as $payroll)
                            <tr>
                                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                                <td class="tpl-cell-primary" data-th="Month &amp; Year">{{ $payroll->month }} {{ $payroll->year }}</td>
                                <td data-th="Status">
                                    <span class="tpl-chip {{ $payroll->status === 'paid' ? 'is-green' : ($payroll->status === 'processed' ? 'is-blue' : 'is-amber') }}">{{ ucfirst($payroll->status) }}</span>
                                </td>
                                <td data-th="Generated On">{{ $payroll->created_at->format('d M, Y') }}</td>
                                <td class="tpl-cell-actions"><a href="{{ route('school.payroll.show', $payroll) }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-eye mr-1"></i> View</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
$(function () {
    var $month = $('select[name="month"]'),
        $year  = $('input[name="year"]'),
        $btn   = $('#wd_generate_btn');

    // Default to the month just finished — the one usually being paid.
    $month.val('{{ now()->subMonthNoOverflow()->format("F") }}');
    $year.val('{{ now()->subMonthNoOverflow()->year }}');

    function loadPreview() {
        var month = $month.val(), year = $year.val();
        if (!month || !year) return;

        $.get('{{ route("school.payroll.preview") }}', { month: month, year: year })
            .done(function (d) {
                $('#wd_numbers').html(
                    d.total_days + ' days in month &minus; ' + d.weekly_offs + ' weekly off' +
                    (d.weekly_offs === 1 ? '' : 's') + ' &minus; ' + d.holidays + ' holiday' +
                    (d.holidays === 1 ? '' : 's') +
                    ' = <strong>' + d.working_days + ' working days</strong>'
                );

                if (d.holiday_list.length) {
                    var rows = d.holiday_list.map(function (h) {
                        return '<div class="text-muted">&bull; ' + $('<i>').text(h.title).html() +
                               ' <span class="float-right">' + h.dates + '</span></div>';
                    }).join('');
                    $('#wd_holidays').html(rows);
                } else {
                    $('#wd_holidays').html(
                        '<div class="text-muted"><i class="fas fa-info-circle mr-1"></i>' +
                        'No staff holidays this month. If you expected one, check it was ' +
                        'added as a <strong>Holiday</strong> and not an <strong>Event</strong>.</div>'
                    );
                }

                $btn.prop('disabled', d.already_generated)
                    .attr('title', d.already_generated ? 'Payroll for this month already exists' : '');

                $('#wd_preview').show();
            })
            .fail(function () { $('#wd_preview').hide(); });
    }

    $month.on('change', loadPreview);
    $year.on('change', loadPreview);
    loadPreview();
});
</script>
@stop
