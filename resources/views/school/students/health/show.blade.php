@extends('adminlte::page')

@section('title', 'Student Health Dashboard - ' . $student->full_name)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-stethoscope mr-1" style="color: var(--tpl-red);"></i> Health Dashboard</h3>
        <small class="text-muted">{{ $student->full_name }} — medical profile, checkups &amp; vaccinations</small>
    </div>
    <ol class="breadcrumb bg-transparent p-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('school.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('school.student-health.index') }}">Health Records</a></li>
        <li class="breadcrumb-item active">{{ $student->first_name }}</li>
    </ol>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    {{-- ── Left: profile + emergency ── --}}
    <div class="col-lg-3 col-md-4 mb-3">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body hd-profile">
                <img class="hd-avatar" src="{{ $student->photo_url }}" alt="Student photo">
                <div class="hd-name">{{ $student->full_name }}</div>
                <div class="hd-sub">{{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} - {{ $student->currentSession?->section?->name ?? 'N/A' }}</div>

                <ul class="hd-info">
                    <li><span>Admission No</span><b>{{ $student->admission_no }}</b></li>
                    <li><span>Roll No</span><b>{{ $student->roll_no }}</b></li>
                    <li><span>Gender</span><b>{{ ucfirst($student->gender) }}</b></li>
                    <li>
                        <span>Blood Group</span>
                        @if($student->blood_group)
                            <span class="tpl-chip is-red">{{ $student->blood_group }}</span>
                        @else
                            <span class="tpl-chip is-muted">Not set</span>
                        @endif
                    </li>
                </ul>

                <a href="{{ route('school.students.show', $student->id) }}" class="btn tpl-btn-ghost btn-block">
                    <i class="fas fa-id-card mr-1"></i> View Full Academic Profile
                </a>
            </div>
        </div>

        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-ambulance" style="color: var(--tpl-amber);"></i> Emergency Contact</h5>
            </div>
            <div class="tpl-card-body hd-emerg">
                <strong><i class="fas fa-user text-muted mr-1"></i> {{ $student->guardian_name ?? 'N/A' }}</strong>
                <span class="hd-sub">({{ ucfirst($student->guardian_relation ?? 'Guardian') }})</span>
                <p class="text-muted mt-1 mb-0"><i class="fas fa-phone mr-1"></i> {{ $student->guardian_phone ?? 'N/A' }}</p>
                <hr class="my-3">
                <strong><i class="fas fa-user-md text-muted mr-1"></i> Family Doctor</strong>
                <p class="text-muted mt-1 mb-0">
                    {{ optional($student->healthProfile)->family_doctor_name ?? 'Not specified' }}
                    @if(optional($student->healthProfile)->family_doctor_phone)
                        <br><i class="fas fa-phone mr-1"></i> {{ $student->healthProfile->family_doctor_phone }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- ── Right: tabs ── --}}
    <div class="col-lg-9 col-md-8 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <ul class="nav nav-pills hd-tabs">
                    <li class="nav-item"><a class="nav-link active" href="#overview" data-toggle="tab"><i class="fas fa-file-medical-alt mr-1"></i> Health Overview</a></li>
                    <li class="nav-item"><a class="nav-link" href="#checkups" data-toggle="tab"><i class="fas fa-heartbeat mr-1"></i> Regular Checkups</a></li>
                    <li class="nav-item"><a class="nav-link" href="#vaccinations" data-toggle="tab"><i class="fas fa-syringe mr-1"></i> Vaccinations</a></li>
                </ul>
            </div>
            <div class="tpl-card-body">
                <div class="tab-content tpl-form">
                    {{-- OVERVIEW --}}
                    <div class="active tab-pane" id="overview">
                        <form action="{{ route('school.students.health.profile.update', $student->id) }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="blood_group">Blood Group</label>
                                        <select class="form-control" name="blood_group" id="blood_group">
                                            <option value="">Select Blood Group</option>
                                            @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                                <option value="{{ $bg }}" {{ $student->blood_group == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="allergies">Known Allergies <small class="text-muted">(Food, Medicine, Environmental)</small></label>
                                        <textarea class="form-control" name="allergies" id="allergies" rows="3" placeholder="E.g., Peanuts, Penicillin, Dust">{{ optional($student->healthProfile)->allergies }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="chronic_conditions">Chronic Conditions</label>
                                        <textarea class="form-control" name="chronic_conditions" id="chronic_conditions" rows="3" placeholder="E.g., Asthma, Diabetes">{{ optional($student->healthProfile)->chronic_conditions }}</textarea>
                                    </div>
                                    <div class="form-group mb-md-0">
                                        <label for="special_needs">Special/Physical Needs</label>
                                        <textarea class="form-control" name="special_needs" id="special_needs" rows="3" placeholder="E.g., Needs wheelchair access">{{ optional($student->healthProfile)->special_needs }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="regular_medications">Regular Medications</label>
                                        <textarea class="form-control" name="regular_medications" id="regular_medications" rows="3" placeholder="List any daily medications">{{ optional($student->healthProfile)->regular_medications }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="emergency_instructions">Emergency Medical Instructions</label>
                                        <textarea class="form-control" name="emergency_instructions" id="emergency_instructions" rows="3" placeholder="What to do in case of an emergency episode">{{ optional($student->healthProfile)->emergency_instructions }}</textarea>
                                    </div>
                                    <div class="hd-subhead">Family Doctor / Clinic Details</div>
                                    <div class="form-group">
                                        <label for="family_doctor_name">Doctor/Clinic Name</label>
                                        <input type="text" class="form-control" name="family_doctor_name" id="family_doctor_name" value="{{ optional($student->healthProfile)->family_doctor_name }}">
                                    </div>
                                    <div class="form-group mb-0">
                                        <label for="family_doctor_phone">Contact Number</label>
                                        <input type="text" class="form-control" name="family_doctor_phone" id="family_doctor_phone" value="{{ optional($student->healthProfile)->family_doctor_phone }}">
                                    </div>
                                </div>
                            </div>
                            @can('student.health.manage')
                            <div class="mt-4 pt-3" style="border-top: 1px solid var(--tpl-divider);">
                                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Health Profile</button>
                            </div>
                            @endcan
                        </form>
                    </div>

                    {{-- CHECKUPS --}}
                    <div class="tab-pane" id="checkups">
                        @can('student.health.manage')
                        <div class="mb-3 text-right">
                            <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addCheckupModal">
                                <i class="fas fa-plus mr-1"></i> Add New Checkup
                            </button>
                        </div>
                        @endcan

                        <div class="table-responsive">
                            <table class="table tpl-table tpl-table-stack">
                                <thead>
                                    <tr>
                                        <th class="tpl-td-num tpl-hide-sm">#</th>
                                        <th>Date</th>
                                        <th>Height (cm)</th>
                                        <th>Weight (kg)</th>
                                        <th>BMI</th>
                                        <th>Vision (L/R)</th>
                                        <th>Dental</th>
                                        <th>Comments</th>
                                        <th>Examined By</th>
                                        @can('student.health.manage')
                                        <th class="text-right">Action</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($student->healthCheckups as $checkup)
                                        <tr>
                                            <td class="tpl-td-num tpl-hide-sm">{{ $loop->iteration }}</td>
                                            <td class="tpl-cell-primary">{{ $checkup->checkup_date->format('d M, Y') }}</td>
                                            <td data-th="Height (cm)">{{ $checkup->height ?? '-' }}</td>
                                            <td data-th="Weight (kg)">{{ $checkup->weight ?? '-' }}</td>
                                            <td data-th="BMI">
                                                @if($checkup->bmi)
                                                    @if($checkup->bmi < 18.5)
                                                        <span class="tpl-chip is-amber" title="Underweight">{{ $checkup->bmi }}</span>
                                                    @elseif($checkup->bmi >= 18.5 && $checkup->bmi <= 24.9)
                                                        <span class="tpl-chip is-green" title="Normal">{{ $checkup->bmi }}</span>
                                                    @elseif($checkup->bmi >= 25 && $checkup->bmi <= 29.9)
                                                        <span class="tpl-chip is-amber" title="Overweight">{{ $checkup->bmi }}</span>
                                                    @else
                                                        <span class="tpl-chip is-red" title="Obese">{{ $checkup->bmi }}</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td data-th="Vision (L/R)">{{ $checkup->vision_left ?? '-' }} / {{ $checkup->vision_right ?? '-' }}</td>
                                            <td data-th="Dental">{{ $checkup->dental_status ?? '-' }}</td>
                                            <td data-th="Comments">{{ Str::limit($checkup->comments, 30) }}</td>
                                            <td data-th="Examined By">{{ $checkup->examined_by ?? '-' }}</td>
                                            @can('student.health.manage')
                                            <td class="tpl-cell-actions text-right">
                                                <form action="{{ route('school.students.health.checkups.destroy', ['student' => $student->id, 'checkup' => $checkup->id]) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this record?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete checkup"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                            @endcan
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ auth()->user()->can('student.health.manage') ? 10 : 9 }}">
                                                <div class="tpl-empty">
                                                    <div class="tpl-empty-ico"><i class="fas fa-heartbeat"></i></div>
                                                    <div class="tpl-empty-title">No checkups logged</div>
                                                    <div class="tpl-empty-sub">Add a checkup to start tracking height, weight, BMI and vision over time.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- VACCINATIONS --}}
                    <div class="tab-pane" id="vaccinations">
                        @can('student.health.manage')
                        <div class="mb-3 text-right">
                            <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addVaccinationModal">
                                <i class="fas fa-plus mr-1"></i> Add Vaccination Record
                            </button>
                        </div>
                        @endcan

                        <div class="table-responsive">
                            <table class="table tpl-table tpl-table-stack">
                                <thead>
                                    <tr>
                                        <th class="tpl-td-num tpl-hide-sm">#</th>
                                        <th>Vaccine Name</th>
                                        <th>Dose</th>
                                        <th>Administered Date</th>
                                        <th>Next Due Date</th>
                                        <th>Notes</th>
                                        @can('student.health.manage')
                                        <th class="text-right">Action</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($student->vaccinations as $vaccine)
                                        <tr>
                                            <td class="tpl-td-num tpl-hide-sm">{{ $loop->iteration }}</td>
                                            <td class="tpl-cell-primary">{{ $vaccine->vaccine_name }}</td>
                                            <td data-th="Dose">{{ $vaccine->dose_number ?? '-' }}</td>
                                            <td data-th="Administered">{{ $vaccine->administered_date->format('d M, Y') }}</td>
                                            <td data-th="Next Due">
                                                @if($vaccine->next_due_date)
                                                    @if($vaccine->next_due_date->isPast())
                                                        <span class="tpl-chip is-red" title="Overdue"><i class="fas fa-exclamation-circle"></i> {{ $vaccine->next_due_date->format('d M, Y') }}</span>
                                                    @else
                                                        <span class="tpl-chip is-blue">{{ $vaccine->next_due_date->format('d M, Y') }}</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td data-th="Notes">{{ $vaccine->notes ?? '-' }}</td>
                                            @can('student.health.manage')
                                            <td class="tpl-cell-actions text-right">
                                                <form action="{{ route('school.students.health.vaccinations.destroy', ['student' => $student->id, 'vaccination' => $vaccine->id]) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this record?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete vaccination"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                            @endcan
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ auth()->user()->can('student.health.manage') ? 7 : 6 }}">
                                                <div class="tpl-empty">
                                                    <div class="tpl-empty-ico"><i class="fas fa-syringe"></i></div>
                                                    <div class="tpl-empty-title">No vaccination records</div>
                                                    <div class="tpl-empty-sub">Log the student's vaccinations to keep an immunization history.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@can('student.health.manage')
{{-- ── Modals ── --}}
<div class="modal fade" id="addCheckupModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('school.students.health.checkups.store', $student->id) }}" method="POST">
            @csrf
            <div class="modal-content tpl-form">
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title"><i class="fas fa-heartbeat mr-1"></i> Log New Health Checkup</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="checkup_date">Checkup Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="checkup_date" required value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="height">Height (cm)</label>
                                <input type="number" step="0.01" class="form-control" name="height">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="weight">Weight (kg)</label>
                                <input type="number" step="0.01" class="form-control" name="weight">
                            </div>
                        </div>
                    </div>
                    <div class="row border-top pt-3 mt-2">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="vision_left">Vision Left (e.g., 6/6)</label>
                                <input type="text" class="form-control" name="vision_left">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="vision_right">Vision Right (e.g., 6/6)</label>
                                <input type="text" class="form-control" name="vision_right">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dental_status">Dental Status</label>
                                <input type="text" class="form-control" name="dental_status" placeholder="E.g., Good, Needs cleaning">
                            </div>
                        </div>
                    </div>
                    <div class="row border-top pt-3 mt-2">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="examined_by">Examined By (Doctor/Nurse Name)</label>
                                <input type="text" class="form-control" name="examined_by">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="general_health_status">General Status</label>
                                <input type="text" class="form-control" name="general_health_status" placeholder="E.g., Healthy, Recovering">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="comments">Doctor/Nurse Comments</label>
                        <textarea class="form-control" name="comments" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Checkup</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addVaccinationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('school.students.health.vaccinations.store', $student->id) }}" method="POST">
            @csrf
            <div class="modal-content tpl-form">
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title"><i class="fas fa-syringe mr-1"></i> Add Vaccination Record</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="vaccine_name">Vaccine Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="vaccine_name" required placeholder="E.g., MMR, Polio">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dose_number">Dose</label>
                                <input type="text" class="form-control" name="dose_number" placeholder="E.g., 1st Dose, Booster">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="administered_date">Administered Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="administered_date" required value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="next_due_date">Next Due Date (If applicable)</label>
                        <input type="date" class="form-control" name="next_due_date">
                    </div>
                    <div class="form-group mb-0">
                        <label for="notes">Notes / Batch No.</label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Vaccination</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan
