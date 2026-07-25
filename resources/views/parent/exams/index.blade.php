@extends('adminlte::page')

@section('title', 'Exams & Reports')

@section('css')
<style>
    /* Premium Button Styles and Grid */
    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .action-buttons .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: transform 0.1s, box-shadow 0.1s;
        border: none;
        letter-spacing: 0.3px;
    }
    .action-buttons .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .action-buttons i {
        font-size: 1.1em;
    }
    
    /* Custom Color Variants matching Ledger styling */
    .btn-premium-primary {
        background-color: #1890ff; /* Clean Blue */
        color: white;
    }
    .btn-premium-primary:hover {
        background-color: #096dd9;
        color: white;
    }
    
    .btn-premium-success {
        background-color: #f6ffed;
        color: #52c41a;
        border: 1px solid #b7eb8f;
    }
    .btn-premium-success:hover {
        background-color: #d9f8c4;
        color: #389e0d;
    }
    
    .btn-premium-info {
        background-color: #722ed1; /* Deep Purple */
        color: white;
    }
    .btn-premium-info:hover {
        background-color: #531dab;
        color: white;
    }
    
    .btn-premium-warning {
        background-color: #fffbe6;
        color: #faad14;
        border: 1px solid #ffe58f;
    }
    .btn-premium-warning:hover {
        background-color: #fff1b8;
        color: #d48806;
    }

    /* Mobile Responsive Stacking */
    @media (max-width: 767px) {
        .action-buttons {
            flex-direction: column;
            gap: 10px;
        }
        .action-buttons .btn {
            width: 100%;
            justify-content: center;
        }
    }
    
    /* Schedule Modal Table */
    .table-schedule th {
        background-color: #f4f6f9;
        color: #343a40;
        font-weight: 700;
        border-top: 0;
    }
    .table-schedule td {
        color: #1e293b;
        vertical-align: middle;
        font-weight: 500;
    }
    .table-schedule td:first-child {
        color: #475569;
        font-weight: 400;
    }
</style>
@stop

@section('content_header')
    <h1 class="text-dark font-weight-bold" style="font-size: 1.75rem;">Exams & Reports <span class="text-muted" style="font-size: 1.25rem; font-weight: normal;">| {{ $student->full_name }}</span></h1>
@stop

@section('content')
    @if($examsWithData->isEmpty())
        <div class="card shadow-sm border-0" style="border-radius: 12px; min-height: 250px; display: flex; align-items: center; justify-content: center; background-color: #f8fafc;">
            <div class="text-center p-5">
                <i class="fas fa-box-open text-muted mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                <h4 class="text-dark font-weight-bold">No Exams Scheduled</h4>
                <p class="text-muted mb-0">There are currently no upcoming exams or published reports available for this student. Please check back later.</p>
            </div>
        </div>
    @else
        @foreach($examsWithData as $data)
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-2 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <h3 class="card-title font-weight-bold mb-3 mb-sm-0" style="color: #1e293b; font-size: 1.35rem;">
                        <i class="fas fa-file-signature text-primary mr-2"></i> {{ $data->exam->name }}
                    </h3>
                    <div class="card-tools m-0">
                        <span class="badge" style="background-color: #f1f5f9; color: #475569; font-size: 0.85rem; padding: 6px 12px; font-weight: 500; border-radius: 6px;">
                            <i class="far fa-calendar-alt mr-1"></i> {{ $data->exam->start_date->format('d M, Y') }} &nbsp;<i class="fas fa-arrow-right text-xs mx-1 text-muted"></i>&nbsp; {{ $data->exam->end_date->format('d M, Y') }}
                        </span>
                    </div>
                </div>
                
                <div class="card-body px-4 pb-4 pt-2">
                    @if($data->exam->description)
                        <p class="text-muted mb-4" style="font-size: 0.95rem; line-height: 1.6;">{{ $data->exam->description }}</p>
                    @endif
                    
                    {{-- Action Buttons --}}
                    <div class="action-buttons mt-3 mt-sm-2">
                        @if($data->schedules->isNotEmpty())
                            <button class="btn btn-premium-primary" data-toggle="modal" data-target="#scheduleModal{{ $data->exam->id }}">
                                <i class="fas fa-calendar-alt mr-2"></i> View Schedule
                            </button>
                            @if($data->admitCardGate->allowed)
                                <a href="{{ route('parent.exams.admit-card', $data->exam) }}" class="btn btn-premium-success" target="_blank">
                                    <i class="fas fa-id-card mr-2"></i> Download Admit Card
                                </a>
                            @else
                                <button class="btn btn-outline-secondary" disabled title="{{ $data->admitCardGate->reason }}" style="cursor: not-allowed; opacity: 0.7;">
                                    <i class="fas fa-lock mr-2"></i> Admit Card <small>(Locked)</small>
                                </button>
                            @endif
                        @endif

                        @if($data->reportCardSetup)
                            <a href="{{ route('parent.exams.show', $data->reportCardSetup->id) }}" class="btn btn-premium-info">
                                <i class="fas fa-file-invoice mr-2"></i> View Report Card
                            </a>
                        @endif

                        @if($data->uploadedMarksheet)
                            <a href="{{ \App\Support\Media::url($data->uploadedMarksheet->file_path) }}" target="_blank" class="btn btn-premium-warning">
                                <i class="fas fa-file-pdf mr-2"></i> View Uploaded Marksheet
                            </a>
                        @endif

                        @if($data->resultRestrictedButReady)
                            <button class="btn btn-outline-secondary" disabled title="{{ $data->resultGate->reason }}" style="cursor: not-allowed; opacity: 0.7;">
                                <i class="fas fa-lock mr-2"></i> Result <small>(Locked)</small>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Schedule Modal (one for each exam) --}}
            @if($data->schedules->isNotEmpty())
            <div class="modal fade" id="scheduleModal{{ $data->exam->id }}" tabindex="-1" role="dialog" aria-labelledby="scheduleModalLabel{{ $data->exam->id }}" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                        <div class="modal-header bg-light border-bottom-0 pb-3">
                            <h5 class="modal-title font-weight-bold text-dark" id="scheduleModalLabel{{ $data->exam->id }}">
                                <i class="fas fa-calendar-day text-primary mr-2"></i> Schedule: {{ $data->exam->name }}
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 table-schedule text-nowrap">
                                    <thead>
                                        <tr>
                                            <th class="pl-4">Date</th>
                                            <th>@term('subject')</th>
                                            <th>Time Window</th>
                                            <th class="pr-4">Room No.</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data->schedules->sortBy('exam_date') as $schedule)
                                            <tr>
                                                <td class="pl-4">{{ $schedule->exam_date->format('D, d M Y') }}</td>
                                                <td>
                                                    <span class="badge badge-light border text-dark" style="font-size: 0.85rem; padding: 5px 10px;">{{ $schedule->subject->name }}</span>
                                                </td>
                                                <td><i class="far fa-clock text-muted mr-1"></i> {{ \Carbon\Carbon::parse($schedule->start_time)->format('h:i A') }} <span class="text-muted mx-1">-</span> {{ \Carbon\Carbon::parse($schedule->end_time)->format('h:i A') }}</td>
                                                <td class="pr-4">{{ $schedule->room_number ?? 'N/A' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-white border-top-0 pt-3">
                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        @endforeach
    @endif
@stop