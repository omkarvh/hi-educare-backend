@extends('adminlte::page')

@section('title', 'Staff Attendance')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'attendance'])

    <div class="d-flex justify-content-end align-items-center mb-3">
        <div class="d-flex align-items-center flex-wrap">
            <div class="btn-group mr-3 shadow-sm att-view-group">
                <a href="{{ route('school.staff-attendance.index', ['view' => 'daily', 'date' => $date]) }}"
                   class="btn btn-sm {{ $view == 'daily' ? 'btn-primary' : 'btn-white' }}">
                    <i class="fas fa-calendar-day mr-1"></i> Daily
                </a>
                <a href="{{ route('school.staff-attendance.index', ['view' => 'monthly', 'month' => $month]) }}"
                   class="btn btn-sm {{ $view == 'monthly' ? 'btn-primary' : 'btn-white' }}">
                    <i class="fas fa-list mr-1"></i> Summary
                </a>
                <a href="{{ route('school.staff-attendance.index', ['view' => 'member', 'month' => $month]) }}"
                   class="btn btn-sm {{ $view == 'member' ? 'btn-primary' : 'btn-white' }}">
                    <i class="fas fa-user mr-1"></i> Member
                </a>
                <a href="{{ route('school.staff-attendance.index', ['view' => 'hourly', 'month' => $month]) }}"
                   class="btn btn-sm {{ $view == 'hourly' ? 'btn-primary' : 'btn-white' }}">
                    <i class="fas fa-clock mr-1"></i> Hour
                </a>
            </div>
            <button type="button" class="btn tpl-btn-primary btn-sm px-3" id="btnMarkAttendance">
                <i class="fas fa-plus mr-1"></i> Mark Attendance
            </button>
        </div>
    </div>

    @include('school.partials._alerts')

    {{-- Filters Card --}}
    <div class="card att-tpl-card shadow-sm">
        <div class="card-header p-2 pointer" data-card-widget="collapse">
            <h3 class="card-title text-sm ml-2 mt-1"><i class="fas fa-search-plus mr-2"></i>Filter Criteria</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool"><i class="fas @if(in_array($view, ['daily', 'member'])) fa-minus @else fa-plus @endif"></i></button>
            </div>
        </div>
        <form method="GET" action="{{ route('school.staff-attendance.index') }}">
            <input type="hidden" name="view" value="{{ $view }}">
            <div class="card-body py-3">
                <div class="row align-items-end">
                    @if($view == 'member')
                    <div class="col-md-3">
                        <label class="small font-weight-bold">Staff Member</label>
                        <select name="staff_id" class="form-control form-control-sm select2" required>
                            <option value="">Select Staff</option>
                            @foreach($staffMembers as $s)
                                <option value="{{ $s->id }}" {{ $staffId == $s->id ? 'selected' : '' }}>{{ $s->user->name }} ({{ $s->staff_id_card }})</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                    <div class="col-md-3">
                        <label class="small font-weight-bold">Department</label>
                        <select name="department" class="form-control form-control-sm select2">
                            <option value="">All Departments</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->name }}" {{ request('department') == $dept->name ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small font-weight-bold">Designation</label>
                        <select name="designation" class="form-control form-control-sm select2">
                            <option value="">All Designations</option>
                            @foreach($designations as $desig)
                                <option value="{{ $desig->name }}" {{ request('designation') == $desig->name ? 'selected' : '' }}>{{ $desig->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @if($view == 'daily')
                    <div class="col-md-3">
                        <label class="small font-weight-bold">Date</label>
                        <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}" required>
                    </div>
                    @else
                    <div class="col-md-2">
                        <label class="small font-weight-bold">Month</label>
                        <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}" required>
                    </div>
                    @endif

                    <div class="col-md-2">
                        <button type="submit" class="btn tpl-btn-primary btn-sm btn-block">
                            <i class="fas fa-search mr-1"></i> Apply
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if($view == 'daily')
        {{-- Daily View Logic --}}
        <form action="{{ route('school.staff-attendance.store') }}" method="POST">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="card att-tpl-card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="card-title text-bold text-sm">Marking: {{ \Carbon\Carbon::parse($date)->format('d M, Y') }}</h3>
                    <div class="card-tools ml-auto">
                        <button type="submit" class="btn tpl-btn-primary btn-sm px-3">
                            <i class="fas fa-save mr-1"></i> Save All
                        </button>
                    </div>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-valign-middle mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 40px;" class="text-center px-2">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="checkAllStaff">
                                        <label class="custom-control-label" for="checkAllStaff"></label>
                                    </div>
                                </th>
                                <th style="width: 25%">Staff Name</th>
                                <th style="width: 20%">Role / Dept</th>
                                <th>Status Marking</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($staffMembers as $staff)
                            @php 
                                $attendance = $attendances->get($staff->id); 
                                $hasPunch = $attendance && ($attendance->punch_in_time || $attendance->is_overridden);
                                $status = $attendance->status ?? '';
                            @endphp
                            <tr class="{{ $hasPunch ? 'bg-punch-active' : '' }}">
                                <td class="text-center px-2">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" name="selected_staff[]" value="{{ $staff->id }}" 
                                               class="custom-control-input staff-checkbox" id="checkStaff{{ $staff->id }}"
                                               {{ $hasPunch ? 'disabled' : 'checked' }}>
                                        <label class="custom-control-label" for="checkStaff{{ $staff->id }}"></label>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-xs bg-info text-white rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 11px;">
                                            {{ strtoupper(substr($staff->user->name ?? 'U', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-weight-600">{{ $staff->user->name ?? 'Unknown' }}</div>
                                            @if($hasPunch)
                                                <span class="badge badge-success text-xs" style="font-size: 9px; padding: 1px 4px;">
                                                    <i class="fas fa-mobile-alt mr-1"></i> Punched
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><small class="text-muted">{{ $staff->designation ?? 'N/A' }}</small></div>
                                    <div><span class="badge badge-light border text-xs">{{ $staff->department ?? 'N/A' }}</span></div>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-toggle d-flex btn-group-sm" data-toggle="buttons">
                                        <label class="btn btn-outline-success border-0 flex-fill {{ $status == 'Present' ? 'active shadow-inset' : '' }} {{ $hasPunch ? 'disabled' : '' }}" title="Present">
                                            <input type="radio" name="attendances[{{ $staff->id }}]" value="Present" {{ $status == 'Present' ? 'checked' : '' }} {{ $hasPunch ? 'disabled' : '' }}> P
                                        </label>
                                        <label class="btn btn-outline-danger border-0 flex-fill {{ $status == 'Absent' ? 'active shadow-inset' : '' }} {{ $hasPunch ? 'disabled' : '' }}" title="Absent">
                                            <input type="radio" name="attendances[{{ $staff->id }}]" value="Absent" {{ $status == 'Absent' ? 'checked' : '' }} {{ $hasPunch ? 'disabled' : '' }}> A
                                        </label>
                                        <label class="btn btn-outline-warning border-0 flex-fill {{ $status == 'Late' ? 'active shadow-inset' : '' }} {{ $hasPunch ? 'disabled' : '' }}" title="Late">
                                            <input type="radio" name="attendances[{{ $staff->id }}]" value="Late" {{ $status == 'Late' ? 'checked' : '' }} {{ $hasPunch ? 'disabled' : '' }}> L
                                        </label>
                                        <label class="btn btn-outline-info border-0 flex-fill {{ $status == 'Half Day' ? 'active shadow-inset' : '' }} {{ $hasPunch ? 'disabled' : '' }}" title="Half Day">
                                            <input type="radio" name="attendances[{{ $staff->id }}]" value="Half Day" {{ $status == 'Half Day' ? 'checked' : '' }} {{ $hasPunch ? 'disabled' : '' }}> HD
                                        </label>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-default btn-xs shadow-xs open-mark-modal" 
                                        data-id="{{ $staff->id }}" 
                                        data-name="{{ $staff->user->name }}"
                                        data-date="{{ $date }}"
                                        data-status="{{ $status }}"
                                        data-overridden="{{ $attendance->is_overridden ?? 0 }}"
                                        data-in="{{ $attendance && $attendance->punch_in_time ? \Carbon\Carbon::parse($attendance->punch_in_time)->format('H:i') : '' }}"
                                        data-out="{{ $attendance && $attendance->punch_out_time ? \Carbon\Carbon::parse($attendance->punch_out_time)->format('H:i') : '' }}"
                                        data-remarks="{{ $attendance->remarks ?? '' }}">
                                        <i class="fas fa-edit text-primary"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-5 text-muted">No staff found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </form>

    @elseif($view == 'member')
        {{-- Member-wise Detail View --}}
        @if($selectedStaff)
            <div class="row">
                {{-- Stats Cards --}}
                @php
                    $statItems = [
                        ['label' => 'Total Working Days', 'value' => $memberStats['working_days'], 'icon' => 'calendar', 'color' => 'dark'],
                        ['label' => 'Days Present', 'value' => $memberStats['present'], 'icon' => 'check-circle', 'color' => 'success'],
                        ['label' => 'Late', 'value' => $memberStats['late'], 'icon' => 'clock', 'color' => 'warning'],
                        ['label' => 'Half Day', 'value' => $memberStats['half_day'], 'icon' => 'adjust', 'color' => 'info'],
                        ['label' => 'Absent', 'value' => $memberStats['absent'], 'icon' => 'times-circle', 'color' => 'danger'],
                        ['label' => 'Holidays', 'value' => $memberStats['holidays'], 'icon' => 'umbrella-beach', 'color' => 'secondary'],
                    ];
                @endphp
                @foreach($statItems as $card)
                <div class="col-lg-2 col-6">
                    <div class="card att-tpl-card mb-3">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-xs text-muted font-weight-bold text-uppercase">{{ $card['label'] }}</span>
                                <i class="fas fa-{{ $card['icon'] }} text-{{ $card['color'] }} small"></i>
                            </div>
                            <h4 class="font-weight-bold text-{{ $card['color'] }} mb-0">{{ $card['value'] }}</h4>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="card att-tpl-card shadow-sm mt-2">
                <div class="card-header py-2">
                    <h3 class="card-title font-weight-600 text-sm">Attendance Log: {{ $selectedStaff->user->name }} - {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="bg-light">
                            <tr class="text-xs">
                                <th>Date</th>
                                <th>Status</th>
                                <th>Clock In</th>
                                <th>Clock Out</th>
                                <th>Location & IP</th>
                                <th>Total Hours</th>
                                <th>Remarks</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @for($i = 1; $i <= $daysInMonth; $i++)
                            @php 
                                $dateObj = \Carbon\Carbon::parse($month . '-' . $i);
                                $dateStr = $dateObj->format('Y-m-d');
                                $record = $attendances->first(function($val) use ($dateStr) {
                                    return $val->attendance_date->format('Y-m-d') === $dateStr;
                                });
                                $dayName = $dateObj->format('l');
                                $duration = '0h 0m';
                                if($record && $record->punch_in_time && $record->punch_out_time) {
                                    $in = \Carbon\Carbon::parse($record->punch_in_time);
                                    $out = \Carbon\Carbon::parse($record->punch_out_time);
                                    $diff = $in->diff($out);
                                    $duration = $diff->format('%hh %im');
                                }
                            @endphp
                            <tr>
                                <td class="py-2">
                                    <div class="font-weight-600">{{ $dateObj->format('d-m-Y') }}</div>
                                    <small class="text-muted">{{ $dayName }}</small>
                                </td>
                                <td class="align-middle">
                                    @if($record)
                                        @php
                                            $statusKey = strtolower($record->status ?? '');
                                            $badgeClass = match($statusKey) {
                                                'present' => 'success',
                                                'absent' => 'danger',
                                                'late' => 'warning',
                                                'half day' => 'info',
                                                default => ($record->punch_in_time ? 'success' : 'secondary')
                                            };
                                            $statusDisplay = $record->status ?: ($record->punch_in_time ? 'Present' : '-');
                                        @endphp
                                        <span class="badge badge-{{ $badgeClass }} px-2">{{ $statusDisplay }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle">{{ $record && $record->punch_in_time ? \Carbon\Carbon::parse($record->punch_in_time)->format('H:i') : '-' }}</td>
                                <td class="align-middle">{{ $record && $record->punch_out_time ? \Carbon\Carbon::parse($record->punch_out_time)->format('H:i') : '-' }}</td>
                                <td class="align-middle">
                                    @if($record)
                                        <div class="text-xs">
                                            @if($record->punch_in_lat)
                                                <div class="mb-1">
                                                    <span class="text-success mr-1"><i class="fas fa-sign-in-alt"></i></span>
                                                    <a href="https://www.google.com/maps?q={{ $record->punch_in_lat }},{{ $record->punch_in_lng }}" target="_blank" title="View Location" class="text-primary mr-1">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                    </a>
                                                    <span class="text-muted">{{ $record->punch_in_ip ?: 'No IP' }}</span>
                                                </div>
                                            @endif
                                            @if($record->punch_out_lat)
                                                <div>
                                                    <span class="text-danger mr-1"><i class="fas fa-sign-out-alt"></i></span>
                                                    <a href="https://www.google.com/maps?q={{ $record->punch_out_lat }},{{ $record->punch_out_lng }}" target="_blank" title="View Location" class="text-primary mr-1">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                    </a>
                                                    <span class="text-muted">{{ $record->punch_out_ip ?: 'No IP' }}</span>
                                                </div>
                                            @endif
                                            @if(!$record->punch_in_lat && !$record->punch_in_ip)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="align-middle font-weight-bold">{{ $duration }}</td>
                                <td class="align-middle"><small class="text-muted">{{ $record->remarks ?? '-' }}</small></td>
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-default btn-xs open-mark-modal"
                                        data-id="{{ $selectedStaff->id }}" data-name="{{ $selectedStaff->user->name }}"
                                        data-date="{{ $dateStr }}" data-status="{{ $record->status ?? '' }}"
                                        data-overridden="{{ $record->is_overridden ?? 0 }}"
                                        data-in="{{ $record && $record->punch_in_time ? \Carbon\Carbon::parse($record->punch_in_time)->format('H:i') : '' }}"
                                        data-out="{{ $record && $record->punch_out_time ? \Carbon\Carbon::parse($record->punch_out_time)->format('H:i') : '' }}"
                                        data-remarks="{{ $record->remarks ?? '' }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                        @endfor
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card att-tpl-card">
                <div class="card-body">
                    <div class="tpl-empty">
                        <div class="tpl-empty-ico"><i class="fas fa-user-clock"></i></div>
                        <div class="tpl-empty-title">Please select a staff member to view detailed attendance.</div>
                    </div>
                </div>
            </div>
        @endif

    @else
        {{-- Summary (Grid) or Hourly View --}}
        <div class="card att-tpl-card shadow-sm mt-3">
            <div class="card-header border-0 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title text-bold">{{ $view == 'hourly' ? 'Attendance by Hour' : 'Monthly Summary' }} - {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}</h3>
                    <div class="legend text-xs">
                        @if($view == 'hourly')
                            <span><i class="fas fa-clock text-muted"></i> Working Hours per Day</span>
                        @else
                            <span class="mr-2"><i class="fas fa-check text-success"></i> Present</span>
                            <span class="mr-2"><i class="fas fa-times text-danger"></i> Absent</span>
                            <span class="mr-2"><i class="fas fa-clock text-warning"></i> Late</span>
                            <span class="mr-2"><i class="fas fa-adjust text-info"></i> Half Day</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered text-center mb-0 text-xs" style="min-width: 1400px;">
                    <thead class="bg-light">
                        <tr>
                            <th rowspan="2" class="align-middle bg-white border-right" style="position: sticky; left: 0; z-index: 10; width: 220px; box-shadow: 2px 0 5px rgba(0,0,0,0.05);">Employee</th>
                            @for($i = 1; $i <= $daysInMonth; $i++)
                                <th class="py-1 border-bottom-0">{{ $i }}</th>
                            @endfor
                            <th rowspan="2" class="align-middle bg-light border-left font-weight-bold" style="width: 80px;">Total</th>
                        </tr>
                        <tr>
                            @for($i = 1; $i <= $daysInMonth; $i++)
                                @php $dayDate = \Carbon\Carbon::parse($month . '-' . $i); $dayName = $dayDate->format('D'); @endphp
                                <th class="py-0 border-top-0 font-weight-normal {{ in_array($dayName, ['Sat', 'Sun']) ? 'bg-warning-light' : '' }}">
                                    <small style="font-size: 9px;">{{ $dayName }}</small>
                                </th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($staffMembers as $staff)
                        <tr>
                            <td class="text-left bg-white border-right py-2 pl-3" style="position: sticky; left: 0; z-index: 10; box-shadow: 2px 0 5px rgba(0,0,0,0.05);">
                                <div class="d-flex align-items-center">
                                    <span class="mr-2 font-weight-600">{{ $staff->user->name }}</span>
                                    <small class="text-muted badge pb-0 pt-0 border">{{ $staff->designation ?? 'N/A' }}</small>
                                </div>
                            </td>
                            @php $presentCount = 0; $totalMinutes = 0; @endphp
                            @for($i = 1; $i <= $daysInMonth; $i++)
                                @php 
                                    $dateStr = \Carbon\Carbon::parse($month . '-' . $i)->format('Y-m-d');
                                    $staffAttendances = $attendances->get($staff->id) ?? collect();
                                    $record = $staffAttendances->first(function($val) use ($dateStr) {
                                        return $val->attendance_date->format('Y-m-d') === $dateStr;
                                    });
                                    $dayName = \Carbon\Carbon::parse($dateStr)->format('D');
                                    $durationMins = 0;
                                    if($record && $record->punch_in_time && $record->punch_out_time) {
                                        $durationMins = \Carbon\Carbon::parse($record->punch_in_time)->diffInMinutes(\Carbon\Carbon::parse($record->punch_out_time));
                                        $totalMinutes += $durationMins;
                                    }
                                @endphp
                                <td class="py-2 {{ in_array($dayName, ['Sun']) ? 'bg-gray-lighter' : '' }} cell-clickable" 
                                    data-staff-id="{{ $staff->id }}"
                                    data-staff-name="{{ $staff->user->name }}"
                                    data-date="{{ $dateStr }}"
                                    data-status="{{ $record->status ?? '' }}"
                                    data-overridden="{{ $record->is_overridden ?? 0 }}"
                                    data-in="{{ $record && $record->punch_in_time ? \Carbon\Carbon::parse($record->punch_in_time)->format('H:i') : '' }}"
                                    data-out="{{ $record && $record->punch_out_time ? \Carbon\Carbon::parse($record->punch_out_time)->format('H:i') : '' }}"
                                    data-remarks="{{ $record->remarks ?? '' }}">
                                    @if($record)
                                        @if($view == 'hourly')
                                            <span class="text-muted small" style="font-size: 85%;">
                                                {{ floor($durationMins/60) }}h {{ $durationMins%60 }}m
                                            </span>
                                        @else
                                            @php $statusKey = strtolower($record->status ?? ''); @endphp
                                            @if($statusKey == 'present' || ($record->punch_in_time && !$statusKey))
                                                @php $presentCount++; @endphp <i class="fas fa-check text-success"></i>
                                            @elseif($statusKey == 'absent')
                                                <i class="fas fa-times text-danger"></i>
                                            @elseif($statusKey == 'late')
                                                <i class="fas fa-clock text-warning"></i>
                                            @elseif($statusKey == 'half day')
                                                @php $presentCount+=0.5; @endphp <i class="fas fa-adjust text-info"></i>
                                            @else
                                                <span class="text-muted" style="opacity: 0.3;">-</span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="text-muted" style="opacity: 0.3;">-</span>
                                    @endif
                                </td>
                            @endfor
                            <td class="bg-light font-weight-bold align-middle border-left">
                                @if($view == 'hourly')
                                    {{ floor($totalMinutes/60) }}h
                                @else
                                    {{ $presentCount }}/{{ $daysInMonth }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Detail Mark Modal (Reused for all views) --}}
    <div class="modal fade" id="markDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <form action="{{ route('school.staff-attendance.update-detail') }}" method="POST">
                @csrf
                <div class="modal-content border-0 shadow-lg" style="border-radius: 8px;">
                    <div class="modal-header border-bottom-0 pb-0">
                        <h6 class="modal-title font-weight-bold text-uppercase text-muted" style="letter-spacing: 1px;">Mark Attendance</h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body pt-2">
                        <input type="hidden" name="staff_id" id="modal_staff_id">
                        <input type="hidden" name="attendance_date" id="modal_date">

                        <div class="bg-light p-3 rounded mb-4 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-muted mb-0">EMPLOYEE</div>
                                <div id="modal_staff_name" class="font-weight-bold text-lg"></div>
                            </div>
                            <div class="text-right">
                                <div class="small text-muted mb-0">DATE</div>
                                <div id="modal_date_display" class="font-weight-bold"></div>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="mb-0 font-weight-bold">Status <span class="text-danger">*</span></label>
                                <div class="custom-control custom-switch custom-control-right">
                                    <input type="checkbox" class="custom-control-input" id="modal_is_overridden" name="is_overridden" value="1">
                                    <label class="custom-control-label text-xs font-weight-normal pt-1" for="modal_is_overridden">Admin Override</label>
                                </div>
                            </div>
                            <div class="d-flex btn-group-toggle w-100" data-toggle="buttons">
                                <label class="btn btn-outline-success flex-fill py-2">
                                    <input type="radio" name="status" value="Present" id="status_p"> Present
                                </label>
                                <label class="btn btn-outline-danger flex-fill py-2">
                                    <input type="radio" name="status" value="Absent" id="status_a"> Absent
                                </label>
                                <label class="btn btn-outline-warning flex-fill py-2">
                                    <input type="radio" name="status" value="Late" id="status_l"> Late
                                </label>
                                <label class="btn btn-outline-info flex-fill py-2">
                                    <input type="radio" name="status" value="Half Day" id="status_hd"> Half Day
                                </label>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="small text-bold">Clock In Time</label>
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-sign-in-alt text-success text-xs"></i></span></div>
                                        <input type="time" name="punch_in_time" id="modal_in" class="form-control border-left-0">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="small text-bold">Clock Out Time</label>
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-sign-out-alt text-danger text-xs"></i></span></div>
                                        <input type="time" name="punch_out_time" id="modal_out" class="form-control border-left-0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-0 mt-3">
                            <label class="small text-bold">Remarks</label>
                            <textarea name="remarks" id="modal_remarks" class="form-control form-control-sm" rows="3" placeholder="Add optional remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0 d-block">
                        <button type="submit" class="btn btn-block tpl-btn-primary py-2 text-bold">
                            SAVE ATTENDANCE
                        </button>
                        <button type="submit" form="clearAttendanceForm" id="btnClearAttendance"
                                class="btn btn-block btn-outline-danger py-2 text-bold mt-2 d-none">
                            <i class="fas fa-undo mr-1"></i> CLEAR / RESET (Mark as not taken)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Separate form used by the "Clear / Reset" button in the modal --}}
    <form action="{{ route('school.staff-attendance.clear') }}" method="POST" id="clearAttendanceForm"
          onsubmit="return confirm('Clear attendance for this day? The day will be marked as not taken and any punch data for it will be removed. This cannot be undone.');">
        @csrf
        <input type="hidden" name="staff_id" id="clear_staff_id">
        <input type="hidden" name="attendance_date" id="clear_date">
    </form>
@stop

@push('css')
<style>
    .bg-gray-lighter { background-color: #fafbfc !important; }
    .bg-warning-light { background-color: #fff9e6 !important; }
    .bg-punch-active { background-color: rgba(40, 167, 69, 0.04) !important; }
    .bg-punch-active i.fas.fa-mobile-alt { color: #28a745; }

    .table-bordered th, .table-bordered td { border: 1px solid var(--tpl-border) !important; }
    .table-hover tbody tr:hover { background-color: var(--tpl-primary-soft); }
    .bg-light { background-color: var(--tpl-bg-soft) !important; border-bottom: 2px solid var(--tpl-border-strong) !important; }

    /* tpl-styled card chrome (kept as AdminLTE .card so collapse widgets keep working) */
    .att-tpl-card {
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        box-shadow: none;
    }
    .att-tpl-card > .card-header {
        background: #fff;
        border-bottom: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius) var(--tpl-radius) 0 0;
    }
    .att-tpl-card > .card-header .card-title { font-weight: 600; color: var(--tpl-text); }

    .btn-white { background: #fff; border: 1px solid var(--tpl-border); color: var(--tpl-text-3); }
    .btn-white:hover { background: var(--tpl-bg-soft); }
    .att-view-group .btn-primary { background: var(--tpl-grad); border: none; color: #fff; }

    .btn-group-toggle .btn { border: 1px solid #e9ecef !important; color: #6c757d; font-weight: 500; font-size: 0.8rem; }
    .btn-group-toggle .btn.active { background-color: #f1f3f5 !important; color: #333 !important; font-weight: bold; border-color: #adb5bd !important; }
    .btn-group-toggle .btn-outline-success.active { background-color: #d4edda !important; border-color: #28a745 !important; color: #155724 !important; }
    .btn-group-toggle .btn-outline-danger.active { background-color: #f8d7da !important; border-color: #dc3545 !important; color: #721c24 !important; }
    .btn-group-toggle .btn-outline-warning.active { background-color: #fff3cd !important; border-color: #ffc107 !important; color: #856404 !important; }
    .btn-group-toggle .btn-outline-info.active { background-color: #d1ecf1 !important; border-color: #17a2b8 !important; color: #0c5460 !important; }

    .cell-clickable { cursor: pointer; transition: background 0.2s; }
    .cell-clickable:hover { background-color: #f1f3f5 !important; }
    
    .shadow-inset { box-shadow: inset 0 2px 4px rgba(0,0,0,0.06); }
    .shadow-xs { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }

    .font-weight-600 { font-weight: 600; }
    .pointer { cursor: pointer; }
    .select2-container--bootstrap4 .select2-selection--single { height: calc(1.8125rem + 2px) !important; font-size: 0.8rem; }

    .card-title { font-family: 'Inter', sans-serif; letter-spacing: -0.2px; }
</style>
@endpush

@push('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-moment.min.js') }}"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({ theme: 'bootstrap4', width: '100%' });

        // Select All Checkbox logic (skips disabled ones)
        $('#checkAllStaff').on('change', function() {
            $('.staff-checkbox:not(:disabled)').prop('checked', $(this).prop('checked'));
        });

        const markAttendance = function(data) {
            $('#modal_staff_id').val(data.id || data.staffId || '');
            $('#modal_staff_name').text(data.name || data.staffName || '');
            $('#modal_date').val(data.date);
            $('#modal_date_display').text(moment(data.date).format('DD MMM, YYYY'));
            $('#modal_in').val(data.in || '');
            $('#modal_out').val(data.out || '');
            $('#modal_remarks').val(data.remarks || '');
            
            $('#modal_is_overridden').prop('checked', parseInt(data.overridden) === 1);

            // Wire up the Clear/Reset form and only show the button when a record exists
            $('#clear_staff_id').val(data.id || data.staffId || '');
            $('#clear_date').val(data.date);
            const hasRecord = !!(data.status || data.in || data.out);
            $('#btnClearAttendance').toggleClass('d-none', !hasRecord);

            $('input[name="status"]').parent().removeClass('active');
            if (data.status === 'Present') { $('#status_p').trigger('click').parent().addClass('active'); }
            else if (data.status === 'Absent') { $('#status_a').trigger('click').parent().addClass('active'); }
            else if (data.status === 'Late') { $('#status_l').trigger('click').parent().addClass('active'); }
            else if (data.status === 'Half Day') { $('#status_hd').trigger('click').parent().addClass('active'); }

            $('#markDetailModal').modal('show');
        };

        $('.open-mark-modal, .cell-clickable').on('click', function() {
            const d = $(this).data();
            markAttendance({
                id: d.id || d.staffId,
                name: d.name || d.staffName,
                date: d.date,
                status: d.status,
                overridden: d.overridden,
                in: d.in,
                out: d.out,
                remarks: d.remarks
            });
        });

        $('#btnMarkAttendance').on('click', function() {
            const firstStaff = @json($staffMembers->first());
            if(firstStaff) {
                markAttendance({
                    id: firstStaff.id,
                    name: firstStaff.user.name,
                    date: moment().format('YYYY-MM-DD'),
                    status: '', overridden: 0, in: '', out: '', remarks: ''
                });
            }
        });
    });
</script>
@endpush