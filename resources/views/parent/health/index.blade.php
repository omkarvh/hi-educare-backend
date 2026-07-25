@extends('adminlte::page')

@section('title', 'Health Dashboard - ' . $student->first_name)

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0"><i class="fas fa-stethoscope mr-2" style="color: var(--tpl-red);"></i> Health Records</h1>
    <ol class="breadcrumb bg-transparent p-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('parent.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item active">Health Records</li>
    </ol>
</div>
@stop

@section('css')
<style>
    /* ── Health records (hp-*) — built on the tpl design language ── */

    /* Student summary */
    .hp-profile { text-align: center; padding: 18px 16px 4px; }
    .hp-avatar {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px var(--tpl-primary-border), var(--tpl-card-shadow);
    }
    .hp-name { font-size: 16px; font-weight: 700; color: var(--tpl-text); margin: 12px 0 2px; }
    .hp-class { font-size: 13px; color: var(--tpl-text-3); margin: 0; }

    .hp-vital {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 16px;
        border-top: 1px solid var(--tpl-line);
        font-size: 13.5px;
    }
    .hp-vital-k { font-weight: 600; color: var(--tpl-text-2); }
    .hp-vital-v { color: var(--tpl-text); font-weight: 600; }
    .hp-vital-v.is-empty { color: var(--tpl-text-muted); font-weight: 400; }

    /* Tabs: tpl pills in a white bar */
    .hp-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        padding: 8px;
        margin-bottom: 14px;
    }
    .hp-tabs .nav-link {
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 600;
        color: var(--tpl-text-2);
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .hp-tabs .nav-link:hover { background: var(--tpl-divider); }
    .hp-tabs .nav-link.active {
        background: var(--tpl-primary);
        border-color: var(--tpl-primary);
        color: #fff;
    }

    /* Overview fact cards */
    .hp-facts {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
        gap: 12px;
    }
    .hp-fact {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        padding: 14px 16px;
    }
    .hp-fact-k {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--tpl-text-muted);
        margin-bottom: 3px;
    }
    .hp-fact-v { font-size: 13.5px; color: var(--tpl-text); overflow-wrap: anywhere; }
    .hp-fact-v.is-empty { color: var(--tpl-text-muted); }

    /* Emergency instructions — the one thing that must stand out on this page */
    .hp-emergency {
        margin-top: 14px;
        background: var(--tpl-red-soft);
        border: 1px solid color-mix(in srgb, var(--tpl-red) 22%, #ffffff);
        border-left: 4px solid var(--tpl-red);
        border-radius: var(--tpl-radius);
        padding: 14px 16px;
    }
    .hp-emergency-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: var(--tpl-red);
        margin-bottom: 6px;
    }
    .hp-emergency p { margin: 0; font-size: 13.5px; color: var(--tpl-text-2); }
</style>
@stop

