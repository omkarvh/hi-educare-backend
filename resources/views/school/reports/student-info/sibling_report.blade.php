@extends('adminlte::page')

@section('title', 'Sibling Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Sibling Students Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.student-info.sibling-report') }}" method="GET" class="d-flex align-items-center">
                <input type="hidden" name="filter" value="1">
                <div class="form-group mb-0 mr-3" style="min-width: 200px;">
                    <label class="sr-only">Filter by @term('class') (Optional)</label>
                    <select name="class_id" class="form-control">
                        <option value="">All @terms('class')</option>
                        @php $classes = \App\Models\SchoolClass::all(); @endphp
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary px-4 mr-2">
                    <i class="fas fa-search mr-1"></i> Generate
                </button>
                <a href="{{ route('school.reports.student-info.sibling-report') }}" class="btn btn-default px-4 border">
                    <i class="fas fa-undo mr-1"></i> Reset
                </a>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-users mr-1"></i> Identified Sibling Groups
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.student-info.export-sibling-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background-color: #f8f9fa;">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Guardian Details</th>
                                <th>Associated Students (Siblings)</th>
                                <th>Total Siblings</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['groups'] as $group)
                                <tr>
                                    <td class="align-middle text-muted">{{ $loop->iteration }}.</td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-dark mb-1">
                                            <i class="fas fa-user-tie text-muted mr-1"></i> {{ $group['guardian_name'] }}
                                        </div>
                                        <div class="small text-muted mb-1">
                                            <i class="fas fa-envelope mr-1"></i> {{ $group['guardian_email'] }}
                                        </div>
                                        <div class="small text-muted">
                                            <i class="fas fa-phone mr-1"></i> {{ $group['guardian_phone'] }}
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <table class="table table-sm table-borderless mb-0">
                                            @foreach($group['students'] as $student)
                                                <tr>
                                                    <td style="width: 120px;" class="text-primary font-weight-bold">{{ $student->admission_no }}</td>
                                                    <td style="width: 200px;">{{ $student->first_name }} {{ $student->last_name }}</td>
                                                    <td>
                                                        <span class="badge badge-info px-2 py-1">
                                                            {{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }} 
                                                            ({{ $student->sessions->first()?->section?->name ?? 'N/A' }})
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </td>
                                    <td class="align-middle text-center h4 font-weight-bold text-muted">
                                        {{ count($group['students']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="fas fa-users-slash fa-3x mb-3 d-block text-light"></i>
                                        No sibling groups found matching your criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <span class="text-muted small">Showing <strong>{{ count($reportData['groups']) }}</strong> distinct families.</span>
            </div>
        </div>
    @endif
@stop
