@extends('adminlte::page')

@section('title', 'Record — ' . $meeting->title)

@section('content_header')@stop

@php
    $attBadge = ['pending'=>'secondary','present'=>'success','absent'=>'danger','rescheduled'=>'warning'];
@endphp

@section('css')
<style>
    .rec-remark { background:#f8fafc; border-top:1px dashed #e2e8f0; }
    .rec-remark textarea { font-size:0.85rem; }
    .rec-toggle { cursor:pointer; font-size:0.78rem; color:#0284c7; }
    .rec-toggle:hover { text-decoration:underline; }
    .rec-has-remark { color:#059669; font-weight:600; }
</style>
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible mt-3"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mt-3 mb-2">
    <div>
        <h3 class="mb-1" style="font-weight:700;color:#0f172a;">{{ $meeting->title }}</h3>
        <div class="text-muted" style="font-size:0.88rem;">
            <i class="far fa-calendar mr-1"></i>{{ $meeting->meeting_date?->format('l, d M Y') }}
            · {{ $meeting->scope === 'school' ? 'Whole school' : (($meeting->schoolClass->name ?? '—') . ($meeting->section ? ' / '.$meeting->section->name : '')) }}
        </div>
    </div>
    <a href="{{ route('school.ptm.record.index') }}" class="btn btn-sm btn-default"><i class="fas fa-arrow-left mr-1"></i> Back</a>
</div>

<div class="alert alert-light border py-2" style="font-size:0.82rem;">
    @if($canAttendance && $canRemark)
        <i class="fas fa-info-circle text-muted mr-1"></i> Mark parent attendance and add per-student remarks, then <strong>Save all</strong>.
    @elseif($canAttendance)
        <i class="fas fa-info-circle text-muted mr-1"></i> Mark parent attendance, then <strong>Save all</strong>.
    @else
        <i class="fas fa-info-circle text-muted mr-1"></i> Add per-student remarks, then <strong>Save all</strong>.
    @endif
</div>

<form action="{{ route('school.ptm.record.save', $meeting) }}" method="POST">
    @csrf
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">
                        <tr>
                            <th class="pl-3">Student</th>
                            <th>Adm/Roll</th>
                            @if($canAttendance)<th style="width:150px;">Attendance</th>@endif
                            @if($canRemark)<th>Remarks</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invitations as $inv)
                            @php
                                $rem = $inv->remark;
                                $ownRemark = !$rem || !$staffId || (int) $rem->staff_id === (int) $staffId;
                            @endphp
                            <tr>
                                <td class="pl-3" style="font-weight:600;color:#0f172a;">{{ trim(($inv->student->first_name ?? '').' '.($inv->student->last_name ?? '')) ?: '—' }}</td>
                                <td style="font-size:0.8rem;">{{ $inv->student->admission_no ?? '—' }} / {{ $inv->student->roll_no ?? '—' }}</td>
                                @if($canAttendance)
                                    <td>
                                        <select name="rows[{{ $inv->id }}][attendance_status]" class="form-control form-control-sm">
                                            @foreach(['pending'=>'Pending','present'=>'Present','absent'=>'Absent','rescheduled'=>'Rescheduled'] as $k=>$label)
                                                <option value="{{ $k }}" @selected($inv->attendance_status===$k)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endif
                                @if($canRemark)
                                    <td>
                                        <span class="rec-toggle {{ $rem ? 'rec-has-remark' : '' }}" data-toggle="collapse" data-target="#rem-{{ $inv->id }}">
                                            <i class="fas fa-comment-dots mr-1"></i>{{ $rem ? 'Edit remark' : 'Add remark' }}
                                            @if($rem && $rem->overall_rating) · {{ $rem->overall_rating }}/5 @endif
                                            @unless($ownRemark) <span class="text-muted">(by another teacher)</span> @endunless
                                        </span>
                                    </td>
                                @endif
                            </tr>
                            @if($canRemark)
                                <tr class="rec-remark collapse" id="rem-{{ $inv->id }}">
                                    <td colspan="{{ $canAttendance ? 4 : 3 }}" class="px-3 py-3">
                                        @if($ownRemark)
                                            <div class="row">
                                                <div class="col-md-4 form-group mb-2">
                                                    <label class="small text-muted mb-1">Performance</label>
                                                    <textarea name="rows[{{ $inv->id }}][performance_remark]" rows="2" class="form-control">{{ $rem->performance_remark ?? '' }}</textarea>
                                                </div>
                                                <div class="col-md-4 form-group mb-2">
                                                    <label class="small text-muted mb-1">Attendance / Punctuality</label>
                                                    <textarea name="rows[{{ $inv->id }}][attendance_remark]" rows="2" class="form-control">{{ $rem->attendance_remark ?? '' }}</textarea>
                                                </div>
                                                <div class="col-md-4 form-group mb-2">
                                                    <label class="small text-muted mb-1">Behaviour</label>
                                                    <textarea name="rows[{{ $inv->id }}][behaviour_remark]" rows="2" class="form-control">{{ $rem->behaviour_remark ?? '' }}</textarea>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-3 form-group mb-0">
                                                    <label class="small text-muted mb-1">Overall rating</label>
                                                    <select name="rows[{{ $inv->id }}][overall_rating]" class="form-control form-control-sm">
                                                        <option value="">—</option>
                                                        @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected(($rem->overall_rating ?? null)==$i)>{{ $i }} / 5</option>@endfor
                                                    </select>
                                                </div>
                                                <div class="col-md-9 d-flex align-items-end mb-1">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox" class="custom-control-input" id="vis-{{ $inv->id }}" name="rows[{{ $inv->id }}][visible_to_parent]" value="1" @checked(!$rem || $rem->visible_to_parent)>
                                                        <label class="custom-control-label" for="vis-{{ $inv->id }}">Visible to parent in portal</label>
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="text-muted" style="font-size:0.85rem;">
                                                <i class="fas fa-lock mr-1"></i> This remark was written by another teacher and can't be edited here.
                                                @if($rem->performance_remark)<div class="mt-1"><strong>Performance:</strong> {{ $rem->performance_remark }}</div>@endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">
                                <i class="fas fa-user-friends fa-2x d-block mb-2" style="opacity:.25;"></i>
                                No students on this roster within your allotment.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($invitations->isNotEmpty())
            <div class="card-footer bg-white text-right">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save all</button>
            </div>
        @endif
    </div>
</form>
@stop
