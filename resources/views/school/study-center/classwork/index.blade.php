@extends('adminlte::page')

@section('title', 'Classwork & Logbook')

@section('plugins.Datatables', true)



@section('content')
@include('school.study-center.partials.header', ['activeTab' => 'classwork'])

<div class="container-fluid p-0">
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
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="date-filter" class="font-weight-bold text-muted mr-2">Date:</label>
                        <input type="date" id="date-filter" class="form-control d-inline-block">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-info py-3">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-book-open mr-2"></i> Entries List {{ $showAll ? '— all sessions' : '— this session' }}
            </h3>
            <div class="card-tools">
                @if($showAll)
                    <a href="{{ route('school.study-center.classwork.index') }}" class="btn btn-light btn-sm"><i class="fas fa-filter"></i> This session only</a>
                @else
                    <a href="{{ route('school.study-center.classwork.index', ['session' => 'all']) }}" class="btn btn-light btn-sm"><i class="fas fa-layer-group"></i> View all sessions</a>
                @endif
            </div>
        </div>
        <div class="card-body table-responsive">
            @include('school.partials._alerts')
            <table id="classwork-table" class="table table-bordered table-hover table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Topic</th>
                        <th>@term('class') & @term('section')</th>
                        <th>@term('subject')</th>
                        <th>Teacher</th>
                        <th style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        const table = $('#classwork-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.study-center.classwork.data') }}",
                data: function (d) {
                    d.class_id = $('#class-filter').val();
                    d.date = $('#date-filter').val();
                    @if($showAll) d.session = 'all'; @endif
                }
            },
            columns: [
                { data: 'date', name: 'date' },
                { data: 'type', name: 'type' },
                { data: 'topic', name: 'topic' },
                { data: 'class_section', name: 'schoolClass.name' },
                { data: 'subject.name', name: 'subject.name', defaultContent: '—' },
                { data: 'teacher', name: 'staff.user.name' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false }
            ],
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "order": [[0, "desc"]],
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "dom": 'lBfrtip',
            "buttons": [
                'copy', 'csv', 'excel', 'pdf', 'print', 'colvis'
            ]
        });

        $('#class-filter, #date-filter').change(function() {
            table.draw();
        });
    });
</script>
@stop
