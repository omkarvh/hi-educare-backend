@extends('adminlte::page')

@section('title', 'Bulk Student Upload & Export')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Bulk Student Upload &amp; Export</h3>
        <small class="text-muted">Import many students at once from a CSV file, or export the current list</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.students.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back to Students
        </a>
        <a href="{{ route('school.students.bulk-upload.template') }}" class="btn tpl-btn-ghost bu-act-download">
            <i class="fas fa-download mr-1"></i> Download CSV Template
        </a>
        <a href="{{ route('school.students.bulk-upload.export') }}" class="btn tpl-btn-ghost bu-act-export">
            <i class="fas fa-file-excel mr-1"></i> Export Current Students
        </a>
    </div>
</div>
@stop

@section('css')
@include('school.student.partials._bulk_theme')
<style>
    /* Page-specific: plan usage panel + CSV reference table */
    .bu-usage-head { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
    .bu-usage-count { font-size: 20px; font-weight: 800; color: var(--tpl-text); line-height: 1.1; }
    .bu-usage-count small { font-size: 12.5px; font-weight: 600; color: var(--tpl-text-3); }
    .bu-usage-pct {
        margin-left: auto;
        font-size: 12px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
    }
    .bu-meter { height: 12px; border-radius: 999px; background: var(--tpl-divider); overflow: hidden; box-shadow: inset 0 1px 2px rgba(17, 24, 39, .06); }
    .bu-meter span {
        display: block;
        height: 100%;
        border-radius: 999px;
        background: var(--tpl-grad);
        background-image: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)),
            repeating-linear-gradient(45deg, rgba(255, 255, 255, .18) 0 6px, transparent 6px 12px);
        background-blend-mode: overlay;
        transition: width .4s ease;
    }
    .bu-meter.is-warn span { background-image: linear-gradient(135deg, #f59e0b, var(--tpl-amber)), repeating-linear-gradient(45deg, rgba(255, 255, 255, .2) 0 6px, transparent 6px 12px); }
    .bu-meter.is-danger span { background-image: linear-gradient(135deg, #f87171, var(--tpl-red)), repeating-linear-gradient(45deg, rgba(255, 255, 255, .2) 0 6px, transparent 6px 12px); }

    .bu-usage-tiles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 14px; }
    .bu-tile { border-radius: var(--tpl-radius-sm); padding: 10px 8px; text-align: center; border: 1px solid transparent; }
    .bu-tile-val { font-size: 15px; font-weight: 800; line-height: 1.2; }
    .bu-tile-lab { font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--tpl-text-3); margin-top: 2px; }
    .bu-tile.is-indigo { background: var(--tpl-primary-soft); border-color: var(--tpl-primary-border); }
    .bu-tile.is-indigo .bu-tile-val { color: var(--tpl-primary); }
    .bu-tile.is-gray { background: var(--tpl-bg-soft); border-color: var(--tpl-border); }
    .bu-tile.is-gray .bu-tile-val { color: var(--tpl-text-2); }
    .bu-tile.is-green { background: var(--tpl-green-soft); border-color: color-mix(in srgb, var(--tpl-green) 25%, #fff); }
    .bu-tile.is-green .bu-tile-val { color: var(--tpl-green); }
    .bu-tile.is-red { background: var(--tpl-red-soft); border-color: color-mix(in srgb, var(--tpl-red) 25%, #fff); }
    .bu-tile.is-red .bu-tile-val { color: var(--tpl-red); }

    /* Fee group option boxes — colored leading icon */
    .tpl-opt-box > i:first-child { color: var(--tpl-primary); }

    /* Reference toolbar: keep search + pills grouped left, not spread apart */
    .bu-filterbar { justify-content: flex-start !important; }

    /* CSV reference table */
    .bu-sec-row td {
        background: var(--tpl-bg-soft);
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--tpl-text-2);
        border-left: 3px solid var(--tpl-primary) !important;
    }
    .bu-sec-row td i { color: var(--tpl-primary); margin-right: 6px; }
    .bu-sec-row.is-green td { border-left-color: var(--tpl-green) !important; }
    .bu-sec-row.is-green td i { color: var(--tpl-green); }
    .bu-sec-row.is-blue td { border-left-color: var(--tpl-blue) !important; }
    .bu-sec-row.is-blue td i { color: var(--tpl-blue); }
    .bu-sec-row.is-amber td { border-left-color: var(--tpl-amber) !important; }
    .bu-sec-row.is-amber td i { color: var(--tpl-amber); }
    .bu-sec-row.is-red td { border-left-color: var(--tpl-red) !important; }
    .bu-sec-row.is-red td i { color: var(--tpl-red); }
    .bu-sec-row.is-violet td { border-left-color: var(--tpl-violet) !important; }
    .bu-sec-row.is-violet td i { color: var(--tpl-violet); }
    .bu-sec-row.is-gray td { border-left-color: var(--tpl-border-strong) !important; }
    .bu-sec-row.is-gray td i { color: var(--tpl-text-3); }
    .bu-col-name { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; color: var(--tpl-primary); font-weight: 600; }
    .bu-legend { display: flex; flex-wrap: wrap; gap: 8px 18px; align-items: center; font-size: 12.5px; color: var(--tpl-text-3); }

    @media (max-width: 767.98px) {
        .bu-sec-row td { display: block !important; }
    }
</style>
@stop

@section('content')

{{-- ============================================================
     FLASH / VALIDATION
     ============================================================ --}}
@if(session('success'))
<div class="tpl-banner is-success mb-3">
    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    @if(session('success_count'))
    Successfully processed {{ session('success_count') }} of {{ session('total_rows') }} rows.
    @endif
</div>
@endif

@if(session('error'))
<div class="tpl-banner is-danger mb-3">
    <i class="fas fa-times-circle mr-1"></i> {{ session('error') }}
</div>
@endif

@if ($errors->any())
<div class="tpl-banner is-danger mb-3">
    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Please fix the following</strong>
    <ul class="mb-0 mt-1">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@if(session('bulk_errors'))
<div class="tpl-banner is-warning mb-3">
    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Some students could not be uploaded</strong>
    <div class="mt-1">Successfully processed {{ session('success_count') }} of {{ session('total_rows') }} rows.</div>
    <ul class="mb-0 mt-1">
        @foreach(session('bulk_errors') as $error)
        <li><strong>Line {{ $error['line'] }}:</strong>
            <ul>@foreach($error['messages'] as $msg)<li>{{ $msg }}</li>@endforeach</ul>
        </li>
        @endforeach
    </ul>
</div>
@endif

<div class="row">
    {{-- ========================= UPLOAD ========================= --}}
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">
                    <span class="tpl-ico bu-hico"><i class="fas fa-cloud-upload-alt"></i></span> Upload Student Data
                </h5>
                @if($limitReached)
                <div class="tpl-card-chips"><span class="tpl-chip is-red">Limit reached</span></div>
                @endif
            </div>

            <form action="{{ route('school.students.bulk-upload.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="csv_file">Upload CSV File <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" name="csv_file" class="custom-file-input @error('csv_file') is-invalid @enderror" id="csv_file" accept=".csv,.txt" required>
                            <label class="custom-file-label" for="csv_file">Choose file...</label>
                            @error('csv_file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <small class="form-text text-muted">Accepted: <code>.csv</code> (max 10 MB). Download the template first so the column order matches.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="d-block">Default Fee Groups <span class="text-muted font-weight-normal">(optional)</span></label>
                        <p class="text-muted mb-2" style="font-size:12.5px;">These fee groups are assigned to <strong>every</strong> student in the file. You can change them per student later.</p>
                        @if($feeGroups->isNotEmpty())
                        <div class="tpl-opts tpl-opts-2">
                            @foreach($feeGroups as $group)
                            <label class="tpl-opt">
                                <input type="checkbox" name="default_fee_group_ids[]" value="{{ $group->id }}" id="fee_group_{{ $group->id }}">
                                <span class="tpl-opt-box">
                                    <i class="fas fa-layer-group"></i>
                                    <span class="tpl-opt-text"><strong>{{ $group->name }}</strong></span>
                                    <i class="fas fa-check tpl-opt-tick"></i>
                                </span>
                            </label>
                            @endforeach
                        </div>
                        @else
                        <div class="tpl-banner mb-0">
                            <i class="fas fa-info-circle mr-1"></i> No fee groups yet.
                            <a href="{{ route('school.fee-groups.create') }}">Create one</a> to assign fees during import.
                        </div>
                        @endif
                    </div>
                </div>

                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-upload mr-1"></i> Process Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ========================= SIDE RAIL ========================= --}}
    <div class="col-lg-4 mb-3">
        {{-- Plan status --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">
                    <span class="tpl-ico bu-hico is-green"><i class="fas fa-chart-pie"></i></span> Plan Status
                </h5>
                @if($plan)
                <span class="tpl-chip {{ $limitReached ? 'is-red' : 'is-green' }}">{{ $limitReached ? 'Full' : 'Room to grow' }}</span>
                @endif
            </div>
            <div class="tpl-card-body">
                @if($plan)
                @php $pct = $plan->max_students > 0 ? min(100, round(($currentStudentCount / $plan->max_students) * 100)) : 0; @endphp
                <div class="bu-usage-head">
                    <span class="tpl-ico {{ $pct >= 90 ? 'is-red' : ($pct >= 70 ? 'is-amber' : '') }}"><i class="fas fa-user-graduate"></i></span>
                    <div>
                        <div class="bu-usage-count">{{ number_format($currentStudentCount) }} <small>of {{ number_format($plan->max_students) }}</small></div>
                        <div class="bu-tile-lab" style="margin-top:1px;">Students enrolled</div>
                    </div>
                    <span class="bu-usage-pct">{{ $pct }}%</span>
                </div>

                <div class="bu-meter {{ $pct >= 90 ? 'is-danger' : ($pct >= 70 ? 'is-warn' : '') }}">
                    <span style="width: {{ max($pct, 2) }}%"></span>
                </div>

                <div class="bu-usage-tiles">
                    <div class="bu-tile is-indigo">
                        <div class="bu-tile-val">{{ number_format($currentStudentCount) }}</div>
                        <div class="bu-tile-lab">Used</div>
                    </div>
                    <div class="bu-tile is-gray">
                        <div class="bu-tile-val">{{ number_format($plan->max_students) }}</div>
                        <div class="bu-tile-lab">Limit</div>
                    </div>
                    <div class="bu-tile {{ ($remaining ?? 0) <= 0 ? 'is-red' : 'is-green' }}">
                        <div class="bu-tile-val">{{ number_format($remaining ?? 0) }}</div>
                        <div class="bu-tile-lab">Free</div>
                    </div>
                </div>

                @if($limitReached)
                <div class="tpl-banner is-danger mt-3 mb-0">
                    <i class="fas fa-ban mr-1"></i> Student limit reached. Upgrade your plan to add more students.
                </div>
                @endif
                @else
                <div class="d-flex align-items-center" style="gap:12px;">
                    <span class="tpl-ico is-green"><i class="fas fa-infinity"></i></span>
                    <div>
                        <div class="bu-usage-count">Unlimited</div>
                        <div class="bu-tile-lab">No student limit on this plan</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- How it works --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title">
                    <span class="tpl-ico bu-hico is-amber"><i class="fas fa-lightbulb"></i></span> Before you upload
                </div>
                <ul class="tpl-tips">
                    <li><strong>Start from the template</strong> — column order must match the reference below exactly.</li>
                    <li><strong>{{ term('class') }} and section names</strong> must already exist and match character for character.</li>
                    <li><strong>Dates</strong> use <code>YYYY-MM-DD</code>. Gender must be Male, Female or Other.</li>
                    <li><strong>Re-uploading is safe</strong> — rows with an existing admission number are skipped.</li>
                    <li>Large files run in the background — watch <strong>Import History</strong> for progress.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     CSV COLUMN REFERENCE
     ============================================================ --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <span class="tpl-ico bu-hico is-blue"><i class="fas fa-book-open"></i></span> CSV Column Reference
        </h5>
        <div class="tpl-card-chips">
            <span class="tpl-chip is-muted">50 columns</span>
            <span class="tpl-chip is-red">10 required</span>
            <span class="tpl-chip is-indigo">40 optional</span>
        </div>
    </div>

    <div class="tpl-card-body pb-2">
        <div class="tpl-toolbar bu-filterbar mb-0" style="border:0;padding:0;">
            <div class="input-group tpl-filter" style="max-width:280px;">
                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
                <input type="text" id="buColSearch" class="form-control" placeholder="Find a column...">
            </div>
            <button type="button" class="tpl-pill active" data-req="all">All <span class="tpl-pill-count">50</span></button>
            <button type="button" class="tpl-pill" data-req="yes">Required <span class="tpl-pill-count">10</span></button>
            <button type="button" class="tpl-pill" data-req="no">Optional <span class="tpl-pill-count">40</span></button>
        </div>
        <div class="bu-legend mt-2">
            <span><span class="tpl-chip is-red">Required</span> must be filled on every row</span>
            <span><span class="tpl-chip is-muted">Optional</span> leave blank to skip</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack" id="buColTable">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th style="width:22%">Column Name</th>
                    <th style="width:10%">Required</th>
                    <th style="width:20%">Example</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $req = '<span class="tpl-chip is-red">Required</span>';
                    $opt = '<span class="tpl-chip is-muted">Optional</span>';
                @endphp

                {{-- Student Core --}}
                <tr class="bu-sec-row"><td colspan="5"><i class="fas fa-user-graduate"></i> Student Core</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">1</td><td class="tpl-cell-primary bu-col-name">admission_no</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">ADM-1001</td><td data-th="Notes">Unique per school. Duplicates are skipped (safe to re-upload).</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">2</td><td class="tpl-cell-primary bu-col-name">roll_no</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">101</td><td data-th="Notes">Roll number in {{ term('class', lower: true) }}.</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">3</td><td class="tpl-cell-primary bu-col-name">admission_date</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">2026-04-01</td><td data-th="Notes">Format: <code>YYYY-MM-DD</code>.</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">4</td><td class="tpl-cell-primary bu-col-name">first_name</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">John</td><td data-th="Notes"></td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">5</td><td class="tpl-cell-primary bu-col-name">gender</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">Male</td><td data-th="Notes">Must be <code>Male</code>, <code>Female</code> or <code>Other</code>.</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">6</td><td class="tpl-cell-primary bu-col-name">date_of_birth</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">2015-08-20</td><td data-th="Notes">Format: <code>YYYY-MM-DD</code>.</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">7</td><td class="tpl-cell-primary bu-col-name">class_name</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">Class 1</td><td data-th="Notes">Must <strong>exactly match</strong> an existing {{ term('class', lower: true) }} name.</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">8</td><td class="tpl-cell-primary bu-col-name">section_name</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">A</td><td data-th="Notes">Must <strong>exactly match</strong> a section assigned to that {{ term('class', lower: true) }}.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">9</td><td class="tpl-cell-primary bu-col-name">middle_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Robert</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">10</td><td class="tpl-cell-primary bu-col-name">last_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Doe</td><td data-th="Notes"></td></tr>

                {{-- Parent / Guardian --}}
                <tr class="bu-sec-row is-green"><td colspan="5"><i class="fas fa-users"></i> Parent / Guardian Details</td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">11</td><td class="tpl-cell-primary bu-col-name">father_name</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">Robert Doe</td><td data-th="Notes">Used as the default guardian name and parent account.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">12</td><td class="tpl-cell-primary bu-col-name">father_middle_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">James</td><td data-th="Notes"></td></tr>
                <tr data-req="yes"><td class="tpl-td-num tpl-hide-sm">13</td><td class="tpl-cell-primary bu-col-name">father_phone</td><td data-th="Required">{!! $req !!}</td><td data-th="Example">9876543210</td><td data-th="Notes">Becomes the parent login username (P + mobile number).</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">14</td><td class="tpl-cell-primary bu-col-name">father_occupation</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Engineer</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">15</td><td class="tpl-cell-primary bu-col-name">father_qualification</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">B.Tech</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">16</td><td class="tpl-cell-primary bu-col-name">father_annual_income</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">600000</td><td data-th="Notes">Numbers only.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">17</td><td class="tpl-cell-primary bu-col-name">father_aadhaar</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">123456789012</td><td data-th="Notes">12-digit Aadhaar number.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">18</td><td class="tpl-cell-primary bu-col-name">mother_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Mary Doe</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">19</td><td class="tpl-cell-primary bu-col-name">mother_middle_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Ann</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">20</td><td class="tpl-cell-primary bu-col-name">mother_phone</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">9876543211</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">21</td><td class="tpl-cell-primary bu-col-name">mother_occupation</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Teacher</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">22</td><td class="tpl-cell-primary bu-col-name">mother_qualification</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">M.A.</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">23</td><td class="tpl-cell-primary bu-col-name">mother_aadhaar</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">987654321098</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">24</td><td class="tpl-cell-primary bu-col-name">parent_email</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">parent@example.com</td><td data-th="Notes">Receives email notifications if set.</td></tr>

                {{-- Student Personal --}}
                <tr class="bu-sec-row is-blue"><td colspan="5"><i class="fas fa-id-card"></i> Student Personal Details</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">25</td><td class="tpl-cell-primary bu-col-name">student_phone</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">9123456780</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">26</td><td class="tpl-cell-primary bu-col-name">student_email</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">john@test.com</td><td data-th="Notes">Used as the student login if provided, else <code>S</code> + admission_no.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">27</td><td class="tpl-cell-primary bu-col-name">mother_tongue</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">English</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">28</td><td class="tpl-cell-primary bu-col-name">place_of_birth</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Mumbai</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">29</td><td class="tpl-cell-primary bu-col-name">nationality</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Indian</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">30</td><td class="tpl-cell-primary bu-col-name">blood_group</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">O+</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">31</td><td class="tpl-cell-primary bu-col-name">religion</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Hindu</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">32</td><td class="tpl-cell-primary bu-col-name">caste</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">General</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">33</td><td class="tpl-cell-primary bu-col-name">sub_caste</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">—</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">34</td><td class="tpl-cell-primary bu-col-name">is_bpl</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">No</td><td data-th="Notes"><code>Yes</code> or <code>No</code>.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">35</td><td class="tpl-cell-primary bu-col-name">is_rte</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">No</td><td data-th="Notes"><code>Yes</code> or <code>No</code>.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">36</td><td class="tpl-cell-primary bu-col-name">national_id_number</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">123456789012</td><td data-th="Notes">Aadhaar / National ID.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">37</td><td class="tpl-cell-primary bu-col-name">pen_number</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">—</td><td data-th="Notes">Permanent Education Number.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">38</td><td class="tpl-cell-primary bu-col-name">category_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">General</td><td data-th="Notes">Must match an existing Student Category name.</td></tr>

                {{-- Address --}}
                <tr class="bu-sec-row is-amber"><td colspan="5"><i class="fas fa-map-marker-alt"></i> Address</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">39</td><td class="tpl-cell-primary bu-col-name">current_address</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">123 Street, City</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">40</td><td class="tpl-cell-primary bu-col-name">permanent_address</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">123 Street, City</td><td data-th="Notes"></td></tr>

                {{-- Health --}}
                <tr class="bu-sec-row is-red"><td colspan="5"><i class="fas fa-heartbeat"></i> Health &amp; Physical</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">41</td><td class="tpl-cell-primary bu-col-name">height</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">120</td><td data-th="Notes">In cm.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">42</td><td class="tpl-cell-primary bu-col-name">weight</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">35</td><td data-th="Notes">In kg.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">43</td><td class="tpl-cell-primary bu-col-name">medical_history</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">None</td><td data-th="Notes">Allergies, conditions, etc.</td></tr>

                {{-- Bank --}}
                <tr class="bu-sec-row is-violet"><td colspan="5"><i class="fas fa-university"></i> Bank Details</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">44</td><td class="tpl-cell-primary bu-col-name">bank_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">State Bank</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">45</td><td class="tpl-cell-primary bu-col-name">bank_account_no</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">1122334455</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">46</td><td class="tpl-cell-primary bu-col-name">ifsc_code</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">SBIN001</td><td data-th="Notes"></td></tr>

                {{-- Misc --}}
                <tr class="bu-sec-row is-gray"><td colspan="5"><i class="fas fa-cogs"></i> Miscellaneous</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">47</td><td class="tpl-cell-primary bu-col-name">biometric_id</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">12345</td><td data-th="Notes">ZKTeco / biometric device ID.</td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">48</td><td class="tpl-cell-primary bu-col-name">emergency_contact_name</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">Uncle Joe</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">49</td><td class="tpl-cell-primary bu-col-name">emergency_contact_phone</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">9123456789</td><td data-th="Notes"></td></tr>
                <tr data-req="no"><td class="tpl-td-num tpl-hide-sm">50</td><td class="tpl-cell-primary bu-col-name">previous_school_details</td><td data-th="Required">{!! $opt !!}</td><td data-th="Example">City Primary School</td><td data-th="Notes"></td></tr>

                <tr id="buNoMatch" style="display:none;">
                    <td colspan="5">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-search"></i></div>
                            <div class="tpl-empty-title">No matching column</div>
                            <div class="tpl-empty-sub">Try a different search term.</div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="tpl-card-body pt-2" style="border-top:1px solid var(--tpl-divider);">
        <small class="text-muted">
            <i class="fas fa-info-circle mr-1"></i>
            Column order in your CSV must match this table exactly — or simply use the template.
            Imports run in the background; track them in Import History below.
        </small>
    </div>
</div>

{{-- ============================================================
     IMPORT HISTORY
     ============================================================ --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title">
            <span class="tpl-ico bu-hico is-violet"><i class="fas fa-history"></i></span> Recent Import History
        </h5>
        <span class="text-muted" style="font-size:12px;">Last {{ $recentImports->count() }} imports</span>
    </div>

    @if($recentImports->isEmpty())
    <div class="tpl-card-body">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-inbox"></i></div>
            <div class="tpl-empty-title">No imports yet</div>
            <div class="tpl-empty-sub">Upload a CSV file above and its progress will appear here.</div>
        </div>
    </div>
    @else
    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>File</th>
                    <th>Status</th>
                    <th style="width:16%">Progress</th>
                    <th class="text-center">Success</th>
                    <th class="text-center">Failed</th>
                    <th class="text-right">Errors</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentImports as $import)
                @php $pctImport = $import->total_rows > 0 ? min(100, round(($import->processed_rows / $import->total_rows) * 100)) : 0; @endphp
                <tr>
                    <td class="tpl-cell-primary">{{ $import->created_at->format('d M Y, H:i') }}</td>
                    <td data-th="File"><span class="bu-mono">{{ basename($import->file_path) }}</span></td>
                    <td data-th="Status">
                        @if($import->status == 'completed')
                        <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i>Completed</span>
                        @elseif($import->status == 'completed_with_errors')
                        <span class="tpl-chip is-amber"><i class="fas fa-exclamation-triangle mr-1"></i>With Errors</span>
                        @elseif($import->status == 'processing')
                        <span class="tpl-chip is-blue"><i class="fas fa-spinner fa-spin mr-1"></i>Processing</span>
                        @elseif($import->status == 'failed')
                        <span class="tpl-chip is-red"><i class="fas fa-times mr-1"></i>Failed</span>
                        @else
                        <span class="tpl-chip is-muted">{{ ucfirst($import->status) }}</span>
                        @endif
                    </td>
                    <td data-th="Progress">
                        <div style="min-width:90px;">
                            <div class="bu-progress"><span style="width: {{ $pctImport }}%"></span></div>
                            <small class="text-muted">{{ $import->processed_rows }}/{{ $import->total_rows }}</small>
                        </div>
                    </td>
                    <td data-th="Success" class="text-center"><strong style="color:var(--tpl-green);">{{ $import->success_count }}</strong></td>
                    <td data-th="Failed" class="text-center"><strong style="color:{{ $import->failed_count > 0 ? 'var(--tpl-red)' : 'var(--tpl-text-muted)' }};">{{ $import->failed_count }}</strong></td>
                    <td class="tpl-cell-actions text-right">
                        @if(!empty($import->errors))
                        <button type="button" class="tpl-icon-btn is-danger" data-toggle="collapse" data-target="#errors-{{ $import->id }}" title="View error log">
                            <i class="fas fa-eye"></i>
                        </button>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @if(!empty($import->errors))
                <tr class="collapse" id="errors-{{ $import->id }}">
                    <td colspan="7">
                        <div class="bu-errbox">
                            <strong style="font-size:12px;color:var(--tpl-text-2);">Error log</strong>
                            <ul class="mt-1">
                                @foreach($import->errors as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@stop

@section('js')
<script>
    $(function () {
        // File input label
        $('#csv_file').on('change', function () {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName || 'Choose file...');
        });

        // CSV reference filter (search + required/optional pills)
        var $rows = $('#buColTable tbody tr[data-req]');
        var $secs = $('#buColTable tbody tr.bu-sec-row');
        var $noMatch = $('#buNoMatch');

        function applyFilter() {
            var term = ($('#buColSearch').val() || '').toLowerCase().trim();
            var req = $('.tpl-pill.active').data('req') || 'all';
            var shown = 0;

            $rows.each(function () {
                var $r = $(this);
                var okReq = (req === 'all') || ($r.data('req') === req);
                var okTerm = !term || $r.text().toLowerCase().indexOf(term) > -1;
                var show = okReq && okTerm;
                $r.toggle(show);
                if (show) shown++;
            });

            // Hide a section heading when every row under it is filtered out
            $secs.each(function () {
                var any = $(this).nextUntil('.bu-sec-row', 'tr[data-req]').filter(':visible').length;
                $(this).toggle(any > 0);
            });

            $noMatch.toggle(shown === 0);
        }

        $('#buColSearch').on('keyup', applyFilter);
        $('.tpl-pill[data-req]').on('click', function () {
            $('.tpl-pill[data-req]').removeClass('active');
            $(this).addClass('active');
            applyFilter();
        });
    });
</script>
@stop