@stop

@section('css')
<style>
    .hd-profile { text-align: center; }
    .hd-avatar { width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 10px rgba(17, 24, 39, .12); }
    .hd-name { font-weight: 700; color: var(--tpl-text); margin: 12px 0 2px; font-size: 1.1rem; }
    .hd-sub { color: var(--tpl-text-3); font-size: .85rem; }
    .hd-info { list-style: none; margin: 16px 0; padding: 0; text-align: left; }
    .hd-info li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--tpl-divider); font-size: 13.5px; }
    .hd-info li:last-child { border-bottom: 0; }
    .hd-info li > span:first-child { color: var(--tpl-text-3); font-weight: 600; }
    .hd-info li b { color: var(--tpl-text); }
    .hd-emerg strong { color: var(--tpl-text); }
    .hd-subhead { font-weight: 700; color: var(--tpl-text); border-bottom: 1px solid var(--tpl-divider); padding-bottom: 8px; margin: 22px 0 12px; font-size: .95rem; }

    /* Pill tabs in the tpl accent */
    .hd-tabs { flex-wrap: wrap; gap: 4px; }
    .hd-tabs .nav-link { color: var(--tpl-text-2); border-radius: var(--tpl-radius-sm); font-weight: 600; font-size: .85rem; padding: 6px 14px; }
    .hd-tabs .nav-link:hover:not(.active) { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .hd-tabs .nav-link.active { background: var(--tpl-primary); color: #fff; }
    .tpl-chip i { font-size: .62rem; }

    /* Modal header in the tpl gradient */
    .tpl-modal-head { background: var(--tpl-grad); color: #fff; border-bottom: 0; }
    .tpl-modal-head .modal-title { font-weight: 600; }
    .tpl-modal-head .close { color: #fff; opacity: .9; text-shadow: none; }
    .tpl-modal-head .close:hover { opacity: 1; }
    .modal-content { border: 0; border-radius: var(--tpl-radius); overflow: hidden; }
</style>
@stop