@section('content')
<div class="row">

    {{-- ───────── Left: student summary ───────── --}}
    <div class="col-lg-3">
        <div class="tpl-card no-hover mb-3">
            <div class="hp-profile">
                <img class="hp-avatar" src="{{ $student->photo_url }}" alt="Student profile picture">
                <p class="hp-name">{{ $student->full_name }}</p>
                <p class="hp-class">
                    {{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} -
                    {{ $student->currentSession?->section?->name ?? 'N/A' }}
                </p>
            </div>

            <div class="hp-vital">
                <span class="hp-vital-k">Blood Group</span>
                @if($student->blood_group)
                    <span class="tpl-chip is-red">{{ $student->blood_group }}</span>
                @else
                    <span class="hp-vital-v is-empty">Not set</span>
                @endif
            </div>
            <div class="hp-vital">
                <span class="hp-vital-k">Height</span>
                <span class="hp-vital-v {{ $student->height ? '' : 'is-empty' }}">{{ $student->height ? $student->height . ' cm' : 'N/A' }}</span>
            </div>
            <div class="hp-vital">
                <span class="hp-vital-k">Weight</span>
                <span class="hp-vital-v {{ $student->weight ? '' : 'is-empty' }}">{{ $student->weight ? $student->weight . ' kg' : 'N/A' }}</span>
            </div>
        </div>

        @if(optional($student->healthProfile)->family_doctor_name)
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user-md"></i> Registered Doctor</h5>
            </div>
            <div class="tpl-card-body">
                <div class="hp-fact-v"><strong>{{ $student->healthProfile->family_doctor_name }}</strong></div>
                @if($student->healthProfile->family_doctor_phone)
                    <div class="hp-class mt-1"><i class="fas fa-phone mr-1"></i> {{ $student->healthProfile->family_doctor_phone }}</div>
                @endif
            </div>
        </div>
        @endif

        <div class="tpl-banner">
            <i class="fas fa-info-circle"></i> To update health records or allergies, please contact the school administration or nurse.
        </div>
    </div>

    {{-- ───────── Right: tabbed records ───────── --}}
    <div class="col-lg-9">
        <ul class="nav hp-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active" href="#overview" data-toggle="tab"><i class="fas fa-file-medical-alt mr-1"></i> Health Overview</a></li>
            <li class="nav-item"><a class="nav-link" href="#checkups" data-toggle="tab"><i class="fas fa-heartbeat mr-1"></i> Checkups</a></li>
            <li class="nav-item"><a class="nav-link" href="#vaccinations" data-toggle="tab"><i class="fas fa-syringe mr-1"></i> Vaccinations</a></li>
        </ul>

        <div class="tab-content">
            {{-- OVERVIEW --}}
            <div class="tab-pane active" id="overview">
                @php $profile = $student->healthProfile; @endphp
                <div class="hp-facts">
                    @foreach([
                        ['Known Allergies', $profile?->allergies, 'fa-exclamation-triangle', 'is-red'],
                        ['Chronic Conditions', $profile?->chronic_conditions, 'fa-notes-medical', 'is-amber'],
                        ['Regular Medications', $profile?->regular_medications, 'fa-pills', 'is-blue'],
                        ['Special Needs', $profile?->special_needs, 'fa-wheelchair', 'is-violet'],
                    ] as [$label, $value, $icon, $tone])
                    <div class="hp-fact">
                        <span class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></span>
                        <div style="min-width:0">
                            <span class="hp-fact-k">{{ $label }}</span>
                            <div class="hp-fact-v {{ filled($value) ? '' : 'is-empty' }}">{{ $value ?: 'None reported' }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="hp-emergency">
                    <div class="hp-emergency-title"><i class="fas fa-ambulance"></i> Emergency Medical Instructions</div>
                    <p>{{ $profile?->emergency_instructions ?: 'No specific emergency instructions provided by parent/guardian.' }}</p>
                </div>
            </div>

            {{-- CHECKUPS --}}
            <div class="tab-pane" id="checkups">
                <table class="table" id="checkups-table" style="width:100%">
                    <thead>
                        <tr>
                            <th class="tpl-td-num">#</th>
                            <th>Date</th>
                            <th>Height (cm)</th>
                            <th>Weight (kg)</th>
                            <th>BMI</th>
                            <th>Vision (L/R)</th>
                            <th>Dental</th>
                            <th>General Status</th>
                            <th>Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($student->healthCheckups as $checkup)
                        <tr>
                            <td class="tpl-td-num">{{ $loop->iteration }}</td>
                            <td class="text-nowrap">{{ $checkup->checkup_date->format('d M, Y') }}</td>
                            <td>{{ $checkup->height ?? '-' }}</td>
                            <td>{{ $checkup->weight ?? '-' }}</td>
                            <td>
                                @if($checkup->bmi)
                                    @php
                                        [$bmiTone, $bmiLabel] = match (true) {
                                            $checkup->bmi < 18.5 => ['is-amber', 'Underweight'],
                                            $checkup->bmi <= 24.9 => ['is-green', 'Normal'],
                                            $checkup->bmi <= 29.9 => ['is-amber', 'Overweight'],
                                            default => ['is-red', 'Obese'],
                                        };
                                    @endphp
                                    <span class="tpl-chip {{ $bmiTone }}" title="{{ $bmiLabel }}">{{ $checkup->bmi }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $checkup->vision_left ?? '-' }} / {{ $checkup->vision_right ?? '-' }}</td>
                            <td>{{ $checkup->dental_status ?? '-' }}</td>
                            <td>{{ $checkup->general_health_status ?? '-' }}</td>
                            <td>{{ $checkup->comments ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- VACCINATIONS --}}
            <div class="tab-pane" id="vaccinations">
                <table class="table" id="vaccinations-table" style="width:100%">
                    <thead>
                        <tr>
                            <th class="tpl-td-num">#</th>
                            <th>Vaccine Name</th>
                            <th>Dose</th>
                            <th>Administered Date</th>
                            <th>Next Due Date</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($student->vaccinations as $vaccine)
                        <tr>
                            <td class="tpl-td-num">{{ $loop->iteration }}</td>
                            <td><strong>{{ $vaccine->vaccine_name }}</strong></td>
                            <td>{{ $vaccine->dose_number ?? '-' }}</td>
                            <td class="text-nowrap">{{ $vaccine->administered_date->format('d M, Y') }}</td>
                            <td class="text-nowrap">
                                @if($vaccine->next_due_date)
                                    @if($vaccine->next_due_date->isPast())
                                        <span class="tpl-chip is-red"><i class="fas fa-exclamation-circle mr-1"></i> {{ $vaccine->next_due_date->format('d M, Y') }} · Overdue</span>
                                    @else
                                        <span class="tpl-chip is-blue">{{ $vaccine->next_due_date->format('d M, Y') }}</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $vaccine->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(function () {
        tplDataTable('#checkups-table', {
            order: [[1, 'desc']],
            columnDefs: [{ targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }],
            language: {
                searchPlaceholder: 'Search checkups…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-heartbeat"></i></div>' +
                    '<div class="tpl-empty-title">No checkup records</div>' +
                    '<div class="tpl-empty-sub">Health checkups recorded by the school will appear here.</div>' +
                    '</div>'
            },
            tplView: { key: 'parent-health-checkups' }
        });

        tplDataTable('#vaccinations-table', {
            order: [[3, 'desc']],
            columnDefs: [{ targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }],
            language: {
                searchPlaceholder: 'Search vaccinations…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-syringe"></i></div>' +
                    '<div class="tpl-empty-title">No vaccination records</div>' +
                    '<div class="tpl-empty-sub">Vaccinations recorded by the school will appear here.</div>' +
                    '</div>'
            },
            tplView: { key: 'parent-health-vaccinations' }
        });

        // Tables initialised inside a hidden tab measure their columns at zero
        // width — re-measure once the pane is actually visible.
        $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>
@stop
