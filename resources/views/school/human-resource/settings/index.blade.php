@extends('adminlte::page')
@section('title', 'HR / Payroll Settings')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'settings'])
    @include('school.partials._alerts')

    <form action="{{ route('school.hr-settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
            {{-- Left Column: Settings Form --}}
            <div class="col-md-7">
                <div class="tpl-card">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-calendar-week"></i> Weekly Off Configuration</div>
                    </div>
                    <div class="tpl-card-body tpl-form">

                        {{-- Regular Weekly Offs --}}
                        <div class="form-group">
                            <label class="font-weight-bold">Weekly Off Days</label>
                            <p class="text-muted small mb-2">Select which days of the week are off for staff. Sunday is selected by default.</p>
                            <div class="d-flex flex-wrap">
                                @php
                                    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                                    $currentOffs = $school->weekly_off_days ?? ['Sunday'];
                                @endphp
                                @foreach($days as $day)
                                    <div class="custom-control custom-checkbox mr-4 mb-2">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="day_{{ $day }}" name="weekly_off_days[]" value="{{ $day }}"
                                               {{ in_array($day, $currentOffs) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="day_{{ $day }}">{{ $day }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <hr>

                        {{-- Saturday Pattern --}}
                        <div class="form-group">
                            <label class="font-weight-bold">Saturday Pattern</label>
                            <p class="text-muted small mb-2">Indian schools often have specific Saturday-off patterns. Choose the one that applies.</p>
                            @php $satPattern = $school->saturday_pattern ?? 'none'; @endphp
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="custom-control custom-radio mb-3">
                                        <input type="radio" class="custom-control-input" id="sat_none" 
                                               name="saturday_pattern" value="none" {{ $satPattern == 'none' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="sat_none">
                                            <strong>No Saturdays Off</strong>
                                            <br><small class="text-muted">All Saturdays are working days</small>
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio mb-3">
                                        <input type="radio" class="custom-control-input" id="sat_all" 
                                               name="saturday_pattern" value="all" {{ $satPattern == 'all' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="sat_all">
                                            <strong>Every Saturday Off</strong>
                                            <br><small class="text-muted">All Saturdays are holidays</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="custom-control custom-radio mb-3">
                                        <input type="radio" class="custom-control-input" id="sat_1st_3rd" 
                                               name="saturday_pattern" value="1st_3rd" {{ $satPattern == '1st_3rd' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="sat_1st_3rd">
                                            <strong>1st & 3rd Saturday Off</strong>
                                            <br><small class="text-muted">2nd & 4th Saturdays are working</small>
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio mb-3">
                                        <input type="radio" class="custom-control-input" id="sat_2nd_4th"
                                               name="saturday_pattern" value="2nd_4th" {{ $satPattern == '2nd_4th' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="sat_2nd_4th">
                                            <strong>2nd & 4th Saturday Off</strong>
                                            <br><small class="text-muted">1st & 3rd Saturdays are working</small>
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio mb-3">
                                        <input type="radio" class="custom-control-input" id="sat_last"
                                               name="saturday_pattern" value="last" {{ $satPattern == 'last' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="sat_last">
                                            <strong>Last Saturday Off</strong>
                                            <br><small class="text-muted">Only the last Saturday of each month is off</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <button type="submit" class="btn tpl-btn-primary">
                            <i class="fas fa-save mr-1"></i> Save Settings
                        </button>
                    </div>
                </div>
            </div>

            {{-- Right Column: Live Preview --}}
            <div class="col-md-5">
                <div class="tpl-card mb-3">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-calculator"></i> Working Days Preview — {{ now()->format('F Y') }}</div>
                    </div>
                    <div class="tpl-card-body">
                        <table class="table table-sm tpl-table mb-0">
                            <tr>
                                <th>Calendar Days</th>
                                <td class="text-center font-weight-bold">{{ $preview['total_days_in_month'] }}</td>
                            </tr>
                            <tr>
                                <th>Weekly Offs (incl. Saturdays)</th>
                                <td class="text-center text-danger font-weight-bold">- {{ $preview['weekly_offs'] }}</td>
                            </tr>
                            <tr>
                                <th>Holidays (Staff-applicable)</th>
                                <td class="text-center text-danger font-weight-bold">- {{ $preview['holidays'] }}</td>
                            </tr>
                            <tr class="text-white" style="background: var(--tpl-grad);">
                                <th>Actual Working Days</th>
                                <td class="text-center font-weight-bold h5 mb-0">{{ $preview['working_days'] }}</td>
                            </tr>
                        </table>

                        @if(count($preview['holiday_dates']) > 0)
                            <div class="mt-3">
                                <label class="text-muted small font-weight-bold">Staff Holidays This Month:</label>
                                <div>
                                    @foreach($preview['holiday_dates'] as $date)
                                        <span class="tpl-chip is-red mr-1 mb-1">{{ \Carbon\Carbon::parse($date)->format('d M (D)') }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if(count($preview['weekly_off_dates']) > 0)
                            <div class="mt-3">
                                <label class="text-muted small font-weight-bold">Weekly Off Dates:</label>
                                <div>
                                    @foreach($preview['weekly_off_dates'] as $date)
                                        <span class="tpl-chip is-muted mr-1 mb-1">{{ \Carbon\Carbon::parse($date)->format('d M (D)') }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Info Card --}}
                <div class="tpl-card">
                    <div class="tpl-card-body">
                        <div class="tpl-aside-title"><i class="fas fa-info-circle"></i> How it works</div>
                        <ul class="tpl-tips">
                            <li>Weekly offs and Saturday patterns are used to calculate <strong>actual working days</strong> for payroll.</li>
                            <li>Payroll divides salary by working days (not calendar days), so staff aren't penalized for holidays.</li>
                            <li>Holidays set as <strong>"Students Only"</strong> in Events page won't affect staff payroll.</li>
                            <li>Only holidays marked as <strong>"All"</strong> or <strong>"Staff Only"</strong> reduce staff working days.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop
