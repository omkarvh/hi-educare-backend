@extends('adminlte::page')

@section('title', 'Attendance Submission Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Attendance Submission Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.attendance.attendance-submission-report') }}" method="GET" class="row">
                <input type="hidden" name="filter" value="1">
                
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Select Date</label>
                        <div class="input-group">
                            <input type="text" name="date" id="submissiondate" class="form-control" value="{{ request('date', now()->format('m/d/Y')) }}" autocomplete="off" required/>
                            <div class="input-group-append">
                                <span class="input-group-text" id="submissiondate-btn" style="cursor:pointer;"><i class="fa fa-calendar"></i></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <a href="{{ route('school.reports.attendance.attendance-submission-report') }}" class="btn btn-default btn-block border"><i class="fas fa-undo mr-1"></i> Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        {{-- Where an admin actually notices a register was never taken, so it is
             where the bus data should be offered. Only shown when something is
             genuinely missing, and worded so nobody expects it to fill a whole
             class: only students who travel by bus can ever appear in it. --}}
        @php
            $pendingCount = $reportData['submissions']->where('status', 'Pending')->count();
            $submissionDate = \Illuminate\Support\Carbon::createFromFormat('m/d/Y', request('date', now()->format('m/d/Y')))->toDateString();
        @endphp
        @if($pendingCount > 0 && \Illuminate\Support\Facades\Gate::allows('transport.manage'))
            <div class="callout callout-info">
                <h5 class="mb-1"><i class="fas fa-bus mr-1"></i> Attendance missing for {{ $pendingCount }} @terms('class')</h5>
                <p class="mb-2">
                    If those students travel by bus, the drivers' boarding records for this
                    date can be turned into <strong>Present</strong> marks. It only covers
                    students assigned to transport, it never marks anyone absent, and it
                    never changes attendance a teacher has already saved.
                </p>
                <a href="{{ route('school.transport.reports.boarding', ['date' => $submissionDate]) }}"
                   class="btn btn-sm btn-primary">
                    <i class="fas fa-clipboard-list mr-1"></i> Open the Boarding Register
                </a>
            </div>
        @endif

        <div class="row">
            <!-- Summary Widgets -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-layer-group"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total @terms('class')</span>
                        <span class="info-box-number">{{ count($reportData['submissions']) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Submitted</span>
                        <span class="info-box-number">{{ $reportData['submissions']->where('status', 'Submitted')->count() }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-times-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pending</span>
                        <span class="info-box-number">{{ $reportData['submissions']->where('status', 'Pending')->count() }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box shadow-sm">
                    @php
                        $total = count($reportData['submissions']);
                        $submitted = $reportData['submissions']->where('status', 'Submitted')->count();
                        $percentage = $total > 0 ? round(($submitted / $total) * 100) : 0;
                    @endphp
                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-chart-pie text-white"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Completion %</span>
                        <span class="info-box-number">{{ $percentage }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-clipboard-list mr-1"></i> Submission Status for: {{ $reportData['date'] }}
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.attendance.export-attendance-submission-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th style="width: 10px">#</th>
                            <th>@term('class') (@term('section'))</th>
                            <th>@term('class') Teacher</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportData['submissions'] as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $item->class_name }}</strong> ({{ $item->section_name }})</td>
                                <td>
                                    <i class="fas fa-user-tie text-muted mr-1"></i> {{ $item->teacher_name }}
                                </td>
                                <td>
                                    @if($item->status == 'Submitted')
                                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i> Submitted</span>
                                    @else
                                        <span class="badge badge-danger px-2 py-1"><i class="fas fa-times mr-1"></i> Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No sections found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        $(function () {
            var $date = $('#submissiondate');
            $date.daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                autoApply: true,
                locale: { format: 'MM/DD/YYYY' }
            });
            // Open the picker when the calendar button is clicked
            $('#submissiondate-btn').on('click', function () {
                $date.trigger('focus').trigger('click');
            });
        });
    </script>
@stop
