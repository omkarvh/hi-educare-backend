@extends('adminlte::page')

@section('title', 'Homework & Assignments')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)



@section('content')
@include('school.study-center._study-center-styles')

<div class="container-fluid px-0">
    @include('school.study-center.partials.header', ['activeTab' => 'homework'])
    {{-- Dynamic Stat Cards Row --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Total Homeworks</h6>
                <h2 id="stat-total" class="font-weight-bold text-primary mb-0"><i class="fas fa-spinner fa-spin"></i></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Active Assignments</h6>
                <h2 id="stat-active" class="font-weight-bold text-success mb-0"><i class="fas fa-spinner fa-spin"></i></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Overdue / Pending</h6>
                <h2 id="stat-overdue" class="font-weight-bold text-danger mb-0"><i class="fas fa-spinner fa-spin"></i></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card sc-stat-card text-center p-3">
                <h6 class="text-muted font-weight-bold text-uppercase">Fully Evaluated</h6>
                <h2 id="stat-evaluated" class="font-weight-bold text-info mb-0"><i class="fas fa-spinner fa-spin"></i></h2>
            </div>
        </div>
    </div>

    {{-- Filter Dropdown Card --}}
    <div class="card mb-4 shadow-sm">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="class-filter" class="font-weight-bold text-muted mr-2">Filter By @term('class'):</label>
                        <select id="class-filter" class="form-control d-inline-block">
                            <option value="">All @terms('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Datatable Card --}}
    <div class="card">
        <div class="card-header bg-info py-3">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-clipboard-list mr-2"></i> Assignments List {{ $showAll ? '— all sessions' : '— this session' }}
            </h3>
            <div class="card-tools">
                @if($showAll)
                    <a href="{{ route('school.study-center.homework.index') }}" class="btn btn-light btn-sm"><i class="fas fa-filter"></i> This session only</a>
                @else
                    <a href="{{ route('school.study-center.homework.index', ['session' => 'all']) }}" class="btn btn-light btn-sm"><i class="fas fa-layer-group"></i> View all sessions</a>
                @endif
            </div>
        </div>
        <div class="card-body table-responsive">
            @include('school.partials._alerts')
            <table id="homework-table" class="table table-bordered table-hover table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>@term('class') & @term('section')</th>
                        <th>@term('subject')</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Submissions</th>
                        <th>Assigned By</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Data will be loaded via AJAX --}}
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Initialize DataTable
        const table = $('#homework-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.study-center.homework.data') }}",
                data: function (d) {
                    d.class_id = $('#class-filter').val();
                    d.session = "{{ $showAll ? 'all' : '' }}";
                }
            },
            columns: [
                { data: 'title', name: 'title' },
                { data: 'class_section', name: 'schoolClass.name' },
                { data: 'subject.name', name: 'subject.name' },
                { data: 'due_date', name: 'due_date' },
                { data: 'status', name: 'status', orderable: false, searchable: false },
                { data: 'submissions_stats', name: 'submissions_stats', orderable: false, searchable: false },
                { data: 'assigned_by', name: 'staff.user.name' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false }
            ],
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "dom": 'lBfrtip',
            "buttons": [
                'copy', 'csv', 'excel', 'pdf', 'print', 'colvis'
            ]
        });

        // Function to load stats
        function loadStats(classId = '') {
            $.ajax({
                url: "{{ route('school.study-center.homework.stats') }}",
                type: 'GET',
                data: { class_id: classId, session: "{{ $showAll ? 'all' : '' }}" },
                success: function(data) {
                    $('#stat-total').text(data.total);
                    $('#stat-active').text(data.active);
                    $('#stat-overdue').text(data.overdue);
                    $('#stat-evaluated').text(data.fullyEvaluated);
                },
                error: function(err) {
                    console.error('Failed to load homework stats', err);
                }
            });
        }

        // Load stats initially
        loadStats();

        // Reload data on class filter change
        $('#class-filter').change(function() {
            table.draw();
            loadStats($(this).val());
        });
    });
</script>
@stop