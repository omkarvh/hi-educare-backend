@extends('adminlte::page')

@section('title', 'Student 360 View')

@section('content_header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
        <h1 class="m-0 text-dark h3">
            <i class="fas fa-user-circle text-success mr-2"></i> Student 360 View
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0 mb-0 d-none d-md-flex">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Student 360</li>
        </ol>
    </div>
@stop

@section('content')
<div class="s360-wrap">

    {{-- ─────────────── Status stat cards (clickable filters) ─────────────── --}}
    @php
        $statCards = [
            [null, 'All Students', $stats['total'], 'fas fa-users', 'secondary'],
            ['active', 'Active', $stats['active'], 'fas fa-user-check', 'success'],
            ['inactive', 'Inactive', $stats['inactive'], 'fas fa-user-clock', 'warning'],
            ['left', 'Left / TC', $stats['left'], 'fas fa-user-slash', 'danger'],
            ['passed_out', 'Passed Out', $stats['passed_out'], 'fas fa-user-graduate', 'primary'],
        ];
    @endphp
    <div class="row s360-stats">
        @foreach($statCards as [$key, $label, $value, $icon, $tone])
            <div class="col-6 col-md mb-3">
                <a href="{{ route('school.apps.s360.index') }}{{ $key ? '?status='.$key : '' }}"
                   class="s360-stat s360-stat-{{ $tone }} {{ $status === $key ? 'is-active' : '' }}">
                    <i class="{{ $icon }} s360-stat-icon"></i>
                    <div class="s360-stat-label">{{ $label }}</div>
                    <div class="s360-stat-val">{{ number_format($value) }}</div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- ─────────────── Roster ─────────────── --}}
    <div class="card border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
            <strong><i class="fas fa-list mr-1 text-success"></i> Student Roster</strong>
            <span class="text-muted small">
                @if($status)
                    Filtered: <span class="badge badge-light text-uppercase">{{ $status }}</span>
                    <a href="{{ route('school.apps.s360.index') }}" class="ml-1">clear</a>
                @else
                    All students · any session
                @endif
            </span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="s360-table" class="table table-sm table-hover w-100" style="min-width: 720px;">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:48px;">#</th>
                            <th>Student</th>
                            <th>Admission No</th>
                            <th>Last Known Class</th>
                            <th>Last Session</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

</div>
@stop

@section('js')
<script>
    $(function () {
        $('#s360-table').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            order: [[1, 'asc']],
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            ajax: {
                url: "{{ route('school.apps.s360.data') }}",
                data: function (d) {
                    d.status = @json($status);
                }
            },
            columns: [
                { data: 'DT_RowIndex',   name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-muted' },
                { data: 'student',       name: 'student' },
                { data: 'admission_no',  name: 'admission_no' },
                { data: 'class_section', name: 'class_section', orderable: false, searchable: false },
                { data: 'session',       name: 'session',       orderable: false, searchable: false },
                { data: 'status_badge',  name: 'status',        searchable: false },
                { data: 'action',        name: 'action', orderable: false, searchable: false, className: 'text-right' },
            ],
            language: { search: "Search any student:", searchPlaceholder: "name, admission no, roll no…" }
        });
    });
</script>
@stop

@section('css')
<style>
    .s360-wrap .s360-stats { margin-bottom: 1rem; }
    .s360-wrap .s360-stat {
        display: block; height: 100%; text-decoration: none; position: relative; overflow: hidden;
        border: none; border-radius: 12px; padding: .95rem 1.05rem; color: #fff;
        box-shadow: 0 2px 6px rgba(16,24,40,.12); transition: box-shadow .15s, transform .15s;
    }
    .s360-wrap .s360-stat:hover { box-shadow: 0 9px 20px rgba(16,24,40,.22); transform: translateY(-2px); color: #fff; }
    .s360-wrap .s360-stat.is-active { box-shadow: 0 0 0 3px rgba(255,255,255,.6), 0 6px 16px rgba(16,24,40,.25); }
    .s360-wrap .s360-stat-icon { position: absolute; top: 50%; right: .9rem; transform: translateY(-50%); font-size: 2.3rem; opacity: .28; }
    .s360-wrap .s360-stat-label { font-size: 10.5px; text-transform: uppercase; letter-spacing: .6px; color: rgba(255,255,255,.9); font-weight: 700; }
    .s360-wrap .s360-stat-val { font-size: 1.6rem; font-weight: 800; line-height: 1.2; margin-top: 3px; color: #fff; }
    /* Full colorful cards (no side stripe) */
    .s360-wrap .s360-stat-secondary { background: linear-gradient(135deg, #6b7a90, #515d75); }
    .s360-wrap .s360-stat-success   { background: linear-gradient(135deg, #2ecc71, #25a259); }
    .s360-wrap .s360-stat-warning   { background: linear-gradient(135deg, #f5a623, #e3870b); }
    .s360-wrap .s360-stat-danger    { background: linear-gradient(135deg, #ef5d5a, #d63a36); }
    .s360-wrap .s360-stat-primary   { background: linear-gradient(135deg, #4d8af0, #3667ce); }
    .s360-wrap .card { border: 1px solid #e9edf2; border-radius: 10px; box-shadow: 0 1px 2px rgba(16,24,40,.04); }
    .s360-wrap table td, .s360-wrap table th { font-size: 12.5px; vertical-align: middle; }

    /* Phones: tighter stat cards, drop the decorative icon, smaller value */
    @media (max-width: 575.98px) {
        .s360-wrap .s360-stats { margin-left: -6px; margin-right: -6px; }
        .s360-wrap .s360-stats > [class^="col"] { padding-left: 6px; padding-right: 6px; }
        .s360-wrap .s360-stat { padding: .6rem .7rem; border-radius: 10px; }
        .s360-wrap .s360-stat-icon { font-size: 1.7rem; right: .6rem; }
        .s360-wrap .s360-stat-label { font-size: 9.5px; letter-spacing: .3px; }
        .s360-wrap .s360-stat-val { font-size: 1.35rem; }
        .s360-wrap .card-body { padding: .65rem; }
    }
</style>
@stop
